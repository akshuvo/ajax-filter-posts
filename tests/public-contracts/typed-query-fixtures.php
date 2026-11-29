<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

function gm_test_typed_queries() {
	$posts = array();
	$term = wp_insert_term( 'Typed query category', 'category' )['term_id'];
	foreach ( array( array( '0', false, '0' ), array( '1.234567', '0', 'one' ), array( '2', '1', 'one' ), array( 'not-number', 'false', 'unknown' ) ) as $values ) {
		$id = wp_insert_post( array( 'post_title' => 'Typed query fixture', 'post_type' => 'post', 'post_status' => 'publish' ) );
		foreach ( array( 'gm_score', 'gm_flag', 'gm_choice' ) as $index => $key ) { update_post_meta( $id, $key, $values[ $index ] ); }
		wp_set_post_terms( $id, array( $term ), 'category' );
		$posts[] = $id;
	}
	$config = \GridMaster\Storage\Grid_Repository::default_config();
	$config['query']['post__in'] = $posts;
	$base = array( 'provider' => 'native', 'public' => true );
	$config['dynamic_fields'] = array( 'schema_version' => 1, 'items' => array(
		array_merge( $base, array( 'id' => 'score', 'storage_key' => 'gm_score', 'type' => 'number' ) ),
		array_merge( $base, array( 'id' => 'flag', 'storage_key' => 'gm_flag', 'type' => 'boolean' ) ),
		array_merge( $base, array( 'id' => 'choice', 'storage_key' => 'gm_choice', 'type' => 'choice', 'choices' => array( '0' => 'Zero option', 'one' => 'One option' ) ) ),
	) );
	$config['facets'] = array(
		array( 'type' => 'meta-range', 'field_id' => 'score' ),
		array( 'type' => 'meta-filter', 'field_id' => 'score' ),
		array( 'type' => 'meta-filter', 'field_id' => 'flag' ),
		array( 'type' => 'meta-filter', 'field_id' => 'choice' ),
		array( 'type' => 'taxonomy-checkbox', 'taxonomy' => 'category' ),
	);
	$raw = wp_json_encode( $config );
	$mapped = \GridMaster\Fields\Published_Fields::map_query_config( $config );
	if ( ! class_exists( '\GridMasterPro\Query\Pro_Query' ) ) {
		gm_check( is_wp_error( $mapped ) && is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $config, array() ) ), 'Free-only typed query constraints fail closed without the required query provider' );
	} else {
		gm_check( ! is_wp_error( $mapped ) && $raw === wp_json_encode( $config ), 'Typed query mapping leaves the saved definition unchanged' );
		$execute = static function ( $runtime ) use ( $mapped ) {
			$query = $mapped['query']; $query['facets'] = $mapped['facets'];
			return wp_list_pluck( \GridMaster\Engine\Query_Builder::execute( $query, $runtime )->posts, 'ID' );
		};
		gm_check( array( $posts[2] ) === $execute( array( 'meta_ranges' => array( 'gm_score' => array( 'min' => '1.234568', 'max' => '2' ) ) ) ), 'Typed numeric range retains fractional precision beyond two decimal places' );
		gm_check( array( $posts[0] ) === $execute( array( 'meta' => array( 'gm_score' => '0' ) ) ), 'Typed numeric zero does not match invalid strings coerced by SQL' );
		gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $config, array( 'meta' => array( 'gm_score' => 'not-number' ) ) ) ), 'Typed numeric request values cannot be coerced to a valid zero filter' );
		$false_posts = $execute( array( 'meta' => array( 'gm_flag' => '0' ) ) ); sort( $false_posts );
		gm_check( array( $posts[0], $posts[1] ) === $false_posts, 'False filter matches both empty-string and zero storage, excluding malformed booleans' );
		$runtime = array( 'meta' => array( 'gm_choice' => '0' ) );
		gm_check( true === \GridMaster\Engine\Runtime_Policy::validate( $config, $runtime ) && array( $posts[0] ) === $execute( $runtime ), 'Typed scalar choice accepts stored zero and validates before querying' );
		gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $config, array( 'meta' => array( 'gm_choice' => 'unknown' ) ) ) ), 'Unpublished choice values cannot be guessed through public queries' );
		$counts = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $config, $runtime );
		gm_check( 1 === ( $counts['counts']['category'][ $term ] ?? -1 ), 'Typed sibling filters constrain taxonomy recounts through the same query mapping' );
		$sort = $config; $sort['query']['field_sort'] = 'score'; $sort['query']['order'] = 'ASC';
		$sort_map = \GridMaster\Fields\Published_Fields::map_query_config( $sort );
		$query = $sort_map['query']; $query['facets'] = $sort_map['facets'];
		gm_check( array( $posts[0], $posts[1], $posts[2] ) === wp_list_pluck( \GridMaster\Engine\Query_Builder::execute( $query )->posts, 'ID' ), 'Published numeric sorting uses numeric values and omits invalid/missing storage' );
		$missing = $config; $missing['facets'][0]['field_id'] = 'unpublished';
		gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $missing, array() ) ), 'Missing typed query references cannot broaden results' );
		$zero_key = $config; $zero_key['dynamic_fields']['items'][0]['storage_key'] = '0';
		gm_check( is_wp_error( \GridMaster\Fields\Published_Fields::map_query_config( $zero_key ) ), 'A storage key treated as empty by native query APIs cannot silently broaden a typed query' );
		$decimal_id = wp_insert_post( array( 'post_title' => 'Typed decimal syntax bounds', 'post_status' => 'publish' ) );
		update_post_meta( $decimal_id, 'gm_fraction', '-.5' );
		$decimal_config = array( 'query' => array( 'post_type' => 'post', 'post__in' => array( $decimal_id ) ), 'facets' => array( array( 'type' => 'meta-range', 'meta_key' => 'gm_fraction', '_gm_field_type' => 'number' ) ) );
		$bounds = \GridMasterPro\Facets\Meta_Range_Facet::detect_bounds( 'gm_fraction', 'post', $decimal_config );
		gm_check( -1.0 === $bounds['min'] && 0.0 === $bounds['max'], 'Typed auto bounds accept the same fractional syntax as typed render/query normalization' );
		wp_delete_post( $decimal_id, true );
		$grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Typed query grid', 'config' => $config ) );
		gm_check( 200 === gm_request( 'POST', '/gridmaster/v2/grids/' . $grid . '/render', $runtime )->get_status(), 'Public REST accepts typed configured state without rewriting stored field references' );
		$archive = $config; $archive['query']['context_mode'] = 'current_archive';
		$archive_grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Typed archive fixture', 'config' => $archive ) );
		$archive_runtime = $runtime;
		$archive_runtime['context'] = \GridMaster\Engine\Runtime_Policy::sign_context( array( 'taxonomy' => 'category', 'term_id' => $term ), $archive_grid, $archive );
		gm_check( 200 === gm_request( 'POST', '/gridmaster/v2/grids/' . $archive_grid . '/render', $archive_runtime )->get_status(), 'Typed read-adaptation preserves context signatures bound to the original saved config' );
	}
	$context = array( 'definitions' => array( 'flag' => array( 'type' => 'boolean' ) ), 'values' => array( 'flag' => array( 'state' => 'valid', 'value' => false, 'text' => 'No' ) ) );
	$block = array( 'attrs' => array( 'gmVisibility' => array( 'rule' => 'meta_equals', 'fieldId' => 'flag', 'metaValue' => '0' ) ) );
	gm_check( \GridMaster\Engine\Grid_Renderer::should_render_card_block( $block, $posts[0], 'post', 0, $context ), 'Typed conditions compare false as canonical zero without losing its value' );
	$block['attrs']['gmVisibility']['fieldId'] = 'unpublished';
	$block['attrs']['gmVisibility']['rule'] = 'meta_empty';
	gm_check( ! \GridMaster\Engine\Grid_Renderer::should_render_card_block( $block, $posts[0], 'post', 0, $context ), 'Unpublished conditional fields cannot become empty-value existence oracles' );
	foreach ( $posts as $id ) { wp_delete_post( $id, true ); }
	wp_delete_term( $term, 'category' );
}
