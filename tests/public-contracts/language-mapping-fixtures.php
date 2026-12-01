<?php
/** Real query/REST checks with the vendor doubles already loaded by language-fixtures.php. */
if ( ! defined( 'ABSPATH' ) || 'cli' !== PHP_SAPI ) { exit( 1 ); }

$mapping_query = array( 'post_type' => 'post', 'post__in' => (string) $language_posts['en'], 'orderby' => 'post__in' );
$mapped_posts = \GridMaster\Engine\Query_Builder::execute( $mapping_query, array( 'language' => $french ) );
gm_check( array( (int) $language_posts['fr'] ) === array_map( 'intval', wp_list_pluck( $mapped_posts->posts, 'ID' ) ), 'Saved source-language post inclusion maps to the target before execution' );
$mapped_posts = \GridMaster\Engine\Query_Builder::execute( array( 'post_type' => 'post', 'post__not_in' => (string) $language_posts['en'] ), array( 'language' => $french ) );
gm_check( 0 === $mapped_posts->post_count, 'Saved source-language post exclusion excludes its target translation' );
$mixed_identity = \GridMaster\Engine\Query_Builder::execute( array( 'post_type' => 'post', 'post__in' => (string) $language_posts['en'], 'post__not_in' => (string) $language_posts['fr'] ), array( 'language' => $french ) );
gm_check( 0 === $mixed_identity->post_count, 'Source and target IDs of the same post cannot bypass a saved exclusion after mapping' );
$mapping_query = array( 'post_type' => 'post', 'tax_query' => array( array( 'taxonomy' => 'category', 'terms' => array( $language_terms['en'] ), 'operator' => 'IN' ) ) );
$mapped_posts = \GridMaster\Engine\Query_Builder::execute( $mapping_query, array( 'language' => $french ) );
gm_check( array( (int) $language_posts['fr'] ) === array_map( 'intval', wp_list_pluck( $mapped_posts->posts, 'ID' ) ), 'Saved source-language taxonomy restriction maps to the target language' );
$mapping_query['tax_query'][0]['operator'] = 'NOT IN';
gm_check( 0 === \GridMaster\Engine\Query_Builder::execute( $mapping_query, array( 'language' => $french ) )->post_count, 'Saved source-language taxonomy exclusion excludes the target translation' );

$mapped_config = $language_config;
$mapped_config['facets'][0]['include_terms'] = array( $language_terms['en'] );
$mapped_config['query']['post__in'] = (string) $language_posts['en'];
$mapping_grid = \GridMaster\Storage\Grid_Repository::save( array( 'title' => 'Mapped definition', 'config' => $mapped_config ) );
$mapping_original = \GridMaster\Storage\Grid_Repository::get( $mapping_grid )->config;
$mapping_route = '/gridmaster/v2/grids/' . $mapping_grid . '/render';
$mapped_response = gm_request( 'POST', $mapping_route, array( 'language' => \GridMaster\Integrations\Language_Context::sign( $french ), 'facets' => array( 'category' => array( $language_terms['fr'] ) ) ) );
gm_check( 200 === $mapped_response->get_status() && false !== strpos( $mapped_response->get_data()['html'] ?? '', 'GM catalogue fr' ) && false !== strpos( $mapped_response->get_data()['html'] ?? '', 'GM language fr' ), 'REST validator, query and option allowlist agree on target term IDs' );
gm_check( $mapping_original === \GridMaster\Storage\Grid_Repository::get( $mapping_grid )->config, 'Mapping does not rewrite a saved source-language definition' );
if ( class_exists( '\GridMasterPro\Facets\Facet_Recounter' ) ) {
	$counts = \GridMasterPro\Facets\Facet_Recounter::compute_counts( $mapped_config, array( 'language' => $french ) );
	gm_check( 1 === ( $counts['counts']['category'][ $language_terms['fr'] ] ?? null ), 'Pro recount uses the mapped saved post inclusion with the same target term' );
}

$untranslated_post = wp_insert_post( array( 'post_type' => 'post', 'post_title' => 'No target translation', 'post_status' => 'publish' ) );
$untranslated_term = wp_insert_term( 'No target term', 'category' )['term_id'];
$missing_post_query = array( 'post_type' => 'post', 'post__in' => (string) $untranslated_post );
$missing_result = \GridMaster\Engine\Query_Builder::execute( $missing_post_query, array( 'language' => $french ) );
gm_check( 0 === $missing_result->post_count && array( 0 ) === $missing_result->get( 'post__in' ), 'Missing post inclusion keeps the zero sentinel after the legacy ID parser' );
$missing_term_query = array( 'post_type' => 'post', 'tax_query' => array( array( 'taxonomy' => 'category', 'terms' => array( $language_terms['en'], $untranslated_term ), 'operator' => 'AND' ) ) );
gm_check( 0 === \GridMaster\Engine\Query_Builder::execute( $missing_term_query, array( 'language' => $french ) )->post_count, 'Missing translated conjunct cannot widen an AND term restriction' );
$missing_facet = $mapped_config;
$missing_facet['facets'][0]['include_terms'] = array( $untranslated_term );
gm_check( is_wp_error( \GridMaster\Integrations\Language_Config::config( $missing_facet, $french ) ), 'Missing translated facet inclusion reports an error instead of showing all terms' );
$missing_args = \GridMaster\Integrations\Language_Context::term_args( array( 'taxonomy' => 'category', 'include' => array( $untranslated_term ) ), $french );
gm_check( is_wp_error( $missing_args ), 'Direct term option inclusion cannot silently discard an unmapped term' );
$excluded_args = \GridMaster\Integrations\Language_Context::term_args( array( 'taxonomy' => 'category', 'exclude' => array( $untranslated_term ) ), $french );
gm_check( array( $untranslated_term ) === $excluded_args['exclude'], 'Missing exclusion retains the original identity for vendor fallback content' );

$nested = array( 'relation' => 'AND', array( 'relation' => 'OR', array( 'taxonomy' => 'category', 'terms' => array( $language_terms['en'] ), 'field' => 'term_id' ), array( 'taxonomy' => 'category', 'terms' => array( 'original-slug' ), 'field' => 'slug' ) ) );
$nested_mapped = \GridMaster\Integrations\Language_Config::query_args( array( 'tax_query' => $nested ), $french );
gm_check( array( $language_terms['fr'] ) === $nested_mapped['tax_query'][0][0]['terms'] && array( 'original-slug' ) === $nested_mapped['tax_query'][0][1]['terms'], 'Nested ID clauses map while extension-owned slug clauses remain unchanged' );
$over = \GridMaster\Integrations\Language_Config::query_args( array( 'post__in' => range( 1, 1001 ) ), $french );
gm_check( is_wp_error( $over ), 'Identity mapping enforces its total work budget' );
$over_config = $language_config;
$over_config['query']['post__in'] = range( 1, 1001 );
gm_check( is_wp_error( \GridMaster\Engine\Runtime_Policy::validate( $over_config, array( 'language' => $french ) ) ) && null === \GridMaster\Engine\Query_Builder::matching_ids_sql( $over_config['query'], array( 'language' => $french ) ), 'Over-budget saved mapping reports unavailable validation/aggregate state rather than cached zero counts' );
$deep = array( 'taxonomy' => 'category', 'terms' => array( $language_terms['en'] ) );
for ( $index = 0; $index < 7; $index++ ) { $deep = array( $deep ); }
gm_check( is_wp_error( \GridMaster\Integrations\Language_Config::query_args( array( 'tax_query' => $deep ), $french ) ), 'Nested mapping enforces its recursion budget' );

$GLOBALS['gm_language_current'] = 'fr';
$legacy_mapped = do_shortcode( '[gridmaster terms="' . $language_terms['en'] . '" posts_per_page="3"]' );
gm_check( false !== strpos( $legacy_mapped, 'GM catalogue fr' ) && false !== strpos( $legacy_mapped, 'GM language fr' ), 'Legacy configured terms map in initial query and filter options together' );
$GLOBALS['gm_language_current'] = 'en';

$batch_originals = array(); $batch_translations = array();
for ( $index = 0; $index < 20; $index++ ) {
	$from = wp_insert_post( array( 'post_type' => 'post', 'post_title' => 'Batch source ' . $index, 'post_status' => 'publish' ) );
	$to = wp_insert_post( array( 'post_type' => 'post', 'post_title' => 'Batch target ' . $index, 'post_status' => 'publish' ) );
	$GLOBALS['gm_language_post_map'][ $from ] = array( 'en' => $from, 'fr' => $to );
	$GLOBALS['gm_language_post_map'][ $to ] = array( 'en' => $from, 'fr' => $to );
	$batch_originals[] = $from; $batch_translations[] = $to;
}
foreach ( array_merge( $batch_originals, $batch_translations ) as $id ) { wp_cache_delete( $id, 'posts' ); }
$before_mapping_queries = $wpdb->num_queries;
$batch_result = \GridMaster\Integrations\Language_Config::query_args( array( 'post__in' => $batch_originals ), $french );
$mapping_queries = $wpdb->num_queries - $before_mapping_queries;
gm_check( $batch_translations === $batch_result['post__in'] && $mapping_queries <= 2, 'Twenty uncached post identities map in order with bounded cache hydration' );
$before_mapping_calls = $GLOBALS['gm_language_mapping_calls'];
$batch_result_again = \GridMaster\Integrations\Language_Config::query_args( array( 'post__in' => $batch_originals ), $french );
gm_check( $batch_result === $batch_result_again && $before_mapping_calls === $GLOBALS['gm_language_mapping_calls'], 'Repeated identity mappings reuse the same generation-aware vendor lookups' );
printf( "Language mapping hydration: 20 identities, %d SQL queries.\n", $mapping_queries );
