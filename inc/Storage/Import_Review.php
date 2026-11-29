<?php
namespace GridMaster\Storage;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Advisory dependency review; no rendering, query execution or storage mutation. */
class Import_Review {
	public static function inspect( $raw ) {
		$encoded = wp_json_encode( $raw, 0, 32 );
		if ( ! is_array( $raw ) || false === $encoded || strlen( $encoded ) > 5 * 1024 * 1024 ) {
			return new \WP_Error( 'gridmaster_review_budget', __( 'Review accepts JSON up to 5 MiB and 32 levels deep.', 'ajax-filter-posts' ), array( 'status' => 400 ) );
		}
		if ( isset( $raw['grids'] ) && is_array( $raw['grids'] ) ) { $entries = $raw['grids'];
		} elseif ( isset( $raw['grid'] ) && is_array( $raw['grid'] ) ) { $entries = array( $raw['grid'] );
		} elseif ( isset( $raw['title'] ) || isset( $raw['config'] ) || isset( $raw['block_content'] ) ) { $entries = array( $raw );
		} else { $entries = array(); }
		if ( ! $entries || count( $entries ) > 100 ) {
			return new \WP_Error( 'gridmaster_review_entries', __( 'Choose an export containing between 1 and 100 grids.', 'ajax-filter-posts' ), array( 'status' => 400 ) );
		}
		$items = array();
		$handlers = \GridMaster\Facets\Filter_Registry::get_handlers();
		$capabilities = apply_filters( 'gridmaster_query_capabilities', array() );
		$capabilities = is_array( $capabilities ) ? $capabilities : array();
		$blocks_left = 1000;
		foreach ( array_values( $entries ) as $index => $entry ) {
			$issues = array();
			$fields = array();
			$issue = static function ( $code, $message ) use ( &$issues ) { $issues[ $code ] = array( 'code' => $code, 'message' => $message ); };
			if ( ! is_array( $entry ) ) {
				$issue( 'invalid_entry', __( 'This entry is not a grid definition.', 'ajax-filter-posts' ) );
			} else {
				if ( ( isset( $raw['format'] ) && 'gridmaster-grid-v2' !== $raw['format'] ) || ( isset( $raw['schema_version'] ) && 2 !== $raw['schema_version'] ) ) { $issue( 'format_unrecognized', __( 'The export wrapper uses an unrecognized format or version.', 'ajax-filter-posts' ) ); }
				$config = $entry['config'] ?? array();
				if ( is_string( $config ) ) { $config = json_decode( $config, true, 32 ); }
				if ( ! is_array( $config ) ) {
					$issue( 'invalid_config', __( 'The saved configuration cannot be read.', 'ajax-filter-posts' ) );
				} else {
					if ( is_array( $config['facets'] ?? null ) && count( $config['facets'] ) > 1000 ) { return new \WP_Error( 'gridmaster_review_facets', __( 'Review supports up to 1,000 filters per grid.', 'ajax-filter-posts' ), array( 'status' => 400 ) ); }
					// Match current import defaults without changing any supplied key.
					$config = self::defaults( Grid_Repository::default_config(), $config );
					if ( ! \GridMaster\Sources\Source_Registry::validate_config( $config ) ) { $issue( 'source_unavailable', __( 'The saved source, schema or capability is unavailable. Its definition will be retained.', 'ajax-filter-posts' ) ); }
					$query = $config['query'] ?? array();
					if ( ! is_array( $query ) ) { $issue( 'invalid_query', __( 'The saved query cannot be read.', 'ajax-filter-posts' ) );
					} elseif ( ( ! empty( $query['meta_query'] ) || ( is_string( $query['orderby'] ?? null ) && 0 === strpos( $query['orderby'], 'field:' ) ) ) && ! in_array( 'advanced-query', $capabilities, true ) ) {
						$issue( 'advanced_query_unavailable', __( 'This query needs an advanced query provider.', 'ajax-filter-posts' ) );
					}
					if ( is_array( $query ) ) {
						$types = $query['post_type'] ?? 'post';
						$types = is_string( $types ) ? array_map( 'trim', explode( ',', $types ) ) : $types;
						if ( ! is_array( $types ) || ! $types || count( $types ) > 20 || array_filter( $types, static function ( $type ) { return ! is_string( $type ) || ! post_type_exists( $type ) || ! is_post_type_viewable( get_post_type_object( $type ) ); } ) ) { $issue( 'post_type_unavailable', __( 'A selected public post type is unavailable.', 'ajax-filter-posts' ) ); }
						if ( 'variation' === ( $query['product_matching'] ?? '' ) && ! in_array( 'woo-variation-match', $capabilities, true ) ) { $issue( 'variation_matching_unavailable', __( 'The native variation matching provider is unavailable.', 'ajax-filter-posts' ) ); }
					}
					$fields = \GridMaster\Fields\Published_Fields::definitions( $config );
					if ( is_wp_error( $fields ) ) { $issue( 'fields_unavailable', __( 'Published field mappings use an unavailable schema or provider.', 'ajax-filter-posts' ) );
					} elseif ( array_filter( $fields, static function ( $field ) { return empty( $field['available'] ); } ) ) { $issue( 'field_provider_unavailable', __( 'A published field dependency or definition is unavailable.', 'ajax-filter-posts' ) ); }
					if ( is_array( $query ) && is_wp_error( \GridMaster\Fields\Published_Fields::map_query_config( $config ) ) ) { $issue( 'field_query_unavailable', __( 'A filter or sort references an unavailable published field or query provider.', 'ajax-filter-posts' ) ); }
					if ( ! is_array( $config['facets'] ?? null ) || count( $config['facets'] ) > 1000 ) { $issue( 'facets_unavailable', __( 'The saved filters cannot be read or exceed the review limit.', 'ajax-filter-posts' ) );
					} else {
						foreach ( $config['facets'] as $facet ) {
							$type = is_array( $facet ) ? ( $facet['type'] ?? 'taxonomy-tabs' ) : null;
							if ( ! is_string( $type ) || ! isset( $handlers[ $type ] ) ) { $issue( 'facets_unavailable', __( 'A saved filter provider is unavailable. Its settings will be retained.', 'ajax-filter-posts' ) ); break; }
						}
					}
				}
				if ( isset( $entry['block_content'] ) && ! is_string( $entry['block_content'] ) ) { $issue( 'invalid_card', __( 'The saved card document cannot be read.', 'ajax-filter-posts' ) );
				} else {
					$content = $entry['block_content'] ?? '';
					// Reject excessive cardinality before the native parser builds its block tree.
					if ( preg_match_all( '/<!--\s+wp:/', $content ) > $blocks_left ) { return new \WP_Error( 'gridmaster_review_blocks', __( 'Review supports up to 1,000 card blocks per export.', 'ajax-filter-posts' ), array( 'status' => 400 ) ); }
					$pending = parse_blocks( $content );
					while ( $pending ) {
						if ( --$blocks_left < 0 ) { return new \WP_Error( 'gridmaster_review_blocks', __( 'Review supports up to 1,000 card blocks per export.', 'ajax-filter-posts' ), array( 'status' => 400 ) ); }
						$block = array_pop( $pending );
						$field_ids = array();
						if ( in_array( $block['blockName'] ?? '', array( 'gridmaster/post-meta', 'gridmaster/badge' ), true ) || ( 'gridmaster/featured-image' === ( $block['blockName'] ?? '' ) && 'published_field' === ( $block['attrs']['sourceType'] ?? '' ) ) ) { $field_ids[] = $block['attrs']['fieldId'] ?? ''; }
						if ( in_array( $block['attrs']['gmVisibility']['rule'] ?? '', array( 'meta_empty', 'meta_not_empty', 'meta_equals' ), true ) ) { $field_ids[] = $block['attrs']['gmVisibility']['fieldId'] ?? ''; }
						foreach ( $field_ids as $field_id ) {
							if ( '' !== $field_id && ( ! is_string( $field_id ) || ! is_array( $fields ) || empty( $fields[ $field_id ]['available'] ) ) ) { $issue( 'card_field_unavailable', __( 'A card references an unavailable published field.', 'ajax-filter-posts' ) ); }
						}
						if ( ! empty( $block['blockName'] ) && ! \WP_Block_Type_Registry::get_instance()->is_registered( $block['blockName'] ) ) { $issue( 'blocks_unavailable', __( 'A saved card block is unavailable. Its document will be retained.', 'ajax-filter-posts' ) ); }
						foreach ( $block['innerBlocks'] ?? array() as $inner ) { $pending[] = $inner; }
					}
				}
			}
			$items[] = array( 'index' => $index, 'issues' => array_values( $issues ) );
		}
		return array( 'schema_version' => 1, 'total' => count( $items ), 'ready' => ! array_filter( $items, static function ( $item ) { return ! empty( $item['issues'] ); } ), 'items' => $items );
	}

	private static function defaults( $defaults, $config ) {
		foreach ( $defaults as $key => $value ) {
			if ( ! array_key_exists( $key, $config ) ) { $config[ $key ] = $value;
			} elseif ( is_array( $value ) && is_array( $config[ $key ] ) ) { $config[ $key ] = self::defaults( $value, $config[ $key ] ); }
		}
		return $config;
	}
}
