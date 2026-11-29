<?php
namespace GridMaster\Diagnostics;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Small allowlisted support section; never exports saved definitions or request context. */
class Site_Health {
	public static function register() {
		add_filter( 'debug_information', array( __CLASS__, 'add_section' ) );
	}

	private static function version( $value ) {
		return is_string( $value ) && strlen( $value ) <= 40 && preg_match( '/^[0-9]+(?:\.[0-9]+){1,3}(?:[-._a-zA-Z0-9]*)?$/D', $value )
			? $value : __( 'Unknown', 'ajax-filter-posts' );
	}

	private static function status( $available ) {
		return $available ? __( 'Available', 'ajax-filter-posts' ) : __( 'Unavailable', 'ajax-filter-posts' );
	}

	public static function add_section( $info ) {
		if ( ! current_user_can( 'manage_options' ) || ! is_array( $info ) ) { return $info; }
		$woo = \GridMaster\Sources\Source_Registry::get( 'woocommerce/products' );
		$woo_available = is_array( $woo ) && ! empty( $woo['available'] );
		$pro_available = class_exists( '\GridMasterPro\Query\Pro_Query' );
		$values = array(
			'free_version' => array( __( 'GridMaster Free version', 'ajax-filter-posts' ), self::version( defined( 'GRIDMASTER_VERSION' ) ? GRIDMASTER_VERSION : '' ) ),
			'pro_version' => array( __( 'GridMaster Pro version', 'ajax-filter-posts' ), defined( 'GRIDMASTER_PRO_VERSION' ) ? self::version( GRIDMASTER_PRO_VERSION ) : __( 'Not loaded', 'ajax-filter-posts' ) ),
			'pro_query' => array( __( 'Advanced query provider', 'ajax-filter-posts' ), self::status( $pro_available ) ),
			'query_engine' => array( __( 'Data source engine', 'ajax-filter-posts' ), 'WP_Query' ),
			'query_limits' => array( __( 'Public v2 query limits', 'ajax-filter-posts' ), __( 'Up to 100 items per page and 10,000 pages', 'ajax-filter-posts' ) ),
			'count_engine' => array( __( 'Facet count contract', 'ajax-filter-posts' ), 'wp-query-sql-aggregate-v1' ),
			'field_schema' => array( __( 'Published field schema', 'ajax-filter-posts' ), '1' ),
			'card_context' => array( __( 'Card context API', 'ajax-filter-posts' ), (string) \GridMaster\Engine\Grid_Renderer::CARD_CONTEXT_API ),
			'woo_source' => array( __( 'WooCommerce product source', 'ajax-filter-posts' ), self::status( $woo_available ) ),
			'woo_version' => array( __( 'WooCommerce version', 'ajax-filter-posts' ), defined( 'WC_VERSION' ) ? self::version( WC_VERSION ) : __( 'Not loaded', 'ajax-filter-posts' ) ),
			'woo_variations' => array( __( 'Coherent variation matching capability', 'ajax-filter-posts' ), self::status( $woo_available && in_array( 'woo-variation-match', $woo['capabilities'] ?? array(), true ) ) ),
			'acf_api' => array( __( 'ACF field API present', 'ajax-filter-posts' ), self::status( function_exists( 'get_field_object' ) && function_exists( 'get_field' ) ) ),
			'host_lifecycle' => array( __( 'Frontend lifecycle contract', 'ajax-filter-posts' ), 'scoped-mount-destroy-v1' ),
			'embed_assets' => array( __( 'Embed asset contract', 'ajax-filter-posts' ), 'per-render-dependency-manifest-v1' ),
		);
		$fields = array();
		foreach ( $values as $key => $value ) {
			$fields[ $key ] = array( 'label' => $value[0], 'value' => $value[1], 'debug' => $value[1] );
		}
		$info['gridmaster'] = array(
			'label' => __( 'GridMaster', 'ajax-filter-posts' ),
			'description' => __( 'Read-only capability summary. API availability does not certify a theme, editor or third-party version.', 'ajax-filter-posts' ),
			'fields' => $fields,
		);
		return $info;
	}
}
