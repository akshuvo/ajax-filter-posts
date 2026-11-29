<?php
namespace GridMaster\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Public catalogue language only; never accepts a user, locale or currency override. */
class Language_Context {
	private static $context = null;

	private static function unavailable() {
		return new \WP_Error( 'gridmaster_language_unavailable', __( 'This grid’s language is unavailable or has changed. Refresh the page and try again.', 'ajax-filter-posts' ), array( 'status' => 400 ) );
	}

	/** Resolve exclusively against the active vendor's configured language list. */
	public static function resolve( $requested = null ) {
		$explicit = null !== $requested && array() !== $requested;
		if ( $explicit && ( ! is_array( $requested ) || array( 'provider', 'code' ) !== array_keys( array_replace( array( 'provider' => '', 'code' => '' ), $requested ) ) || ! isset( $requested['provider'], $requested['code'] ) || ! is_string( $requested['provider'] ) || ! is_string( $requested['code'] ) ) ) {
			return self::unavailable();
		}
		if ( ! $explicit && null !== self::$context ) {
			return self::$context;
		}
		// Polylang can expose legacy WPML hooks. Prefer its native, guarded API.
		$polylang = function_exists( 'pll_languages_list' ) && function_exists( 'pll_current_language' ) && function_exists( 'pll_default_language' );
		$wpml = defined( 'ICL_SITEPRESS_VERSION' ) && has_filter( 'wpml_current_language' ) && has_filter( 'wpml_active_languages' ) && has_action( 'wpml_switch_language' );
		if ( ! $polylang && ! $wpml ) {
			return $explicit ? self::unavailable() : array();
		}
		$provider = $polylang ? 'polylang' : 'wpml';
		if ( $explicit && $provider !== $requested['provider'] ) {
			return self::unavailable();
		}
		if ( $polylang ) {
			$languages = pll_languages_list( array( 'fields' => 'slug', 'hide_empty' => false ) );
			$current = pll_current_language( 'slug' );
			if ( ! $current ) { $current = pll_default_language( 'slug' ); }
		} else {
			$active = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
			$languages = is_array( $active ) ? array_keys( $active ) : array();
			$current = apply_filters( 'wpml_current_language', null );
			if ( ! $current || 'all' === $current ) { $current = apply_filters( 'wpml_default_language', null ); }
		}
		$code = $explicit ? $requested['code'] : $current;
		if ( ! is_array( $languages ) || count( $languages ) > 100 || ! is_string( $code ) || ! preg_match( '/^[a-zA-Z0-9_-]{1,32}$/D', $code ) || 'all' === $code || ! in_array( $code, $languages, true ) ) {
			return self::unavailable();
		}
		return array( 'provider' => $provider, 'code' => $code );
	}

	/** Scope WPML globals and our own context; Polylang uses documented per-query args. */
	public static function run( $requested, $callback ) {
		$context = self::resolve( $requested );
		if ( is_wp_error( $context ) ) { return $context; }
		$previous = self::$context;
		$previous_wpml = null;
		$switch = false;
		if ( 'wpml' === ( $context['provider'] ?? '' ) ) {
			$previous_wpml = apply_filters( 'wpml_current_language', null );
			$switch = $previous_wpml !== $context['code'];
		}
		self::$context = $context;
		try {
			if ( $switch ) { do_action( 'wpml_switch_language', $context['code'] ); }
			return call_user_func( $callback, $context );
		} finally {
			try {
				if ( $switch ) {
					// WPML 5 closes its own scope with null; 4.x restores the previous code.
					do_action( 'wpml_switch_language', version_compare( ICL_SITEPRESS_VERSION, '5.0', '>=' ) ? null : $previous_wpml );
				}
			} finally {
				self::$context = $previous;
			}
		}
	}

	/** Applied after extension query filters so a source cannot accidentally remove language. */
	public static function query_args( $args, $requested = null ) {
		$context = self::resolve( $requested );
		if ( is_wp_error( $context ) ) {
			$args['post__in'] = array( 0 );
		} elseif ( 'polylang' === ( $context['provider'] ?? '' ) ) {
			$args['lang'] = $context['code'];
		}
		return $args;
	}

	public static function term_args( $args, $requested = null ) {
		$context = self::resolve( $requested );
		if ( is_wp_error( $context ) ) { return $context; }
		if ( 'polylang' === ( $context['provider'] ?? '' ) ) { $args['lang'] = $context['code']; }
		return $args;
	}

	/** Reject a copied foreign-language selection, rather than silently dropping it. */
	public static function accepts_term( $id, $taxonomy, $requested = null ) {
		$context = self::resolve( $requested );
		if ( is_wp_error( $context ) ) { return false; }
		if ( ! $context ) { return true; }
		if ( 'polylang' === $context['provider'] ) {
			if ( ! function_exists( 'pll_is_translated_taxonomy' ) || ! function_exists( 'pll_get_term' ) ) { return false; }
			return ! pll_is_translated_taxonomy( $taxonomy ) || (int) $id === (int) pll_get_term( (int) $id, $context['code'] );
		}
		if ( ! apply_filters( 'wpml_is_translated_taxonomy', false, $taxonomy ) ) { return true; }
		return (int) $id === (int) apply_filters( 'wpml_object_id', (int) $id, $taxonomy, false, $context['code'] );
	}
}
