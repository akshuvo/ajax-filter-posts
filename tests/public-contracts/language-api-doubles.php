<?php
/** Vendor API doubles only. This does not load or certify a multilingual plugin. */
if ( ! defined( 'ABSPATH' ) || 'cli' !== PHP_SAPI ) { exit( 1 ); }

function gm_language_api_probe( $operation ) {
	if ( $operation === ( $GLOBALS['gm_language_api_failure'] ?? '' ) ) { throw new RuntimeException( 'LANGUAGE_VENDOR_SECRET' ); }
}

if ( 'polylang' === getenv( 'GM_TEST_LANGUAGE' ) ) {
	function pll_languages_list( $args = array() ) { gm_language_api_probe( 'list' ); if ( 'is_rtl' === ( $args['fields'] ?? '' ) ) { gm_language_api_probe( 'direction' ); } return array( 'locale' => array( 'en_US', 'fr_FR', 'ar' ), 'is_rtl' => array( false, false, true ) )[ $args['fields'] ?? '' ] ?? array( 'en', 'fr', 'ar' ); }
	function pll_current_language( $value = 'slug' ) { gm_language_api_probe( 'current' ); return $GLOBALS['gm_language_current']; }
	function pll_default_language( $value = 'slug' ) { return 'en'; }
	function pll_is_translated_taxonomy( $taxonomy ) { gm_language_api_probe( 'taxonomy' ); return 'category' === $taxonomy; }
	function pll_get_term( $id, $lang = null ) { gm_language_api_probe( 'term' ); return $GLOBALS['gm_language_term_map'][ $id ][ $lang ] ?? 0; }
	function pll_is_translated_post_type( $type ) { gm_language_api_probe( 'post_type' ); return 'post' === $type; }
	function pll_get_post( $id, $lang = null ) { gm_language_api_probe( 'post' ); ++$GLOBALS['gm_language_mapping_calls']; return $GLOBALS['gm_language_post_map'][ $id ][ $lang ] ?? 0; }
	function pll_register_string( $name, $text, $group = '' ) {
		if ( ! empty( $GLOBALS['gm_language_registration_failure'] ) ) { throw new RuntimeException( 'Vendor registration failed' ); }
		$GLOBALS['gm_language_registered'][ $group . '|' . $name ] = $text;
	}
	function pll_translate_string( $text, $language ) { return $GLOBALS['gm_language_translations'][ $text ][ $language ] ?? $text; }
	// Polylang 3.9.2's public WPML bridge persists string registrations across requests.
	add_action( 'wpml_register_single_string', static function ( $group, $name, $text ) { pll_register_string( $name, $text, $group ); }, 10, 3 );
} else {
	define( 'ICL_SITEPRESS_VERSION', 'wpml5' === getenv( 'GM_TEST_LANGUAGE' ) ? '5.0' : '4.8' );
	add_filter( 'wpml_active_languages', static function () { gm_language_api_probe( 'list' ); return array( 'en' => array( 'default_locale' => 'en_US' ), 'fr' => array( 'default_locale' => 'fr_FR' ), 'ar' => array( 'default_locale' => 'ar' ) ); } );
	add_filter( 'wpml_current_language', static function () { gm_language_api_probe( 'current' ); return $GLOBALS['gm_language_current']; } );
	add_filter( 'wpml_default_language', static function () { return 'en'; } );
	add_filter( 'wpml_is_rtl', static function () { gm_language_api_probe( 'direction' ); return 'ar' === $GLOBALS['gm_language_current']; } );
	add_filter( 'wpml_is_translated_taxonomy', static function ( $value, $taxonomy ) { gm_language_api_probe( 'taxonomy' ); return 'category' === $taxonomy; }, 10, 2 );
	add_filter( 'wpml_is_translated_post_type', static function ( $value, $type ) { gm_language_api_probe( 'post_type' ); return 'post' === $type; }, 10, 2 );
	add_filter( 'wpml_object_id', static function ( $id, $type, $fallback, $lang ) { gm_language_api_probe( 'post' === $type ? 'post' : 'term' ); ++$GLOBALS['gm_language_mapping_calls']; return 'post' === $type ? ( $GLOBALS['gm_language_post_map'][ $id ][ $lang ] ?? 0 ) : ( $GLOBALS['gm_language_term_map'][ $id ][ $lang ] ?? 0 ); }, 10, 4 );
	add_action( 'wpml_register_single_string', static function ( $group, $name, $text ) {
		if ( ! empty( $GLOBALS['gm_language_registration_failure'] ) ) { throw new RuntimeException( 'Vendor registration failed' ); }
		$GLOBALS['gm_language_registered'][ $group . '|' . $name ] = $text;
	}, 10, 3 );
	add_filter( 'wpml_translate_single_string', static function ( $text, $group, $name, $language ) {
		if ( ! isset( $GLOBALS['gm_language_registered'][ $group . '|' . $name ] ) ) { return $text; }
		return $GLOBALS['gm_language_translations'][ $text ][ $language ] ?? $text;
	}, 10, 4 );
	add_action( 'wpml_switch_language', static function ( $language ) {
		$GLOBALS['gm_language_switches'][] = $language;
		if ( version_compare( ICL_SITEPRESS_VERSION, '5.0', '>=' ) ) {
			if ( null === $language ) { $GLOBALS['gm_language_current'] = array_pop( $GLOBALS['gm_language_stack'] ); return; }
			$GLOBALS['gm_language_stack'][] = $GLOBALS['gm_language_current'];
		}
		$GLOBALS['gm_language_current'] = $language;
	} );
}
