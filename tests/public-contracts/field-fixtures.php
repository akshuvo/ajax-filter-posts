<?php
/** GM-M04-T01: pin legacy field behavior before adding opt-in typed mappings. */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function gm_characterize_legacy_fields( $post_id ) {
	$renderer = new \GridMaster\Blocks();
	$block = new WP_Block( array( 'blockName' => 'gridmaster/post-meta', 'attrs' => array(), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ), array( 'postId' => $post_id, 'postType' => 'post' ) );
	$cases = array(
		array( 'value' => '0', 'expected' => '>0</span>', 'name' => 'literal zero remains visible' ),
		array( 'value' => '<script>alert(1)</script>', 'expected' => '&lt;script&gt;alert(1)&lt;/script&gt;', 'name' => 'scalar markup is escaped' ),
		array( 'value' => array( 'first', '0', 'last' ), 'expected' => '>first, 0, last</span>', 'name' => 'legacy flat arrays retain comma formatting' ),
	);
	foreach ( $cases as $case ) {
		update_post_meta( $post_id, 'gm_field_fixture', $case['value'] );
		$html = $renderer->render_post_meta( array( 'metaKey' => 'gm_field_fixture' ), '', $block );
		gm_check( false !== strpos( $html, $case['expected'] ), 'Legacy field: ' . $case['name'] );
	}
	foreach ( array( '', false ) as $value ) {
		update_post_meta( $post_id, 'gm_field_fixture', $value );
		gm_check( '' === $renderer->render_post_meta( array( 'metaKey' => 'gm_field_fixture' ), '', $block ), 'Legacy empty/false remains omitted; typed boolean behavior must be opt-in' );
	}
	delete_post_meta( $post_id, 'gm_field_fixture' );
	gm_check( '' === $renderer->render_post_meta( array( 'metaKey' => 'gm_field_fixture' ), '', $block ), 'Legacy missing field has no fabricated fallback' );
	foreach ( array( 'https://example.invalid/fixture.jpg', array( 'url' => 'https://example.invalid/fixture.jpg' ) ) as $value ) {
		update_post_meta( $post_id, 'gm_image_fixture', $value );
		gm_check( false !== strpos( $renderer->render_featured_image( array( 'sourceType' => 'custom_meta', 'metaKey' => 'gm_image_fixture', 'isLink' => false ), '', $block ), 'https://example.invalid/fixture.jpg' ), 'Legacy custom image accepts URL and URL-array without an ACF dependency' );
	}
	delete_post_meta( $post_id, 'gm_image_fixture' );
}

/** Test the native backend separately from still-unimplemented card/facet consumers. */
function gm_test_published_native_fields( $post_id, $private_id, $password_id ) {
	$base = array( 'provider' => 'native', 'public' => true, 'storage_key' => 'gm_typed_fixture', 'id' => 'example', 'type' => 'text' );
	$config_for = static function ( $field ) { return array( 'dynamic_fields' => array( 'schema_version' => 1, 'items' => array( $field ) ) ); };
	$posts = array( get_post( $post_id ) );
	$read = static function ( $field ) use ( $config_for, $posts, $post_id ) {
		$result = \GridMaster\Fields\Published_Fields::resolve_many( $posts, $config_for( $field ) );
		return is_wp_error( $result ) ? $result : $result[ $post_id ]['example'];
	};
	gm_check( array() === \GridMaster\Fields\Published_Fields::definitions( array() ), 'Typed mappings are opt-in; legacy config stays absent' );
	foreach ( array(
		array( 'id' => '../invalid' ), array( 'public' => false ), array( 'storage_key' => '_private' ),
		array( 'type' => 'repeater' ), array( 'provider' => 'acf' ), array( 'decimals' => 99, 'type' => 'number' ),
	) as $override ) {
		gm_check( is_wp_error( \GridMaster\Fields\Published_Fields::definitions( $config_for( array_merge( $base, $override ) ) ) ), 'Invalid/unpublished/protected/unsupported typed definition is unavailable' );
	}
	$duplicate = $config_for( $base );
	$duplicate['dynamic_fields']['items'][] = $base;
	gm_check( is_wp_error( \GridMaster\Fields\Published_Fields::definitions( $duplicate ) ), 'Local field IDs cannot collide within one grid' );
	$oversized = $config_for( $base );
	$oversized['dynamic_fields']['items'] = array_fill( 0, 51, $base );
	gm_check( is_wp_error( \GridMaster\Fields\Published_Fields::definitions( $oversized ) ), 'Published definition count is bounded' );
	update_post_meta( $post_id, 'gm_typed_fixture', '0' );
	$value = $read( array_merge( $base, array( 'type' => 'number' ) ) );
	gm_check( 'valid' === $value['state'] && 0.0 === $value['value'] && '0' === $value['text'], 'Typed numeric zero is present and visible' );
	update_post_meta( $post_id, 'gm_typed_fixture', false );
	$value = $read( array_merge( $base, array( 'type' => 'boolean', 'fallback' => 'Missing' ) ) );
	gm_check( 'valid' === $value['state'] && false === $value['value'] && 'No' === $value['text'], 'Existing empty-stored boolean is false rather than missing' );
	delete_post_meta( $post_id, 'gm_typed_fixture' );
	$value = $read( array_merge( $base, array( 'type' => 'boolean', 'fallback' => 'Missing' ) ) );
	gm_check( 'missing' === $value['state'] && null === $value['value'] && 'Missing' === $value['text'], 'Missing metadata alone uses its explicit fallback' );
	update_post_meta( $post_id, 'gm_typed_fixture', '0' );
	$value = $read( array_merge( $base, array( 'type' => 'choice', 'choices' => array( '0' => 'Zero label', 'one' => 'One label' ) ) ) );
	gm_check( '0' === $value['value'] && 'Zero label' === $value['text'], 'Choice labels stay separate from stored zero values' );
	update_post_meta( $post_id, 'gm_typed_fixture', array( 'nested' => array( 'private-shape' ) ) );
	gm_check( 'invalid' === $read( $base )['state'], 'Complex storage is not coerced into a scalar or serialized to a card' );
	update_post_meta( $post_id, 'gm_typed_fixture', '20260230' );
	$date_field = array_merge( $base, array( 'type' => 'date', 'storage_format' => 'Ymd' ) );
	gm_check( 'invalid' === $read( $date_field )['state'], 'Invalid calendar dates cannot normalize into another day' );
	update_post_meta( $post_id, 'gm_typed_fixture', '20260228' );
	update_option( 'timezone_string', 'Pacific/Kiritimati', false );
	$value = $read( $date_field );
	gm_check( '2026-02-28' === $value['value'] && '2026-02-28' === $value['text'], 'Date-only normalization preserves the day in a far-positive site timezone' );
	update_option( 'timezone_string', '', false );
	update_post_meta( $post_id, 'gm_typed_fixture', array( 'url' => 'javascript:alert(1)', 'alt' => 'Bad image' ) );
	$image_field = array_merge( $base, array( 'type' => 'image' ) );
	gm_check( 'invalid' === $read( $image_field )['state'], 'Image protocols are validated before a future consumer sees them' );
	update_post_meta( $post_id, 'gm_typed_fixture', array( 'url' => 'https://example.invalid/image.jpg', 'alt' => '<b>Alt</b>', 'secret_extra' => 'omit' ) );
	$value = $read( $image_field );
	gm_check( array( 'id' => 0, 'url' => 'https://example.invalid/image.jpg', 'alt' => 'Alt' ) === $value['value'], 'Image projection strips unrelated array fields and normalizes alt text' );
	$private_results = \GridMaster\Fields\Published_Fields::resolve_many( array( get_post( $private_id ), get_post( $password_id ) ), $config_for( $base ) );
	gm_check( array() === $private_results, 'Private and password post fields cannot enter a typed batch, including for managers' );
	$other_field = array_merge( $base, array( 'storage_key' => 'gm_other_grid_field' ) );
	update_post_meta( $post_id, 'gm_other_grid_field', 'Other grid' );
	$value = $read( $other_field );
	gm_check( 'Other grid' === $value['value'] && 'invalid' === $read( $base )['state'], 'Identical local IDs do not share mutable definitions between grids' );
	gm_check( is_wp_error( \GridMaster\Fields\Published_Fields::resolve_many( array( $post_id ), $config_for( $base ) ) ), 'Typed loader requires server-queried post objects rather than browser IDs' );
	gm_check( is_wp_error( \GridMaster\Fields\Published_Fields::resolve_many( array_fill( 0, 101, $posts[0] ), $config_for( $base ) ) ), 'Typed post batches are bounded' );
	$batch = array();
	foreach ( range( 1, 3 ) as $index ) {
		$id = wp_insert_post( array( 'post_title' => 'Temporary native field batch', 'post_type' => 'post', 'post_status' => 'publish' ) );
		update_post_meta( $id, 'gm_typed_fixture', 'Batch ' . $index );
		$batch[] = get_post( $id );
		wp_cache_delete( $id, 'post_meta' );
	}
	$batch_config = $config_for( $base );
	$batch_config['dynamic_fields']['items'][] = array_merge( $base, array( 'id' => 'second' ) );
	global $wpdb;
	$queries_before = $wpdb->num_queries;
	$batch_result = \GridMaster\Fields\Published_Fields::resolve_many( $batch, $batch_config );
	gm_check( 1 === $wpdb->num_queries - $queries_before && 3 === count( $batch_result ) && 'Batch 3' === $batch_result[ $batch[2]->ID ]['second']['value'], 'Native fields prime three posts and two mappings with one metadata query' );
	foreach ( $batch as $temporary_post ) {
		wp_delete_post( $temporary_post->ID, true );
	}
	delete_post_meta( $post_id, 'gm_typed_fixture' );
	delete_post_meta( $post_id, 'gm_other_grid_field' );
}

function gm_test_published_field_cards( $post_id, $private_id ) {
	$config = \GridMaster\Storage\Grid_Repository::default_config();
	$config['query']['post__in'] = array( $post_id );
	$config['facets'] = array();
	$base = array( 'provider' => 'native', 'public' => true, 'type' => 'text', 'label' => 'Published label' );
	$config['dynamic_fields'] = array( 'schema_version' => 1, 'items' => array(
		array_merge( $base, array( 'id' => 'zero', 'storage_key' => 'gm_card_zero', 'type' => 'number' ) ),
		array_merge( $base, array( 'id' => 'bool', 'storage_key' => 'gm_card_bool', 'type' => 'boolean' ) ),
		array_merge( $base, array( 'id' => 'text', 'storage_key' => 'gm_card_text' ) ),
		array_merge( $base, array( 'id' => 'image', 'storage_key' => 'gm_card_image', 'type' => 'image' ) ),
	) );
	update_post_meta( $post_id, 'gm_card_zero', '0' );
	update_post_meta( $post_id, 'gm_card_bool', false );
	update_post_meta( $post_id, 'gm_card_text', '<script>SECRET_MARKUP</script>' );
	update_post_meta( $post_id, 'gm_card_image', array( 'url' => 'https://example.invalid/published.jpg', 'alt' => 'Published alt' ) );
	$make = static function ( $name, $attrs ) { return array( 'blockName' => $name, 'attrs' => $attrs, 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ); };
	$children = array(
		$make( 'gridmaster/post-meta', array( 'fieldId' => 'zero', 'prefix' => 'Number: ' ) ),
		$make( 'gridmaster/post-meta', array( 'fieldId' => 'text' ) ),
		$make( 'gridmaster/badge', array( 'badgeType' => 'published_field', 'fieldId' => 'bool' ) ),
		$make( 'gridmaster/featured-image', array( 'sourceType' => 'published_field', 'fieldId' => 'image', 'isLink' => false ) ),
	);
	$card = array( 'blockName' => 'gridmaster/card', 'attrs' => array(), 'innerBlocks' => $children, 'innerHTML' => '', 'innerContent' => array_fill( 0, count( $children ), null ) );
	$template = serialize_blocks( array( $card ) );
	$html = \GridMaster\Engine\Grid_Renderer::render_preview( $config, $template );
	gm_check( false !== strpos( $html, 'Number: 0' ) && false !== strpos( $html, '>No<' ), 'Nested native card context preserves zero and false badge' );
	gm_check( false !== strpos( $html, '&lt;script&gt;SECRET_MARKUP&lt;/script&gt;' ) && false === strpos( $html, '<script>SECRET_MARKUP' ), 'Published card text is escaped at its output context' );
	gm_check( false !== strpos( $html, 'published.jpg' ) && false !== strpos( $html, 'alt="Published alt"' ), 'Published URL-array image uses its normalized URL and alt' );
	gm_check( false === strpos( $html, 'gm_card_text' ) && false === strpos( $html, 'fieldDefinitions' ), 'Server-only mappings and storage keys do not enter grid markup' );
	$grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Typed card fixture', 'config' => $config, 'block_content' => $template ) );
	gm_check( false !== strpos( \GridMaster\Engine\Grid_Renderer::render_grid( $grid ), 'Number: 0' ), 'Saved initial render uses the same typed context as unsaved preview' );
	$rest = gm_request( 'POST', '/gridmaster/v2/grids/' . $grid . '/render' );
	gm_check( 200 === $rest->get_status() && false !== strpos( $rest->get_data()['html'], 'Number: 0' ), 'Public REST render retains saved published fields' );
	$missing_config = $config;
	$missing_config['dynamic_fields']['items'] = array();
	gm_check( false === strpos( \GridMaster\Engine\Grid_Renderer::render_preview( $missing_config, $template ), 'Number: 0' ), 'Unpublished references cannot fall back to raw metadata' );
	$config['dynamic_fields']['items'][0]['type'] = 'text';
	update_post_meta( $post_id, 'gm_card_zero', 'Unsaved type and value' );
	gm_check( false !== strpos( \GridMaster\Engine\Grid_Renderer::render_preview( $config, $template, $grid ), 'Unsaved type and value' ), 'Preview uses unsaved definitions instead of loading the saved grid mapping' );
	foreach ( array( 0, $private_id ) as $parent ) {
		$attachment = wp_insert_attachment( array( 'post_title' => 'Published image fixture', 'post_status' => 'inherit', 'post_mime_type' => 'image/jpeg', 'guid' => 'https://example.invalid/attachment.jpg', 'post_parent' => $parent ) );
		update_post_meta( $post_id, 'gm_card_image', $attachment );
		$values = \GridMaster\Fields\Published_Fields::resolve_many( array( get_post( $post_id ) ), $config );
		gm_check( ( 0 === $parent ? 'valid' : 'invalid' ) === $values[ $post_id ]['image']['state'], 'Attachment batch allows unparented public images and rejects private-parent images' );
		wp_delete_attachment( $attachment, true );
	}
	foreach ( array( 'gm_card_zero', 'gm_card_bool', 'gm_card_text', 'gm_card_image' ) as $key ) { delete_post_meta( $post_id, $key ); }
}
