<?php
/** Save notification and authored-label behavior with real storage and explicit vendor doubles. */
if ( ! defined( 'ABSPATH' ) || 'cli' !== PHP_SAPI ) { exit( 1 ); }

$label_user = get_current_user_id();
$labels_config = $language_config;
$labels_config['facets'][0]['heading'] = 'Browse library';
$labels_config['facets'][0]['all_label'] = 'Everything';
$labels_config['facets'][1] = array( 'type' => 'search', 'placeholder' => 'Search library' );
$labels_config['layout']['drawer_button_label'] = 'Refine library';
$labels_config['pagination']['load_more_text'] = 'More library items';
$labels_config['query']['search'] = 'PRIVATE_QUERY_CANARY';
$labels_config['custom_code']['js'] = 'PRIVATE_SCRIPT_CANARY';
$GLOBALS['gm_language_registered'] = array();
wp_set_current_user( 0 );
$guest_labels = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Guest internal fixture', 'config' => $labels_config ) );
gm_check( $guest_labels > 0 && array() === $GLOBALS['gm_language_registered'], 'Internal save without management capability does not register translation strings' );
wp_set_current_user( $admin );
$labels_grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Authored labels', 'config' => $labels_config ) );
gm_check( $labels_grid > 0 && in_array( 'Browse library', $GLOBALS['gm_language_registered'], true ) && in_array( 'More library items', $GLOBALS['gm_language_registered'], true ), 'Successful manager save registers allowlisted authored filter/layout/pagination strings' );
gm_check( false === strpos( wp_json_encode( $GLOBALS['gm_language_registered'] ), 'PRIVATE_' ), 'Private query/code fields never enter translation registration' );
$registered_initial = $GLOBALS['gm_language_registered'];
$GLOBALS['gm_language_translations'] = array(
	'Browse library' => array( 'fr' => 'Parcourir <script>ALERT_CANARY</script>' ),
	'Everything' => array( 'fr' => 'Tous les éléments' ),
	'Search library' => array( 'fr' => 'Rechercher les éléments' ),
	'Refine library' => array( 'fr' => 'Affiner les éléments' ),
);
$labels_plain = $labels_config;
$labels_plain['query']['search'] = '';
$labels_plain['custom_code']['js'] = '';
\GridMaster\Storage\Grid_Repository::save( array( 'id' => $labels_grid, 'title' => 'Authored labels', 'config' => $labels_plain ) );
$stored_labels = \GridMaster\Storage\Grid_Repository::get( $labels_grid )->config;
wp_set_current_user( 0 );
$label_html = \GridMaster\Engine\Grid_Renderer::render_grid( $labels_grid, array( 'language' => $french ) );
gm_check( false !== strpos( $label_html, 'Tous les éléments' ) && false !== strpos( $label_html, 'Rechercher les éléments' ) && false !== strpos( $label_html, 'Parcourir' ) && false === strpos( $label_html, 'ALERT_CANARY' ), 'Target-language authored labels render as safe plain text through existing handlers' );
gm_check( $registered_initial === $GLOBALS['gm_language_registered'] && $stored_labels === \GridMaster\Storage\Grid_Repository::get( $labels_grid )->config, 'Public translated rendering performs no string registration or definition write' );
preg_match( '/data-runtime-messages="([^"]+)"/', $label_html, $message_match );
$placement_messages = json_decode( html_entity_decode( $message_match[1] ?? '', ENT_QUOTES, 'UTF-8' ), true );
gm_check( 'Réessayer' === ( $placement_messages['retryText'] ?? '' ) && 'Éléments : %d.' === ( $placement_messages['showingItemsText'] ?? '' ), 'Placement runtime messages use the scoped WordPress locale without changing global asset messages' );
$no_translation = \GridMaster\Integrations\Language_Labels::config( $labels_plain, $labels_grid, $arabic );
gm_check( $labels_plain['facets'][0]['heading'] === $no_translation['facets'][0]['heading'], 'Missing label translations preserve the original authored text' );

wp_set_current_user( $admin );
$changed_labels = $labels_plain;
$changed_labels['facets'][0]['heading'] = 'Browse updated library';
\GridMaster\Storage\Grid_Repository::save( array( 'id' => $labels_grid, 'title' => 'Authored labels', 'config' => $changed_labels ) );
gm_check( count( $GLOBALS['gm_language_registered'] ) === count( $registered_initial ) + 1, 'Changed source text receives a distinct registration identity without deleting vendor translations' );
$changed_render = \GridMaster\Integrations\Language_Labels::config( $changed_labels, $labels_grid, $french );
gm_check( 'Browse updated library' === $changed_render['facets'][0]['heading'], 'Edited source labels cannot reuse a stale translation identity' );

$registration_before_failure = $GLOBALS['gm_language_registered'];
$failed_config = $changed_labels;
$failed_config['facets'][0]['heading'] = 'Failed write label';
$fail_write = static function ( $sql ) {
	$table = preg_quote( \GridMaster\Storage\Grid_Repository::table(), '/' );
	return preg_match( '/^UPDATE\s+`?' . $table . '`?\s+SET/i', $sql ) ? 'UPDATE gm_language_missing_fixture_table SET id = 1' : $sql;
};
$old_suppress = $wpdb->suppress_errors( true );
add_filter( 'query', $fail_write );
$failed_labels = \GridMaster\Storage\Grid_Repository::save( array( 'id' => $labels_grid, 'title' => 'Authored labels', 'config' => $failed_config ) );
remove_filter( 'query', $fail_write );
$wpdb->suppress_errors( $old_suppress );
gm_check( is_wp_error( $failed_labels ) && $registration_before_failure === $GLOBALS['gm_language_registered'], 'Failed grid storage/rollback never registers uncommitted labels' );
$GLOBALS['gm_language_registration_failure'] = true;
$vendor_failure = \GridMaster\Storage\Grid_Repository::save( array( 'id' => $labels_grid, 'title' => 'Authored labels', 'config' => $labels_plain ) );
$GLOBALS['gm_language_registration_failure'] = false;
gm_check( $labels_grid === $vendor_failure && 'Browse library' === \GridMaster\Storage\Grid_Repository::get( $labels_grid )->config['facets'][0]['heading'], 'Optional vendor registration failure does not undo or misreport a successful grid save' );
$many_labels = array( 'facets' => array_fill( 0, 100, array( 'heading' => 'Bounded heading', 'all_label' => 'Bounded all', 'placeholder' => 'Bounded search', 'label' => 'Bounded label', 'text' => 'Bounded text' ) ) );
$GLOBALS['gm_language_registered'] = array();
\GridMaster\Integrations\Language_Labels::register_saved( $labels_grid, $many_labels );
gm_check( 200 === count( $GLOBALS['gm_language_registered'] ), 'Authored-label registration obeys its per-save string budget' );
wp_set_current_user( $label_user );
