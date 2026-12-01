<?php
/** Real WordPress switches, include/registration boundaries, persistence and privileged form. */
use GridMaster\Integrations\Addons;
use GridMaster\Sources\Source_Registry;
use GridMaster\Engine\Runtime_Policy;
use GridMaster\Engine\Query_Builder;
use GridMaster\Storage\Grid_Repository;

if ( 'cli' !== PHP_SAPI || ! defined( 'ABSPATH' ) ) { exit; }
$selection = getenv( 'GM_TEST_ADDONS_FIXTURE' );
set_error_handler( static function ( $severity, $message, $file, $line ) {
	if ( ( E_WARNING | E_NOTICE | E_USER_WARNING ) & $severity ) { throw new ErrorException( $message, 0, $severity, $file, $line ); }
	return false;
} );
$paired = defined( 'GRIDMASTER_PRO_VERSION' );
$registry = WP_Block_Type_Registry::get_instance();
$initial = get_option( Addons::OPTION );
$included = implode( "\n", get_included_files() );
foreach ( Addons::catalog() as $addon_id => $addon ) {
	$enabled = $addon_id === $selection;
	gm_check( $enabled === Addons::enabled( $addon_id ), 'Only the explicit selection enables ' . $addon_id );
	if ( empty( $addon['source'] ) ) { continue; }
	$descriptor = Source_Registry::get( $addon['source'] );
	if ( ! $enabled ) {
		gm_check( false === $descriptor['available'] && 'addon_disabled' === $descriptor['reason'] && array() === $descriptor['capabilities'], 'Disabled descriptor has no capabilities: ' . $addon_id );
		$baseline = Grid_Repository::default_config();
		$baseline['source'] = array( 'id' => $addon['source'], 'schema_version' => 1 );
		$baseline['query']['post_type'] = $descriptor['post_types'][0];
		gm_check( ! Source_Registry::validate_config( $baseline ), 'Disabled saved source rejected: ' . $addon_id );
	}
}
foreach ( array( 'tutor-price' => 'tutor-lms', 'tutor-detail' => 'tutor-lms', 'job-detail' => 'wp-job-manager', 'edd-price' => 'edd', 'product-price' => 'woocommerce', 'add-to-cart' => 'woocommerce', 'badge' => 'woocommerce', 'product-rating' => 'woocommerce', 'stock-status' => 'woocommerce', 'sale-countdown' => 'woocommerce', 'quick-view' => 'woocommerce', 'product-compare' => 'woocommerce', 'request-quote' => 'woocommerce', 'variation-swatches' => 'woocommerce', 'product-meta' => 'woocommerce', 'action-bar' => 'woocommerce' ) as $block_slug => $addon_id ) {
	$block_name = 'gridmaster-pro/' . $block_slug;
	$expected = $addon_id === $selection && ( $paired || in_array( $block_slug, array( 'product-price', 'add-to-cart' ), true ) );
	gm_check( $expected === $registry->is_registered( $block_name ), 'Native PHP block startup gate: ' . $block_name );
	if ( $addon_id !== $selection ) {
		$disabled_html = do_blocks( '<!-- wp:' . $block_name . ' -->SAVED_PRIVATE_FALLBACK<!-- /wp:' . $block_name . ' -->' );
		gm_check( '' === ( new WP_Block( parse_blocks( '<!-- wp:' . $block_name . ' -->SAVED_PRIVATE_FALLBACK<!-- /wp:' . $block_name . ' -->' )[0] ) )->render(), 'Direct block render suppresses disabled fallback: ' . $block_name );
		gm_check( '' === $disabled_html, 'Disabled block never leaks saved HTML: ' . $block_name . ' actual=' . wp_json_encode( $disabled_html ) );
	}
}
gm_check( $registry->is_registered( 'gridmaster/grid' ) && $registry->is_registered( 'gridmaster/card' ), 'Core blocks remain registered' );
if ( $paired ) {
	gm_check( ( 'tutor-lms' === $selection ) === class_exists( '\\GridMasterPro\\Query\\Tutor_Instructor_Query' ), 'Instructor query provider follows the Tutor startup switch' );
	gm_check( ( 'tutor-lms' === $selection ) === class_exists( '\\GridMasterPro\\Facets\\Tutor_Instructor_Facet' ), 'Instructor facet follows the Tutor startup switch' );
	gm_check( ( 'tutor-lms' === $selection ) === class_exists( '\\GridMasterPro\\Blocks\\Tutor_Instructors' ), 'Instructor provider file follows the Tutor startup switch' );
	gm_check( ( 'tutor-lms' === $selection ) === class_exists( '\\GridMasterPro\\Blocks\\Tutor_Price' ), 'Native monetary provider file follows the Tutor startup switch' );
	gm_check( ! class_exists( '\\GridMasterPro\\Blocks\\Tutor_Woo_Price' ), 'Linked Woo provider requires both optional switches, not either one alone' );
	gm_check( ! class_exists( '\\GridMasterPro\\Blocks\\Tutor_EDD_Price' ), 'Linked EDD provider requires both optional switches, not either one alone' );
	foreach ( array( 'Job_Manager_Query' => 'wp-job-manager', 'Tutor_Catalogue_Query' => 'tutor-lms' ) as $class => $addon_id ) {
		gm_check( ( $addon_id === $selection ) === class_exists( '\\GridMasterPro\\Query\\' . $class ), 'Native query file gated: ' . $class );
	}
	foreach ( array( 'Job_Facets' => 'wp-job-manager', 'Tutor_Difficulty_Facet' => 'tutor-lms', 'Woo_Facets' => 'woocommerce' ) as $class => $addon_id ) {
		gm_check( ( $addon_id === $selection ) === class_exists( '\\GridMasterPro\\Facets\\' . $class ), 'Native facet file gated: ' . $class );
	}
	gm_check( ( 'woocommerce' === $selection ) === class_exists( '\\GridMasterPro\\Integrations\\Woo_Extension_Bridge' ), 'Secondary block include cannot reload a disabled commerce bridge' );
	gm_check( ( 'woocommerce' === $selection ) === class_exists( '\\GridMasterPro\\Query\\Woo_Lookup' ), 'Woo lookup file gated' );
	gm_check( ( 'woocommerce' === $selection ) === class_exists( '\\GridMasterPro\\Query\\Woo_Variations' ), 'Woo variation file gated' );
	gm_check( $registry->is_registered( 'gridmaster-pro/card-video' ) && $registry->is_registered( 'gridmaster-pro/bookmark-button' ), 'Generic Pro blocks remain registered' );
	gm_check( ( 'woocommerce' === $selection ) === ( false !== has_action( 'wp_ajax_nopriv_gm_compare_products' ) ), 'Disabled commerce action does not register' );
	wp_dequeue_style( 'gridmaster-pro-facets' );
	\GridMasterPro\Assets\Pro_Assets::detect_and_enqueue_from_content( '', array( 'facets' => array( array( 'type' => 'tutor-instructor' ) ) ) );
	gm_check( ! wp_style_is( 'gridmaster-pro-facets', 'enqueued' ), 'Disabled or missing native instructor dependency does not enqueue its facet styles' );
	\GridMasterPro\Assets\Pro_Assets::detect_and_enqueue_from_content( '<!-- wp:gridmaster-pro/add-to-cart /--><!-- wp:gridmaster-pro/sale-countdown /--><!-- wp:gridmaster-pro/variation-swatches /--><!-- wp:gridmaster-pro/quick-view /--><!-- wp:gridmaster-pro/product-compare /--><!-- wp:gridmaster-pro/request-quote /-->' );
	if ( 'woocommerce' !== $selection ) {
		foreach ( array( 'cart', 'countdown', 'swatches', 'quick-view', 'compare', 'quote' ) as $feature ) { gm_check( ! wp_script_is( 'gridmaster-pro-' . $feature, 'enqueued' ), 'Disabled serialized tokens cannot enqueue ' . $feature ); }
	}
}
gm_check( ( 'woocommerce' === $selection ) === ( false !== strpos( $included, '/inc/Commerce/Woo_Catalog.php' ) ), 'Free native Woo policy include gated' );
gm_check( ( 'wp-job-manager' === $selection ) === ( false !== has_filter( 'posts_where', array( 'GridMaster\\Sources\\Job_Manager', 'open_jobs_where' ) ) ), 'Disabled native open-job SQL hook is absent' );
// Simulate active host builders without loading vendor plugins or themes.
define( 'ELEMENTOR_VERSION', 'fixture' );
define( 'BRICKS_VERSION', 'fixture' );
define( 'WPB_VC_VERSION', 'fixture' );
class FLBuilder {}
( new \GridMaster\Integrations\Integrations_Manager() )->load_active_integrations();
$after_builders = implode( "\n", get_included_files() );
foreach ( array( 'elementor' => 'Elementor', 'beaver' => 'Beaver', 'bricks' => 'Bricks', 'wpbakery' => 'WPBakery', 'widget' => 'Widget' ) as $builder_id => $folder ) {
	gm_check( ( $selection === $builder_id ) === ( false !== strpos( $after_builders, '/inc/Integrations/' . $folder . '/Loader.php' ) ), 'Only enabled builder loader included: ' . $folder );
}
$public_id = wp_insert_post( array( 'post_title' => 'Core unaffected fixture', 'post_status' => 'publish' ) );
gm_check( in_array( $public_id, wp_list_pluck( Query_Builder::execute( array( 'post_type' => 'post' ) )->posts, 'ID' ), true ), 'Core WordPress query remains usable' );
if ( 'woocommerce' !== $selection ) {
	if ( ! class_exists( 'WP_Screen' ) ) { require_once ABSPATH . 'wp-admin/includes/class-wp-screen.php'; }
	$badge_screen_before = $GLOBALS['current_screen'] ?? null;
	$GLOBALS['current_screen'] = WP_Screen::get( 'dashboard' );
	try {
		$badge_context = new WP_Block( array( 'blockName' => 'gridmaster/badge', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ), array( 'postId' => $public_id, 'postType' => 'post' ) );
		$free_block_renderer = ( new ReflectionClass( '\GridMaster\Blocks' ) )->newInstanceWithoutConstructor();
		foreach ( array( 'sale', 'discount' ) as $native_badge ) { gm_check( '' === $free_block_renderer->render_badge( array( 'badgeType' => $native_badge ), '', $badge_context ), 'Disabled Woo preview cannot fabricate a native sale badge: ' . $native_badge ); }
		gm_check( false !== strpos( $free_block_renderer->render_badge( array( 'badgeType' => 'static', 'text' => 'Retained core badge' ), '', $badge_context ), 'Retained core badge' ), 'Generic static badge still renders in the same preview context' );
	} finally { $GLOBALS['current_screen'] = $badge_screen_before; }
}
if ( $paired && 'woocommerce' !== $selection ) {
	$bookmark = new WP_Block( array( 'blockName' => 'gridmaster-pro/bookmark-button', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ), array( 'postId' => $public_id, 'postType' => 'post' ) );
	$bookmark_renderer = ( new ReflectionClass( '\\GridMasterPro\\Blocks\\Pro_Blocks' ) )->newInstanceWithoutConstructor();
	gm_check( '' !== $bookmark_renderer->render_bookmark_button( array( 'provider' => 'yith' ), '', $bookmark ) && ! class_exists( '\\GridMasterPro\\Integrations\\Woo_Extension_Bridge' ), 'Generic bookmarks retain their native fallback without loading the disabled Woo bridge' );
}
foreach ( array( 'product' => 'woocommerce', 'download' => 'edd', 'job_listing' => 'wp-job-manager', 'gm_course_fixture' => 'tutor-lms' ) as $post_type => $addon_id ) {
	if ( ! post_type_exists( $post_type ) ) { register_post_type( $post_type, array( 'public' => true, 'capabilities' => array( 'read_post' => 'gm_course_fixture' === $post_type ? 'read_tutor_course' : 'read_post' ) ) ); }
	if ( $selection === $addon_id ) { continue; }
	$native_id = wp_insert_post( array( 'post_type' => $post_type, 'post_title' => 'DISABLED_NATIVE_SECRET', 'post_status' => 'publish' ) );
	gm_check( ! Runtime_Policy::is_public_post( $native_id ), 'Generic card boundary denies disabled native type ' . $post_type );
	gm_check( array() === Query_Builder::execute( array( 'post_type' => $post_type ) )->posts, 'Generic query denies disabled native type ' . $post_type );
	gm_check( null === Query_Builder::matching_ids_sql( array( 'post_type' => $post_type ) ), 'Aggregate SQL unavailable for disabled native type ' . $post_type );
	gm_check( false === strpos( do_shortcode( '[gridmaster post_type="' . $post_type . '"]' ), 'DISABLED_NATIVE_SECRET' ), 'Legacy shortcode denies disabled native type ' . $post_type );
}
// A disabled addon identity cannot be forged onto a generic query or aggregate.
foreach ( array( 'woocommerce/products' => 'woocommerce', 'edd/downloads' => 'edd', 'wp-job-manager/open-jobs' => 'wp-job-manager', 'tutor-lms/courses' => 'tutor-lms' ) as $native_source => $addon_id ) {
	if ( $selection === $addon_id ) { continue; }
	gm_check( null === Query_Builder::matching_ids_sql( array( 'post_type' => 'post', '_gm_source' => array( 'id' => $native_source, 'schema_version' => 1 ) ) ), 'Direct source marker cannot bypass disabled source ' . $native_source );
}
if ( 'woocommerce' !== $selection ) {
	$woo_probe_calls = 0;
	$probe = static function () use ( &$woo_probe_calls ) { ++$woo_probe_calls; return array( 0 ); };
	add_filter( 'pre_transient_wc_products_onsale', $probe );
	foreach ( array( array( 'product_source' => 'on_sale' ), array( 'search_by_sku' => true, 'search' => 'fixture' ), array( 'orderby' => 'price' ), array( 'product_matching' => 'variation' ), array( 'facets' => array( array( 'type' => 'woo-price-range' ) ) ) ) as $native_rule ) {
		gm_check( null === Query_Builder::matching_ids_sql( array_merge( array( 'post_type' => 'post' ), $native_rule ) ), 'Native Woo rule cannot run through generic source while disabled' );
		if ( $paired ) {
			$args = ( new \GridMasterPro\Query\Pro_Query() )->extend_query_args( array( 'post_type' => 'post' ), $native_rule, array() );
			gm_check( ! empty( $args['_gm_source_failed'] ), 'Direct Pro query declines disabled Woo rule' );
		}
	}
	gm_check( null === Query_Builder::matching_ids_sql( array( 'post_type' => 'post' ), array( 'min_price' => 0 ) ), 'Zero runtime price still needs enabled native integration' );
	remove_filter( 'pre_transient_wc_products_onsale', $probe );
	gm_check( 0 === $woo_probe_calls, 'Disabled generic Woo rules never invoke native sale getter' );
}
// Native source and unknown block definitions remain stored, with public REST denial.
$stored_config = Grid_Repository::default_config();
$stored_config['source'] = array( 'id' => 'tutor-lms/courses', 'schema_version' => 1 );
$stored_config['query']['post_type'] = 'gm_course_fixture';
$stored_config['query']['tutor_difficulty'] = 'expert';
$stored_config['facets'] = array( array( 'type' => 'tutor-difficulty', 'heading' => 'Saved course level' ) );
$stored_markup = '<!-- wp:gridmaster/card --><!-- wp:gridmaster-pro/tutor-detail {"field":"instructors","linkProfiles":true} /--><!-- wp:gridmaster-pro/tutor-price {"showRegularPrice":false} /--><!-- /wp:gridmaster/card -->';
$saved_id = Grid_Repository::save( array( 'title' => 'Disabled addon portability', 'config' => $stored_config, 'block_content' => $stored_markup ) );
$saved = Grid_Repository::get( $saved_id );
gm_check( ! is_wp_error( $saved_id ) && $stored_config === $saved->config && $stored_markup === $saved->block_content, 'Stored native rules/facets/block attributes are retained while unavailable' );
wp_set_current_user( 0 );
$request = new WP_REST_Request( 'POST', '/gridmaster/v2/grids/' . $saved->id . '/render' );
$response = rest_do_request( $request );
gm_check( 503 === $response->get_status() && false === strpos( wp_json_encode( $response->get_data() ), 'DISABLED_NATIVE_SECRET' ), 'Unavailable saved native source REST response is redacted' );
gm_check( $stored_config === Grid_Repository::get( $saved->id )->config && $stored_markup === Grid_Repository::get( $saved->id )->block_content, 'Failed public read never rewrites stored grid' );
$core_grid_id = Grid_Repository::save( array( 'title' => 'Unaffected core grid', 'config' => Grid_Repository::default_config() ) );
$core_response = rest_do_request( new WP_REST_Request( 'POST', '/gridmaster/v2/grids/' . $core_grid_id . '/render' ) );
gm_check( 200 === $core_response->get_status() && false !== strpos( wp_json_encode( $core_response->get_data() ), 'Core unaffected fixture' ), 'Core REST render works with normalized neutral native defaults and optional addons disabled' );
gm_check( $initial === get_option( Addons::OPTION ), 'Public reads do not rewrite addon settings' );
// Warm readiness then disable: settings must take precedence over the descriptor cache.
delete_option( Addons::OPTION );
foreach ( array_keys( Addons::catalog() ) as $addon_id ) { gm_check( Addons::enabled( $addon_id ), 'Legacy default remains enabled: ' . $addon_id ); }
gm_check( ! Addons::enabled( 'future-integration' ), 'Unknown future integration defaults off' );
Source_Registry::get( 'woocommerce/products' );
update_option( Addons::OPTION, array( 'schema_version' => 1, 'addons' => array() ), false );
gm_check( 'addon_disabled' === Source_Registry::get( 'woocommerce/products' )['reason'], 'Warm source readiness cannot bypass disabled switch' );
update_option( Addons::OPTION, false, false );
gm_check( ! Addons::enabled( 'woocommerce' ), 'Malformed stored false cannot become legacy defaults' );
// First activation defaults versus upgrade/reactivation, all in the fresh fixture DB.
delete_option( Addons::OPTION ); delete_option( 'gridmaster_activation_time' );
Addons::initialize_new_install();
gm_check( false === Addons::enabled( 'woocommerce' ) && false === Addons::enabled( 'tutor-lms' ), 'New install defaults off' );
$autoload = $wpdb->get_var( $wpdb->prepare( "SELECT autoload FROM {$wpdb->options} WHERE option_name = %s", Addons::OPTION ) );
gm_check( in_array( $autoload, array( 'no', 'off', 'auto-off' ), true ), 'Addon settings do not autoload' );
update_option( 'gridmaster_activation_time', 123 ); delete_option( Addons::OPTION ); Addons::initialize_new_install();
gm_check( false === get_option( Addons::OPTION, false ) && Addons::enabled( 'woocommerce' ), 'Existing activation is not reset' );
require_once dirname( __DIR__, 2 ) . '/admin/Addons_Page.php';
$page = new \GridMaster\Addons_Page();
foreach ( array( 'all', null, array( 'edd' => array( '1' ) ), array( 'unknown' => '1' ), array( 'edd' => '0' ), array( 'edd' => true ) ) as $malformed ) { gm_check( false === \GridMaster\Addons_Page::validate( $malformed ), 'Malformed form rejected without coercion' ); }
$admin_id = wp_create_user( 'addon_admin', 'fixture-password', 'admin@example.invalid' );
( new WP_User( $admin_id ) )->set_role( 'administrator' );
$subscriber_id = wp_create_user( 'addon_subscriber', 'fixture-password', 'subscriber@example.invalid' );
( new WP_User( $subscriber_id ) )->set_role( 'subscriber' );
$die_filter = static function () { return static function ( $message, $title, $args ) { throw new RuntimeException( 'fixture_die_' . ( $args['response'] ?? 500 ) ); }; };
$redirect = static function () { throw new RuntimeException( 'fixture_redirect' ); };
add_filter( 'wp_die_handler', $die_filter ); add_filter( 'wp_redirect', $redirect );
$save = static function ( $user_id, $nonce, $input ) use ( $page ) {
	wp_set_current_user( $user_id );
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_POST = array( 'gm_addons' => $input ); $_REQUEST = array( '_wpnonce' => $nonce );
	ob_start();
	try { $page->save(); } catch ( RuntimeException $error ) { ob_end_clean(); return $error->getMessage(); }
	ob_end_clean(); return 'unexpected_return';
};
$before_post = get_option( Addons::OPTION, false );
gm_check( 'fixture_die_403' === $save( $subscriber_id, 'bad', array() ), 'Capability rejected independently of nonce' );
wp_set_current_user( $admin_id );
$nonce = wp_create_nonce( 'gridmaster_save_addons' );
$_SERVER['REQUEST_METHOD'] = 'GET';
try { $page->save(); gm_check( false, 'GET rejected' ); } catch ( RuntimeException $error ) { gm_check( 'fixture_die_405' === $error->getMessage(), 'GET cannot mutate addon settings' ); }
gm_check( 'fixture_die_403' === $save( $admin_id, 'bad', array() ), 'Manager still needs valid nonce' );
gm_check( 'fixture_die_403' === $save( $admin_id, array( 'bad' ), array() ), 'Nested nonce rejected before core casting' );
gm_check( 'fixture_die_400' === $save( $admin_id, $nonce, array( 'edd' => array( '1' ) ) ), 'Privileged nested POST rejected' );
gm_check( $before_post === get_option( Addons::OPTION, false ), 'Rejected handlers perform no option write' );
update_option( Addons::OPTION, array( 'schema_version' => 1, 'addons' => array( 'future-integration' => true ) ), false );
gm_check( 'fixture_redirect' === $save( $admin_id, $nonce, array( 'tutor-lms' => '1' ) ), 'Valid handler saves before redirect' );
gm_check( Addons::enabled( 'tutor-lms' ) && ! Addons::enabled( 'edd' ) && true === get_option( Addons::OPTION )['addons']['future-integration'] && ! Addons::enabled( 'future-integration' ), 'Save retains future keys while applying only known switches' );
$before_failure = get_option( Addons::OPTION );
$fail_write = static function ( $new, $old ) { return $old; };
add_filter( 'pre_update_option_' . Addons::OPTION, $fail_write, 10, 2 );
gm_check( 'fixture_die_500' === $save( $admin_id, $nonce, array( 'edd' => '1' ) ), 'Storage failure produces an honest error' );
gm_check( $before_failure === get_option( Addons::OPTION ), 'Failed save retains previous configuration' );
remove_filter( 'pre_update_option_' . Addons::OPTION, $fail_write );
update_option( Addons::OPTION, array( 'schema_version' => 999, 'addons' => array() ), false );
gm_check( 'fixture_die_409' === $save( $admin_id, $nonce, array() ), 'Unknown future schema cannot be overwritten' );
remove_filter( 'wp_die_handler', $die_filter ); remove_filter( 'wp_redirect', $redirect );
$_SERVER['REQUEST_URI'] = '/wp-admin/admin.php?page=gridmaster-addons';
if ( ! $paired ) { define( 'GRIDMASTER_PRO_VERSION', 'legacy-fixture' ); }
ob_start(); $page->render(); $page_html = ob_get_clean();
gm_check( $paired === defined( 'GridMasterProPlugin::ADDONS_API' ) && ( ! $paired ) === ( false !== strpos( $page_html, 'Older Pro versions may still load their integration code.' ) ), 'Manager sees a truthful warning when the premium build lacks startup gating' );
$_POST = array(); $_REQUEST = array();
wp_set_current_user( 0 );
