<?php
namespace GridMaster\Integrations;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Authored plain-text UI labels only; no discovery or registration on public reads. */
class Language_Labels {
	/** Known paths only: never register SQL, code, meta keys, customer data or unknown config. */
	private static function strings( $config ) {
		$strings = array();
		foreach ( array( 'layout' => array( 'drawer_button_label' ), 'pagination' => array( 'load_more_text', 'loading_text' ) ) as $section => $keys ) {
			foreach ( $keys as $key ) {
				if ( isset( $config[ $section ][ $key ] ) ) { $strings[] = array( array( $section, $key ), $config[ $section ][ $key ] ); }
			}
		}
		foreach ( array_slice( (array) ( $config['facets'] ?? array() ), 0, 100, true ) as $index => $facet ) {
			if ( ! is_array( $facet ) ) { continue; }
			foreach ( array( 'heading', 'all_label', 'placeholder', 'label', 'text' ) as $key ) {
				if ( isset( $facet[ $key ] ) ) { $strings[] = array( array( 'facets', $index, $key ), $facet[ $key ] ); }
			}
		}
		$result = array();
		$bytes = 0;
		foreach ( $strings as $entry ) {
			if ( ! is_string( $entry[1] ) || '' === trim( $entry[1] ) || strlen( $entry[1] ) > 2048 ) { continue; }
			$text = sanitize_text_field( $entry[1] );
			$bytes += strlen( $text );
			if ( count( $result ) >= 200 || $bytes > 65536 ) { break; }
			$result[] = array( $entry[0], $text );
		}
		return $result;
	}

	private static function name( $grid_id, $path, $text ) {
		$location = implode( '.', $path );
		return 'grid-' . absint( $grid_id ) . '-' . substr( sanitize_key( $location ), 0, 80 ) . '-' . md5( $location . "\0" . $text );
	}

	/** Runs only after successful saves; failed vendor registration never undoes a saved grid. */
	public static function register_saved( $grid_id, $config ) {
		if ( ! current_user_can( 'manage_options' ) || ! is_array( $config ) || $grid_id < 1 ) { return; }
		// Polylang's native registration is request-local and admin-only. Its public
		// WPML compatibility bridge persists registrations made by REST saves too.
		$provider = function_exists( 'pll_languages_list' ) || defined( 'ICL_SITEPRESS_VERSION' );
		if ( ! $provider || false === has_action( 'wpml_register_single_string' ) ) { return; }
		try {
			foreach ( self::strings( $config ) as $entry ) {
				$name = self::name( $grid_id, $entry[0], $entry[1] );
				do_action( 'wpml_register_single_string', 'GridMaster', $name, $entry[1] );
			}
		} catch ( \Throwable $error ) {
			// Optional translation integration failed; original authored text remains usable.
		}
	}

	public static function config( $config, $grid_id, $requested = null ) {
		$context = Language_Context::resolve( $requested );
		if ( is_wp_error( $context ) || ! $context || $grid_id < 1 ) { return $config; }
		foreach ( self::strings( $config ) as $entry ) {
			$text = $entry[1];
			try {
				if ( 'polylang' === $context['provider'] && function_exists( 'pll_translate_string' ) ) { $text = pll_translate_string( $text, $context['code'] ); }
				elseif ( 'wpml' === $context['provider'] ) { $text = apply_filters( 'wpml_translate_single_string', $text, 'GridMaster', self::name( $grid_id, $entry[0], $text ), $context['code'] ); }
			} catch ( \Throwable $error ) { $text = $entry[1]; }
			if ( ! is_string( $text ) || strlen( $text ) > 2048 || '' === trim( $text ) ) { $text = $entry[1]; }
			$target =& $config;
			foreach ( $entry[0] as $key ) { $target =& $target[ $key ]; }
			$target = sanitize_text_field( $text );
			unset( $target );
		}
		return $config;
	}

	/** Generated inside the installed WordPress locale scope, per placement. */
	public static function messages() {
		return array(
			'errorText' => __( 'Could not load posts. Please retry.', 'ajax-filter-posts' ),
			'retryText' => __( 'Retry', 'ajax-filter-posts' ),
			'countsUnavailableText' => __( 'Some filter counts are unavailable. You can still filter results.', 'ajax-filter-posts' ),
			/* translators: %d: Number of visible grid items. */
			'showingItemText' => __( 'Showing %d item.', 'ajax-filter-posts' ),
			/* translators: %d: Number of visible grid items. */
			'showingItemsText' => __( 'Showing %d items.', 'ajax-filter-posts' ),
			'noResultsText' => __( 'No posts found matching your filters.', 'ajax-filter-posts' ),
		);
	}
}
