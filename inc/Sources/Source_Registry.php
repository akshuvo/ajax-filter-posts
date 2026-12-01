<?php
namespace GridMaster\Sources;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Describes WP_Query-backed content sources; independent of page-builder hosts. */
class Source_Registry {
	private static $sources = array();
	private static $resolved = array();
	private static $booted = false;

	/** Register a descriptor and an optional private, lazy dependency probe. */
	public static function register( $id, $definition, $probe = null ) {
		self::ensure_defaults();
		if ( ! is_string( $id ) || strlen( $id ) > 100 || ! preg_match( '~^[a-z0-9][a-z0-9-]*/[a-z0-9][a-z0-9-]*$~D', $id ) || isset( self::$sources[ $id ] ) ) {
			return new \WP_Error( 'gridmaster_invalid_source_id', __( 'Content source IDs must be unique and namespaced.', 'ajax-filter-posts' ) );
		}
		if ( ! is_array( $definition ) || empty( $definition['label'] ) || ! is_string( $definition['label'] ) || ( null !== $probe && ! is_callable( $probe ) ) ) {
			return new \WP_Error( 'gridmaster_invalid_source', __( 'Invalid content source definition.', 'ajax-filter-posts' ) );
		}
		$label = sanitize_text_field( $definition['label'] );
		if ( '' === $label || ( isset( $definition['schema_version'] ) && 1 !== $definition['schema_version'] ) ) {
			return new \WP_Error( 'gridmaster_invalid_source', __( 'Unsupported content source definition.', 'ajax-filter-posts' ) );
		}
		foreach ( array( 'post_types', 'capabilities' ) as $key ) {
			if ( isset( $definition[ $key ] ) && ( ! is_array( $definition[ $key ] ) || count( $definition[ $key ] ) > 100 || count( array_filter( $definition[ $key ], 'is_string' ) ) !== count( $definition[ $key ] ) ) ) {
				return new \WP_Error( 'gridmaster_invalid_source', __( 'Invalid content source capabilities.', 'ajax-filter-posts' ) );
			}
			foreach ( $definition[ $key ] ?? array() as $value ) {
				if ( '' === $value || sanitize_key( $value ) !== $value ) {
					return new \WP_Error( 'gridmaster_invalid_source', __( 'Content source capabilities must use valid slugs.', 'ajax-filter-posts' ) );
				}
			}
		}
		// Only these fields can enter metadata JSON. Probes/extra private keys never do.
		self::$sources[ $id ] = array(
			'descriptor' => array(
				'id' => $id,
				'schema_version' => 1,
				'label' => $label,
				'post_types' => array_values( array_unique( array_map( 'sanitize_key', $definition['post_types'] ?? array() ) ) ),
				'capabilities' => array_values( array_unique( array_map( 'sanitize_key', $definition['capabilities'] ?? array() ) ) ),
			),
			'probe' => $probe,
		);
		unset( self::$resolved[ $id ] );
		return true;
	}

	public static function get( $id ) {
		self::ensure_defaults();
		if ( ! is_string( $id ) || ! isset( self::$sources[ $id ] ) ) {
			return new \WP_Error( 'gridmaster_unknown_source', __( 'The content source is unavailable.', 'ajax-filter-posts' ) );
		}
		// Recheck before the request-local dependency cache: disabling never reuses readiness.
		if ( class_exists( '\GridMaster\Integrations\Addons' ) && ! \GridMaster\Integrations\Addons::source_enabled( $id ) ) {
			return array_merge( self::$sources[ $id ]['descriptor'], array( 'available' => false, 'reason' => 'addon_disabled', 'message' => __( 'Enable this integration in GridMaster → Addons. Your saved settings are retained.', 'ajax-filter-posts' ), 'capabilities' => array() ) );
		}
		if ( isset( self::$resolved[ $id ] ) ) {
			return self::public_projection( self::$resolved[ $id ] );
		}
		$source = self::$sources[ $id ];
		try {
			$available = null === $source['probe'] ? true : call_user_func( $source['probe'] );
		} catch ( \Throwable $error ) {
			$available = false;
		}
		$reason = '';
		if ( true !== $available ) {
			$reason = is_wp_error( $available ) ? $available->get_error_code() : 'provider_unavailable';
			if ( ! in_array( $reason, array( 'missing_dependency', 'unsupported_version' ), true ) ) {
				$reason = 'provider_unavailable';
			}
		}
		$messages = array(
			'missing_dependency' => __( 'The required plugin is inactive or unavailable.', 'ajax-filter-posts' ),
			'unsupported_version' => __( 'The required plugin version is incompatible.', 'ajax-filter-posts' ),
			'provider_unavailable' => __( 'The content source provider is unavailable.', 'ajax-filter-posts' ),
		);
		self::$resolved[ $id ] = array_merge( $source['descriptor'], array(
			'available' => '' === $reason,
			'reason' => $reason,
			'message' => $messages[ $reason ] ?? '',
		) );
		return self::public_projection( self::$resolved[ $id ] );
	}

	/** Capabilities are projected at read time so late-loaded modules can extend them. */
	private static function public_projection( $descriptor ) {
		$capabilities = apply_filters( 'gridmaster_content_source_capabilities', $descriptor['capabilities'], $descriptor['id'] );
		$capabilities = is_array( $capabilities ) ? array_slice( $capabilities, 0, 100 ) : array();
		$descriptor['capabilities'] = array_values( array_unique( array_filter( $capabilities, static function ( $value ) {
			return is_string( $value ) && '' !== $value && sanitize_key( $value ) === $value;
		} ) ) );
		return $descriptor;
	}

	public static function get_all() {
		self::ensure_defaults();
		return array_map( array( __CLASS__, 'get' ), array_keys( self::$sources ) );
	}

	/** An omitted identity preserves legacy behavior; explicit identities must resolve. */
	public static function validate_config( $config ) {
		if ( ! array_key_exists( 'source', $config ) ) {
			return ( ! class_exists( '\GridMaster\Sources\Job_Manager' ) || Job_Manager::validate_query( $config ) ) && Tutor_Catalogue::validate_query( $config );
		}
		$identity = $config['source'];
		if ( ! is_array( $identity ) || ! isset( $identity['id'], $identity['schema_version'] ) || 1 !== $identity['schema_version'] ) {
			return false;
		}
		$source = self::get( $identity['id'] );
		if ( is_wp_error( $source ) || ! $source['available'] ) {
			return false;
		}
		$types = $config['query']['post_type'] ?? 'post';
		if ( ! is_array( $types ) && ! is_string( $types ) ) {
			return false;
		}
		$types = is_array( $types ) ? $types : explode( ',', $types );
		$types = array_map( 'trim', array_filter( $types, 'is_string' ) );
		if ( $source['post_types'] && ( ! $types || array_diff( $types, $source['post_types'] ) ) ) {
			return false;
		}
		if ( isset( $config['facets'] ) && ! is_array( $config['facets'] ) ) {
			return false;
		}
		foreach ( $config['facets'] ?? array() as $facet ) {
			if ( ! is_array( $facet ) || ! self::supports_facet( $source, $facet['type'] ?? 'taxonomy-tabs' ) ) {
				return false;
			}
		}
		$query = $config['query'] ?? array();
		$needs_advanced = ! empty( $query['meta_query'] );
		$needs_woo = ! empty( $query['search_by_sku'] ) || ! empty( $query['hide_out_of_stock'] )
			|| ( ! empty( $query['product_source'] ) && 'all' !== $query['product_source'] )
			|| in_array( $query['orderby'] ?? '', array( 'price', 'price-desc', 'popularity', 'rating', 'sku' ), true );
		if ( class_exists( '\GridMaster\Sources\Job_Manager' ) && ! Job_Manager::validate_query( $config, $source ) ) { return false; }
		if ( ! Tutor_Catalogue::validate_query( $config, $source ) ) { return false; }
		if ( 'tutor-lms/courses' === $source['id'] && ! Tutor_Catalogue::is_public_catalogue() ) { return false; }
		return ( ! $needs_advanced || in_array( 'advanced-query', $source['capabilities'], true ) )
			&& ( ! $needs_woo || in_array( 'woo-query', $source['capabilities'], true ) );
	}

	/** Project a full saved/read-adapted definition into the existing query contract. */
	public static function query_config( $config ) {
		if ( ! is_array( $config ) ) { return array( 'facets' => array(), '_gm_source' => array( 'id' => '', 'schema_version' => 0 ) ); }
		$query = isset( $config['query'] ) && is_array( $config['query'] ) ? $config['query'] : array();
		unset( $query['_gm_source'] );
		$query['facets'] = isset( $config['facets'] ) && is_array( $config['facets'] ) ? $config['facets'] : array();
		if ( array_key_exists( 'source', $config ) ) {
			$query['_gm_source'] = self::validate_config( $config ) ? array( 'id' => $config['source']['id'], 'schema_version' => 1 ) : array( 'id' => '', 'schema_version' => 0 );
		}
		return $query;
	}

	/** Capability vocabulary is shared with the Builder; handler availability is separate. */
	public static function supports_facet( $source, $type ) {
		if ( ! is_string( $type ) ) {
			return false;
		}
		$handlers = \GridMaster\Facets\Filter_Registry::get_handlers();
		if ( ! isset( $handlers[ $type ] ) || ! class_exists( $handlers[ $type ] ) ) {
			return false;
		}
		$capability = 0 === strpos( $type, 'taxonomy-' ) ? 'taxonomy' : $type;
		return 'reset' === $type || in_array( $capability, $source['capabilities'], true );
	}

	private static function ensure_defaults() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;
		self::register( 'wordpress/posts', array(
			'label' => __( 'WordPress content', 'ajax-filter-posts' ),
			'capabilities' => array( 'wp-query', 'taxonomy', 'search', 'pagination' ),
		) );
		self::register( 'woocommerce/products', array(
			'label' => __( 'WooCommerce products', 'ajax-filter-posts' ),
			'post_types' => array( 'product' ),
			'capabilities' => array( 'wp-query', 'taxonomy', 'search', 'pagination', 'woo-fields' ),
		), static function () {
			return function_exists( 'wc_get_product' ) && post_type_exists( 'product' )
				? true : new \WP_Error( 'missing_dependency' );
		} );
		self::register( 'edd/downloads', array(
			'label' => __( 'Easy Digital Downloads', 'ajax-filter-posts' ),
			'post_types' => array( 'download' ),
			'capabilities' => array( 'wp-query', 'taxonomy', 'search', 'pagination' ),
		), static function () {
			if ( ! defined( 'EDD_VERSION' ) || ! class_exists( 'EDD_Download' ) || ! post_type_exists( 'download' ) || ! function_exists( 'edd_price' ) ) { return new \WP_Error( 'missing_dependency' ); }
			return version_compare( EDD_VERSION, '3.7', '>=' ) && version_compare( EDD_VERSION, '4.0', '<' ) ? true : new \WP_Error( 'unsupported_version' );
		} );
		self::register( 'wp-job-manager/open-jobs', array(
			'label' => __( 'WP Job Manager: open jobs', 'ajax-filter-posts' ),
			'post_types' => array( 'job_listing' ),
			'capabilities' => array( 'wp-query', 'taxonomy', 'search', 'pagination' ),
		), array( '\GridMaster\Sources\Job_Manager', 'dependency' ) );
		self::register( 'tutor-lms/courses', array(
			'label' => __( 'Tutor LMS: public course overviews', 'ajax-filter-posts' ),
			'post_types' => array( Tutor_Catalogue::course_type() ?: 'courses' ),
			'capabilities' => array( 'wp-query', 'taxonomy', 'search', 'pagination' ),
		), array( '\GridMaster\Sources\Tutor_Catalogue', 'availability' ) );
		do_action( 'gridmaster_register_content_sources' );
	}
}
