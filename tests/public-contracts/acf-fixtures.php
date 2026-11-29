<?php
/** API doubles inside the disposable runner; never loads or activates real ACF. */
if ( 'cli' !== PHP_SAPI || ! defined( 'DB_NAME' ) || 0 !== strpos( DB_NAME, 'gm_contract_' ) ) { exit( 1 ); }

$GLOBALS['gm_acf_schema'] = array(
	'field_fixture_text' => array( 'name' => 'gm_acf_text', 'type' => 'text' ),
	'field_fixture_choice' => array( 'name' => 'gm_acf_choice', 'type' => 'select', 'choices' => array( '0' => 'Zero choice', 'one' => 'First choice' ) ),
	'field_fixture_date' => array( 'name' => 'gm_acf_date', 'type' => 'date_picker' ),
	'field_fixture_repeater' => array( 'name' => 'gm_acf_repeater', 'type' => 'repeater' ),
	'field_fixture_multiple' => array( 'name' => 'gm_acf_multiple', 'type' => 'select', 'multiple' => true ),
);
$GLOBALS['gm_acf_definition_calls'] = 0;
$GLOBALS['gm_acf_raw_calls'] = 0;
function get_field_object( $key, $post_id = false, $format = true, $load_value = true ) {
	++$GLOBALS['gm_acf_definition_calls'];
	if ( false !== $format || false !== $load_value ) { throw new RuntimeException( 'Definition lookup must not load values' ); }
	return $GLOBALS['gm_acf_schema'][ $key ] ?? false;
}
function get_field( $key, $post_id = false, $format = true ) {
	++$GLOBALS['gm_acf_raw_calls'];
	if ( false !== $format ) { throw new RuntimeException( 'ACF storage and formatted values must remain separate' ); }
	return get_post_meta( $post_id, $GLOBALS['gm_acf_schema'][ $key ]['name'], true );
}

function gm_test_acf_fields( $post_id ) {
	$base = array( 'provider' => 'acf', 'public' => true, 'label' => 'ACF field', 'type' => 'text' );
	$items = array(
		array_merge( $base, array( 'id' => 'text', 'storage_key' => 'gm_acf_text', 'acf_field_key' => 'field_fixture_text' ) ),
		array_merge( $base, array( 'id' => 'choice', 'storage_key' => 'gm_acf_choice', 'acf_field_key' => 'field_fixture_choice', 'type' => 'choice' ) ),
		array_merge( $base, array( 'id' => 'date', 'storage_key' => 'gm_acf_date', 'acf_field_key' => 'field_fixture_date', 'type' => 'date' ) ),
		array_merge( $base, array( 'id' => 'repeater', 'storage_key' => 'gm_acf_repeater', 'acf_field_key' => 'field_fixture_repeater' ) ),
		array_merge( $base, array( 'id' => 'multiple', 'storage_key' => 'gm_acf_multiple', 'acf_field_key' => 'field_fixture_multiple', 'type' => 'choice' ) ),
		array_merge( $base, array( 'id' => 'mismatch', 'storage_key' => 'gm_other_key', 'acf_field_key' => 'field_fixture_text' ) ),
	);
	$config = array( 'dynamic_fields' => array( 'schema_version' => 1, 'items' => $items ) );
	update_post_meta( $post_id, 'gm_acf_text', 'ACF raw text' );
	update_post_meta( $post_id, 'gm_acf_choice', '0' );
	update_post_meta( $post_id, 'gm_acf_date', '20261129' );
	$values = \GridMaster\Fields\Published_Fields::resolve_many( array( get_post( $post_id ) ), $config )[ $post_id ];
	gm_check( 'ACF raw text' === $values['text']['text'] && 'Zero choice' === $values['choice']['text'] && '0' === $values['choice']['value'], 'ACF API raw values normalize into published text and scalar choice labels' );
	gm_check( '2026-11-29' === $values['date']['value'], 'ACF dates use Ymd storage regardless of UI return format' );
	gm_check( 'unavailable' === $values['repeater']['state'] && 'unavailable' === $values['multiple']['state'] && 'unavailable' === $values['mismatch']['state'], 'Unsupported ACF storage and mismatched names are unavailable without raw fallback' );
	$calls = $GLOBALS['gm_acf_definition_calls'];
	\GridMaster\Fields\Published_Fields::resolve_many( array( get_post( $post_id ) ), $config );
	gm_check( $calls === $GLOBALS['gm_acf_definition_calls'] && 5 === $calls, 'Selected ACF definitions are memoized per request and never crawl field groups' );
	foreach ( array( 'gm_acf_text', 'gm_acf_choice', 'gm_acf_date' ) as $key ) { delete_post_meta( $post_id, $key ); }
}
