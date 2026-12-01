<?php
namespace GridMaster\Integrations;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Small startup switches. Public access/privacy guards are deliberately always loaded. */
class Addons {
	const OPTION = 'gridmaster_addons';
	const LEGACY_DEFAULTS = array( 'woocommerce', 'edd', 'wp-job-manager', 'tutor-lms', 'elementor', 'beaver', 'bricks', 'wpbakery', 'widget' );

	/** Metadata only: never accept include paths or callbacks from stored options. */
	public static function catalog() {
		return array(
			'woocommerce' => array( 'label' => __( 'WooCommerce', 'ajax-filter-posts' ), 'description' => __( 'Product fields, purchase controls and native product filtering.', 'ajax-filter-posts' ), 'source' => 'woocommerce/products' ),
			'edd' => array( 'label' => __( 'Easy Digital Downloads', 'ajax-filter-posts' ), 'description' => __( 'Download catalogues and native price fields.', 'ajax-filter-posts' ), 'source' => 'edd/downloads' ),
			'wp-job-manager' => array( 'label' => __( 'WP Job Manager', 'ajax-filter-posts' ), 'description' => __( 'Public open-job catalogues, fields and filters.', 'ajax-filter-posts' ), 'source' => 'wp-job-manager/open-jobs' ),
			'tutor-lms' => array( 'label' => __( 'Tutor LMS', 'ajax-filter-posts' ), 'description' => __( 'Public course overviews, course fields and difficulty filters.', 'ajax-filter-posts' ), 'source' => 'tutor-lms/courses' ),
			'elementor' => array( 'label' => __( 'Elementor', 'ajax-filter-posts' ), 'description' => __( 'Native GridMaster widget in Elementor.', 'ajax-filter-posts' ) ),
			'beaver' => array( 'label' => __( 'Beaver Builder', 'ajax-filter-posts' ), 'description' => __( 'Native GridMaster module in Beaver Builder.', 'ajax-filter-posts' ) ),
			'bricks' => array( 'label' => __( 'Bricks', 'ajax-filter-posts' ), 'description' => __( 'Native GridMaster element in Bricks.', 'ajax-filter-posts' ) ),
			'wpbakery' => array( 'label' => __( 'WPBakery', 'ajax-filter-posts' ), 'description' => __( 'Native GridMaster element in WPBakery.', 'ajax-filter-posts' ) ),
			'widget' => array( 'label' => __( 'Classic Widget', 'ajax-filter-posts' ), 'description' => __( 'GridMaster widget for classic widget areas.', 'ajax-filter-posts' ) ),
		);
	}

	public static function enabled( $id ) {
		static $known;
		if ( null === $known ) { $known = array_fill_keys( array_keys( self::catalog() ), true ); }
		if ( ! is_string( $id ) || ! isset( $known[ $id ] ) ) { return false; }
		$settings = get_option( self::OPTION, null );
		// Compatibility for installations predating switches; reads never create options.
		if ( null === $settings ) { return in_array( $id, self::LEGACY_DEFAULTS, true ); }
		return is_array( $settings ) && 1 === ( $settings['schema_version'] ?? null ) && is_array( $settings['addons'] ?? null ) && true === ( $settings['addons'][ $id ] ?? false );
	}

	/** Also suppress saved fallback HTML when a disabled block is unregistered. */
	public static function pre_render_block( $pre_render, $block ) {
		return self::block_enabled( $block['blockName'] ?? '' ) ? $pre_render : '';
	}

	/** Called only on first activation; upgrades/reactivations keep their previous behavior. */
	public static function initialize_new_install() {
		if ( false === get_option( 'gridmaster_activation_time', false ) && null === get_option( self::OPTION, null ) ) {
			add_option( self::OPTION, array( 'schema_version' => 1, 'addons' => array_fill_keys( array_keys( self::catalog() ), false ) ), '', false );
		}
	}

	public static function source_enabled( $source_id ) {
		foreach ( self::catalog() as $id => $addon ) {
			if ( ( $addon['source'] ?? '' ) === $source_id ) { return self::enabled( $id ); }
		}
		return true;
	}

	public static function block_addon( $name ) {
		if ( 'gridmaster-pro/edd-price' === $name ) { return 'edd'; }
		if ( 'gridmaster-pro/job-detail' === $name ) { return 'wp-job-manager'; }
		if ( in_array( $name, array( 'gridmaster-pro/tutor-detail', 'gridmaster-pro/tutor-price' ), true ) ) { return 'tutor-lms'; }
		return in_array( $name, array( 'gridmaster-pro/product-price', 'gridmaster-pro/add-to-cart', 'gridmaster-pro/badge', 'gridmaster-pro/product-rating', 'gridmaster-pro/stock-status', 'gridmaster-pro/sale-countdown', 'gridmaster-pro/quick-view', 'gridmaster-pro/product-compare', 'gridmaster-pro/request-quote', 'gridmaster-pro/variation-swatches', 'gridmaster-pro/product-meta', 'gridmaster-pro/action-bar' ), true ) ? 'woocommerce' : '';
	}

	public static function block_enabled( $name ) {
		$id = self::block_addon( $name );
		return '' === $id || self::enabled( $id );
	}

	/** Native settings on a generic source must not wake a disabled query integration. */
	public static function query_enabled( $config, $runtime = array() ) {
		if ( isset( $config['_gm_source']['id'] ) && ! self::source_enabled( $config['_gm_source']['id'] ) ) { return false; }
		$types = $config['post_type'] ?? array();
		$types = is_string( $types ) ? explode( ',', $types ) : $types;
		foreach ( is_array( $types ) ? $types : array() as $type ) {
			if ( is_string( $type ) && ! self::type_enabled( trim( $type ) ) ) { return false; }
		}
		if ( self::enabled( 'woocommerce' ) ) { return true; }
		if ( ! empty( $config['search_by_sku'] ) || ! empty( $config['hide_out_of_stock'] ) || ! in_array( $config['product_source'] ?? 'all', array( '', 'all' ), true ) || ! in_array( $config['product_matching'] ?? 'parent', array( '', 'parent' ), true ) ) { return false; }
		if ( in_array( $runtime['orderby'] ?? ( $config['orderby'] ?? '' ), array( 'price', 'price-desc', 'popularity', 'rating', 'sku' ), true ) ) { return false; }
		foreach ( array( 'min_price', 'max_price', 'min_rating', 'on_sale', 'in_stock', 'featured' ) as $key ) {
			if ( isset( $runtime[ $key ] ) && ! in_array( $runtime[ $key ], array( '', false, 'false' ), true ) && ( in_array( $key, array( 'min_price', 'max_price' ), true ) || ! in_array( $runtime[ $key ], array( 0, '0' ), true ) ) ) { return false; }
		}
		foreach ( is_array( $config['facets'] ?? null ) ? $config['facets'] : array() as $facet ) {
			if ( is_string( $facet['type'] ?? null ) && 0 === strpos( $facet['type'], 'woo-' ) ) { return false; }
		}
		return true;
	}

	/** Generic/legacy queries must not bypass a disabled native source. */
	public static function type_enabled( $type ) {
		$ids = array( 'product' => 'woocommerce', 'product_variation' => 'woocommerce', 'download' => 'edd', 'job_listing' => 'wp-job-manager' );
		if ( isset( $ids[ $type ] ) ) { return self::enabled( $ids[ $type ] ); }
		if ( self::enabled( 'tutor-lms' ) ) { return true; }
		$object = get_post_type_object( $type );
		if ( 'read_tutor_course' === ( $object->cap->read_post ?? '' ) || ( class_exists( '\GridMaster\Sources\Tutor_Catalogue' ) && $type === \GridMaster\Sources\Tutor_Catalogue::course_type() ) ) { return self::enabled( 'tutor-lms' ); }
		return true;
	}

	/** Shared allowlist for both editors; no private option payload is exposed. */
	public static function disabled_blocks() {
		$blocks = array( 'edd-price', 'job-detail', 'tutor-detail', 'tutor-price', 'product-price', 'add-to-cart', 'badge', 'product-rating', 'stock-status', 'sale-countdown', 'quick-view', 'product-compare', 'request-quote', 'variation-swatches', 'product-meta', 'action-bar' );
		return array_values( array_filter( array_map( static function ( $name ) { return 'gridmaster-pro/' . $name; }, $blocks ), static function ( $name ) { return ! self::block_enabled( $name ); } ) );
	}
}
