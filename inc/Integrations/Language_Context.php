<?php
namespace GridMaster\Integrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Public catalogue language only; never accepts a user, locale or currency override. */
class Language_Context {
	private static $context = null;
	private static $locales = array();
	private static $directions = array();
	private static $failed = false;

	private static function unavailable() {
		return new \WP_Error( 'gridmaster_language_unavailable', __( 'This grid’s language is unavailable or has changed. Refresh the page and try again.', 'ajax-filter-posts' ), array( 'status' => 400 ) );
	}

	/** Resolve exclusively against the active vendor's configured language list. */
	public static function resolve( $requested = null ) {
		if ( self::$failed ) { return self::unavailable(); }
		try { return self::resolve_available( $requested ); }
		catch ( \Throwable $error ) { return self::unavailable(); }
	}

	private static function resolve_available( $requested ) {
		if ( is_array( $requested ) && isset( $requested['_signature'] ) ) { return self::verify( $requested ); }
		$explicit = null !== $requested && array() !== $requested;
		if ( $explicit && ( ! is_array( $requested ) || 2 !== count( $requested ) || ! isset( $requested['provider'], $requested['code'] ) || ! is_string( $requested['provider'] ) || ! is_string( $requested['code'] ) ) ) {
			return self::unavailable();
		}
		if ( ! $explicit && null !== self::$context ) {
			return self::$context;
		}
		if ( $explicit && self::$context && $requested['provider'] === self::$context['provider'] && $requested['code'] === self::$context['code'] ) { return self::$context; }
		// Polylang can expose legacy WPML hooks. Prefer its native, guarded API.
		$polylang = function_exists( 'pll_languages_list' ) && function_exists( 'pll_current_language' ) && function_exists( 'pll_default_language' );
		$wpml = defined( 'ICL_SITEPRESS_VERSION' ) && false !== has_filter( 'wpml_current_language' ) && false !== has_filter( 'wpml_active_languages' ) && false !== has_action( 'wpml_switch_language' );
		if ( ! $polylang && ! $wpml ) {
			return $explicit ? self::unavailable() : array();
		}
		$provider = $polylang ? 'polylang' : 'wpml';
		if ( $explicit && $provider !== $requested['provider'] ) {
			return self::unavailable();
		}
		if ( $polylang ) {
			$languages = pll_languages_list( array( 'fields' => 'slug', 'hide_empty' => false ) );
			$locales = is_array( $languages ) && count( $languages ) <= 100 ? pll_languages_list( array( 'fields' => 'locale', 'hide_empty' => false ) ) : array();
			if ( is_array( $languages ) && is_array( $locales ) && count( $languages ) === count( $locales ) ) {
				$locales = array_values( $locales );
				foreach ( array_values( $languages ) as $index => $slug ) {
					if ( is_string( $slug ) && is_string( $locales[ $index ] ?? null ) ) { self::$locales[ $provider ][ $slug ] = $locales[ $index ]; }
				}
			}
			self::$directions[ $provider ] = array();
			try { $directions = is_array( $languages ) && count( $languages ) <= 100 ? pll_languages_list( array( 'fields' => 'is_rtl', 'hide_empty' => false ) ) : array(); }
			catch ( \Throwable $error ) { $directions = array(); }
			if ( is_array( $languages ) && is_array( $directions ) && count( $languages ) === count( $directions ) ) {
				$directions = array_values( $directions );
				foreach ( array_values( $languages ) as $index => $slug ) {
					if ( is_string( $slug ) && in_array( $directions[ $index ] ?? null, array( false, true, 0, 1 ), true ) ) { self::$directions[ $provider ][ $slug ] = $directions[ $index ] ? 'rtl' : 'ltr'; }
				}
			}
			$current = pll_current_language( 'slug' );
			if ( ! $current ) { $current = pll_default_language( 'slug' ); }
		} else {
			$active = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
			$languages = is_array( $active ) ? array_keys( $active ) : array();
			foreach ( is_array( $active ) ? array_slice( $active, 0, 100, true ) : array() as $slug => $metadata ) {
				if ( is_array( $metadata ) && is_string( $metadata['default_locale'] ?? null ) ) { self::$locales[ $provider ][ $slug ] = $metadata['default_locale']; }
			}
			$current = apply_filters( 'wpml_current_language', null );
			if ( ! $current || 'all' === $current ) { $current = apply_filters( 'wpml_default_language', null ); }
		}
		$code = $explicit ? $requested['code'] : $current;
		if ( ! is_array( $languages ) || count( $languages ) > 100 || ! is_string( $code ) || ! preg_match( '/^[a-zA-Z0-9_-]{1,32}$/D', $code ) || 'all' === $code || ! in_array( $code, $languages, true ) ) {
			return self::unavailable();
		}
		return array( 'provider' => $provider, 'code' => $code );
	}

	/** Semantic placement attributes, independent of the host document or installed locale packs. */
	public static function html_attributes( $requested = null ) {
		$result = self::run( $requested, static function ( $context ) {
			if ( ! $context ) { return array(); }
			$attributes = array();
			foreach ( array( self::$locales[ $context['provider'] ][ $context['code'] ] ?? '', $context['code'] ) as $language ) {
				$language = str_replace( '_', '-', $language );
				if ( strlen( $language ) <= 64 && preg_match( '/^[a-zA-Z]{2,8}(?:-[a-zA-Z0-9]{1,8})*$/D', $language ) ) { $attributes['lang'] = $language; break; }
			}
			$direction = self::$directions[ $context['provider'] ][ $context['code'] ] ?? null;
			if ( 'wpml' === $context['provider'] && false !== has_filter( 'wpml_is_rtl' ) ) {
				try {
					$rtl = apply_filters( 'wpml_is_rtl', null );
					if ( is_bool( $rtl ) ) { $direction = $rtl ? 'rtl' : 'ltr'; }
				} catch ( \Throwable $error ) { $direction = null; }
			}
			if ( in_array( $direction, array( 'rtl', 'ltr' ), true ) ) { $attributes['dir'] = $direction; }
			return $attributes;
		} );
		return is_wp_error( $result ) ? array() : $result;
	}

	/** Public transport is bound to the server-rendered language and viewer, not a switcher. */
	public static function sign( $context ) {
		if ( ! $context ) { return array(); }
		$context = array( 'provider' => $context['provider'], 'code' => $context['code'], '_expires' => time() + 2 * DAY_IN_SECONDS );
		$context['_signature'] = hash_hmac( 'sha256', wp_json_encode( array( $context, get_current_user_id() ) ), wp_salt( 'auth' ) );
		return $context;
	}

	public static function verify( $context ) {
		if ( ! is_array( $context ) || 4 !== count( $context ) || ! isset( $context['provider'], $context['code'], $context['_expires'], $context['_signature'] ) || ! is_string( $context['provider'] ) || ! is_string( $context['code'] ) || ! is_scalar( $context['_expires'] ) || ! ctype_digit( (string) $context['_expires'] ) || (int) $context['_expires'] < time() || ! is_string( $context['_signature'] ) ) { return self::unavailable(); }
		$payload = array( 'provider' => $context['provider'], 'code' => $context['code'], '_expires' => (int) $context['_expires'] );
		$expected = hash_hmac( 'sha256', wp_json_encode( array( $payload, get_current_user_id() ) ), wp_salt( 'auth' ) );
		if ( ! hash_equals( $expected, $context['_signature'] ) ) { return self::unavailable(); }
		return self::resolve( array( 'provider' => $context['provider'], 'code' => $context['code'] ) );
	}

	/** Scope WPML globals and our own context; Polylang uses documented per-query args. */
	public static function run( $requested, $callback ) {
		$context = self::resolve( $requested );
		if ( is_wp_error( $context ) ) { return $context; }
		$previous = self::$context;
		$previous_wpml = null;
		$switch = false;
		$locale_switched = false;
		if ( 'wpml' === ( $context['provider'] ?? '' ) ) {
			try { $previous_wpml = apply_filters( 'wpml_current_language', null ); }
			catch ( \Throwable $error ) { return self::unavailable(); }
			$switch = $previous_wpml !== $context['code'];
		}
		self::$context = $context;
		$result = null;
		$entered = true;
		try {
			if ( $switch ) {
				try {
					do_action( 'wpml_switch_language', $context['code'] );
					$entered = $context['code'] === apply_filters( 'wpml_current_language', null );
				} catch ( \Throwable $error ) { $entered = false; }
			}
			if ( $entered ) {
				$locale = self::$locales[ $context['provider'] ?? '' ][ $context['code'] ?? '' ] ?? '';
				if ( $locale && preg_match( '/^[a-zA-Z][a-zA-Z0-9_@-]{1,39}$/D', $locale ) && function_exists( 'switch_to_locale' ) ) { $locale_switched = switch_to_locale( $locale ); }
				$result = call_user_func( $callback, $context );
			}
		} finally {
			try {
				if ( $switch ) {
					// WPML 5 closes its own scope with null; 4.x restores the previous code.
					do_action( 'wpml_switch_language', version_compare( ICL_SITEPRESS_VERSION, '5.0', '>=' ) ? null : $previous_wpml );
					if ( $previous_wpml !== apply_filters( 'wpml_current_language', null ) ) { self::$failed = true; }
				}
			} catch ( \Throwable $error ) {
				// The vendor's global context is uncertain; no later grid may use it this request.
				self::$failed = true;
			} finally {
				try { if ( $locale_switched ) { restore_previous_locale(); } }
				finally { self::$context = $previous; }
			}
		}
		return self::$failed || ! $entered ? self::unavailable() : $result;
	}

	/** Applied after extension query filters so a source cannot accidentally remove language. */
	public static function query_args( $args, $requested = null, $saved_query = array() ) {
		$context = self::resolve( $requested );
		if ( is_wp_error( $context ) ) {
			$args['post__in'] = array( 0 );
		} elseif ( 'polylang' === ( $context['provider'] ?? '' ) ) {
			$args['lang'] = $context['code'];
		}
		if ( ! is_wp_error( $context ) && $context ) {
			require_once __DIR__ . '/Language_Config.php';
			$mapped = Language_Config::query_args( $args, $context, $saved_query );
			if ( is_wp_error( $mapped ) ) { $args['post__in'] = array( 0 ); $args['_gm_language_mapping_failed'] = true; } else { $args = $mapped; }
		}
		return $args;
	}

	public static function term_args( $args, $requested = null ) {
		$context = self::resolve( $requested );
		if ( is_wp_error( $context ) ) { return $context; }
		if ( 'polylang' === ( $context['provider'] ?? '' ) ) { $args['lang'] = $context['code']; }
		if ( $context ) {
			require_once __DIR__ . '/Language_Config.php';
			$args = Language_Config::term_args( $args, $context );
		}
		return $args;
	}

	/** Reject a copied foreign-language selection, rather than silently dropping it. */
	public static function accepts_term( $id, $taxonomy, $requested = null ) {
		try { return self::accepts_available_term( $id, $taxonomy, $requested ); }
		catch ( \Throwable $error ) { return false; }
	}

	private static function accepts_available_term( $id, $taxonomy, $requested ) {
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
