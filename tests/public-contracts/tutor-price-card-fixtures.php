<?php
/** Real native currency facts and public card policy, in the runner's disposable DB only. */
if ( 'cli' !== PHP_SAPI || ! defined( 'ABSPATH' ) ) { exit; }
$price_registered = WP_Block_Type_Registry::get_instance()->get_registered( 'gridmaster-pro/tutor-price' );
$price_paired = class_exists( '\GridMasterPro\Blocks\Pro_Blocks' );
gm_check( $price_paired === ( null !== $price_registered ), 'Course price server registration follows the loaded edition' );
$price_options_before = get_option( 'tutor_option', null );
$price_user_before = get_current_user_id();
$price_native_options = array( 'monetize_by' => 'tutor', 'currency_code' => 'USD', 'currency_position' => 'left', 'thousand_separator' => ',', 'decimal_separator' => '.', 'number_of_decimals' => 2 );
$wpdb->insert( $wpdb->posts, array( 'post_title' => 'Public monetary card', 'post_type' => tutor()->course_post_type, 'post_status' => 'publish', 'post_author' => $admin, 'post_date' => current_time( 'mysql' ) ) );
$price_course_id = (int) $wpdb->insert_id; clean_post_cache( $price_course_id );
$price_card_markup = '<!-- wp:gridmaster/card --><!-- wp:gridmaster/title /--><!-- wp:gridmaster-pro/tutor-price /--><!-- /wp:gridmaster/card -->';
try {
	update_option( 'tutor_option', $price_native_options, false );
	update_post_meta( $price_course_id, \TUTOR\Course::COURSE_PRICE_TYPE_META, 'paid' );
	update_post_meta( $price_course_id, \TUTOR\Course::COURSE_PRICE_META, '1250.50' );
	update_post_meta( $price_course_id, \TUTOR\Course::COURSE_SALE_PRICE_META, '1000.25' );
	if ( $price_paired ) {
		$price_blocks = ( new ReflectionClass( '\GridMasterPro\Blocks\Pro_Blocks' ) )->newInstanceWithoutConstructor();
		$price_render = static function ( $id, $attributes = array() ) use ( $price_blocks ) {
			$block = new WP_Block( array( 'blockName' => 'gridmaster-pro/tutor-price', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ), array( 'postId' => $id, 'postType' => get_post_type( $id ) ) );
			return $price_blocks->render_tutor_price( $attributes, '', $block );
		};
		$price_fallback = static function ( $html ) { return false !== strpos( $html, 'Pricing is unavailable.' ) && false !== strpos( $html, 'View pricing options' ) && false !== strpos( $html, 'role="status"' ) && false === strpos( $html, 'PRIVATE_PRICE' ) && false === strpos( $html, '$' ); };
		gm_check( true === $price_registered->attributes['showRegularPrice']['default'] && array( 'postId', 'postType' ) === $price_registered->uses_context, 'Course price server attribute and context schema' );
		gm_check( in_array( 'tutor-price', \GridMaster\Sources\Source_Registry::get( 'tutor-lms/courses' )['capabilities'], true ), 'Native monetary engine advertises its separate loaded card capability' );
		foreach ( array( 0, $admin ) as $price_viewer ) {
			wp_set_current_user( $price_viewer );
			$html = $price_render( $price_course_id );
			gm_check( false !== strpos( $html, '$1,000.25' ) && false !== strpos( $html, '<del>$1,250.50</del>' ), 'Public native sale amount and regular price, viewer ' . $price_viewer );
			gm_check( false === strpos( $price_render( $price_course_id, array( 'showRegularPrice' => false ) ), '<del>' ), 'Regular-price toggle preserves the active price, viewer ' . $price_viewer );
			update_post_meta( $price_course_id, \TUTOR\Course::COURSE_PRICE_TYPE_META, 'free' );
			gm_check( false !== strpos( $price_render( $price_course_id ), '>Free</div>' ), 'Only explicit native free type gets the Free label, viewer ' . $price_viewer );
			update_post_meta( $price_course_id, \TUTOR\Course::COURSE_PRICE_TYPE_META, 'paid' );
			foreach ( array( $public, $courses['private'], $courses['password'], $courses['draft'], $learning_posts[ $lesson_type ], 999999999 ) as $denied_id ) {
				gm_check( '' === $price_render( $denied_id ) && '' === \GridMasterPro\Blocks\Tutor_Price::render( $denied_id, array() ), 'Monetary card rejects wrong/private/password/draft/learning/missing context, viewer ' . $price_viewer );
			}
		}
		wp_set_current_user( 0 );
		update_option( 'tutor_option', array_merge( $price_native_options, array( 'currency_code' => 'EUR', 'currency_position' => 'right', 'decimal_separator' => ',', 'thousand_separator' => '.' ) ), false );
		gm_check( false !== strpos( $price_render( $price_course_id ), '1.000,25€' ) && false !== strpos( $price_render( $price_course_id ), '<del>1.250,50€</del>' ), 'Native EUR position and separators survive escaped monetary display' );
		update_option( 'tutor_option', $price_native_options, false );
		foreach ( array( '', '0' ) as $price_zero_sale ) {
			update_post_meta( $price_course_id, \TUTOR\Course::COURSE_SALE_PRICE_META, $price_zero_sale );
			$html = $price_render( $price_course_id );
			gm_check( false !== strpos( $html, '$1,250.50' ) && false === strpos( $html, '<del>' ) && false === strpos( $html, '>Free<' ), 'Native absent/zero sale is a regular paid price' );
		}
		foreach ( array( '', '0', '-1', 'NaN', 'INF', '1e3', '1,20', '1000000000000', '1.1234567', array( 'PRIVATE_PRICE' ) ) as $invalid_price ) {
			update_post_meta( $price_course_id, \TUTOR\Course::COURSE_PRICE_META, $invalid_price );
			gm_check( $price_fallback( $price_render( $price_course_id ) ), 'Invalid/zero paid amount produces an honest redacted fallback' );
		}
		update_post_meta( $price_course_id, \TUTOR\Course::COURSE_PRICE_META, '1250.50' );
		foreach ( array( '-2', '1250.50', '1500', array(), 'PRIVATE_PRICE' ) as $invalid_sale ) {
			update_post_meta( $price_course_id, \TUTOR\Course::COURSE_SALE_PRICE_META, $invalid_sale );
			gm_check( $price_fallback( $price_render( $price_course_id ) ), 'Invalid/equal/higher sale amount never creates a misleading discount' );
		}
		update_post_meta( $price_course_id, \TUTOR\Course::COURSE_SALE_PRICE_META, '1000.25' );
		foreach ( array( '', 'subscription', 'PRIVATE_PRICE', array( 'paid' ) ) as $invalid_type ) {
			update_post_meta( $price_course_id, \TUTOR\Course::COURSE_PRICE_TYPE_META, $invalid_type );
			gm_check( $price_fallback( $price_render( $price_course_id ) ), 'Unsupported course monetary type does not become Free or a single-purchase price' );
		}
		update_post_meta( $price_course_id, \TUTOR\Course::COURSE_PRICE_TYPE_META, 'paid' );
		foreach ( array( 'pmpro', 'future' ) as $unsupported_engine ) {
			update_option( 'tutor_option', array_merge( $price_native_options, array( 'monetize_by' => $unsupported_engine ) ), false );
			gm_check( $price_fallback( $price_render( $price_course_id ) ) && ! in_array( 'tutor-price', \GridMaster\Sources\Source_Registry::get( 'tutor-lms/courses' )['capabilities'], true ), 'Linked/unknown engine is unavailable, never read through mixed native getter: ' . $unsupported_engine );
		}
		foreach ( array( true, false ) as $tax_included ) {
			update_option( 'tutor_option', array_merge( $price_native_options, array( 'ecommerce_tax' => wp_json_encode( array( 'enable_tax' => true, 'is_tax_included_in_price' => $tax_included, 'show_price_with_tax' => true, 'rates' => array( array( 'country' => 1, 'rate' => 10 ) ) ) ) ) ), false );
			foreach ( array( 0, $admin ) as $price_viewer ) {
				wp_set_current_user( $price_viewer );
				gm_check( $price_fallback( $price_render( $price_course_id ) ), 'Configured inclusive/exclusive tax returns the same public fallback, viewer ' . $price_viewer );
			}
		}
		foreach ( array( array( 'ecommerce_tax' => '{broken' ), array( 'ecommerce_tax' => '[]' ), array( 'number_of_decimals' => 100000 ), array( 'currency_code' => array() ), array( 'currency_code' => 'XYZ' ), array( 'decimal_separator' => '<script>PRIVATE_PRICE</script>' ), array( 'currency_position' => array() ) ) as $invalid_options ) {
			update_option( 'tutor_option', array_merge( $price_native_options, $invalid_options ), false );
			gm_check( $price_fallback( $price_render( $price_course_id ) ), 'Malformed native monetary options fail before formatter/tax casts' );
		}
		update_option( 'tutor_option', $price_native_options, false );
		foreach ( array( 'is_course_paid', 'is_course_purchasable', 'get_tutor_course_price', 'tutor_course_formatted_price', 'tutor_course_price', 'tutor_course_sell_by' ) as $pricing_hook ) {
			$hook_calls = 0;
			$price_policy = static function () use ( &$hook_calls ) { ++$hook_calls; throw new RuntimeException( 'PRIVATE_PRICE_POLICY' ); };
			add_filter( $pricing_hook, $price_policy );
			try { gm_check( $price_fallback( $price_render( $price_course_id ) ) && 0 === $hook_calls, 'Custom pricing/access hooks are detected without calling personalized/template APIs: ' . $pricing_hook ); }
			finally { remove_filter( $pricing_hook, $price_policy ); }
		}
		$price_read_failure = static function ( $check, $id, $key ) use ( $price_course_id ) { if ( $price_course_id === (int) $id && \TUTOR\Course::COURSE_PRICE_META === $key ) { throw new RuntimeException( 'PRIVATE_PRICE_METADATA' ); } return $check; };
		add_filter( 'get_post_metadata', $price_read_failure, 10, 3 );
		try { gm_check( $price_fallback( $price_render( $price_course_id ) ), 'Monetary metadata exceptions are contained and redacted' ); }
		finally { remove_filter( 'get_post_metadata', $price_read_failure ); }
		$literal_price_options = array_merge( $price_native_options, array( 'decimal_separator' => '&"' ) );
		update_option( 'tutor_option', $literal_price_options, false );
		gm_check( false !== strpos( $price_render( $price_course_id ), '&amp;&quot;' ) && false === strpos( $price_render( $price_course_id ), '000&"25' ), 'Native currency separators are escaped as literal text' );
		update_option( 'tutor_option', $price_native_options, false );
		$price_render( $price_course_id ); // Prime native currency and permalink caches.
		$price_meta_snapshot = get_post_meta( $price_course_id );
		$price_sql_before = $wpdb->num_queries;
		$price_render( $price_course_id ); $price_render( $price_course_id );
		gm_check( $price_sql_before === $wpdb->num_queries && $price_meta_snapshot === get_post_meta( $price_course_id ), 'Repeated hydrated monetary cards add zero SQL or metadata writes' );
		wp_set_current_user( 0 ); $guest_price = $price_render( $price_course_id );
		wp_set_current_user( $admin );
		gm_check( $guest_price === $price_render( $price_course_id ), 'Supported public monetary HTML is identical for guests and administrators' );
	}
	require __DIR__ . '/tutor-woo-price-fixtures.php';
	require __DIR__ . '/tutor-edd-price-fixtures.php';
	$price_grid_config = $course_config;
	$price_grid_config['query']['post__in'] = (string) $price_course_id;
	$price_grid_id = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Public monetary card', 'config' => $price_grid_config, 'block_content' => $price_card_markup ) );
	wp_set_current_user( 0 );
	$price_response = gm_request( 'POST', '/gridmaster/v2/grids/' . $price_grid_id . '/render' );
	$price_response_html = $price_response->get_data()['html'] ?? '';
	gm_check( 200 === $price_response->get_status() && ( $price_paired ? false !== strpos( $price_response_html, '$1,000.25' ) : false === strpos( $price_response_html, 'gm-tutor-price' ) ), 'Saved-grid monetary REST output follows the public source and loaded edition' );
	$price_initial_html = \GridMaster\Engine\Grid_Renderer::render_grid( $price_grid_id );
	gm_check( $price_paired ? false !== strpos( $price_initial_html, '$1,000.25' ) : false === strpos( $price_initial_html, 'gm-tutor-price' ), 'Initial monetary grid rendering agrees with REST edition behavior' );
	gm_check( $price_card_markup === \GridMaster\Storage\Grid_Repository::get( $price_grid_id )->block_content && false === strpos( $price_response_html, '_tutor_course_price' ), 'Public rendering preserves premium price markup without publishing raw metadata identities' );
} finally {
	if ( null === $price_options_before ) { delete_option( 'tutor_option' ); } else { update_option( 'tutor_option', $price_options_before, false ); }
	wp_set_current_user( $price_user_before );
}
