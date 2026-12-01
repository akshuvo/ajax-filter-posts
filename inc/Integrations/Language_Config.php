<?php
namespace GridMaster\Integrations;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Read-only translation of explicit identities; no stored definition is rewritten. */
class Language_Config {
	private static $mapped = array();

	private static function error() {
		return new \WP_Error( 'gridmaster_language_mapping_unavailable', __( 'This grid’s saved selections cannot be mapped to its language. Check their translations and try again.', 'ajax-filter-posts' ), array( 'status' => 400 ) );
	}

	private static function ids( $raw, &$budget ) {
		if ( is_string( $raw ) && ( strlen( $raw ) > 20000 || substr_count( $raw, ',' ) >= $budget ) ) { return self::error(); }
		$ids = is_string( $raw ) ? explode( ',', $raw ) : $raw;
		if ( ! is_array( $ids ) || count( $ids ) > $budget ) { return self::error(); }
		$budget -= count( $ids );
		foreach ( $ids as $id ) {
			if ( ! is_scalar( $id ) || ! preg_match( '/^\d+$/D', trim( (string) $id ) ) ) { return self::error(); }
		}
		return array_values( array_unique( array_map( 'absint', $ids ) ) );
	}

	private static function map_id( $id, $type, $term, $context ) {
		if ( ! $id ) { return 0; }
		$key = wp_json_encode( array( $id, $type, $term, $context, wp_cache_get_last_changed( $term ? 'terms' : 'posts' ) ) );
		if ( array_key_exists( $key, self::$mapped ) ) { return self::$mapped[ $key ]; }
		try {
			if ( 'polylang' === $context['provider'] ) {
				$check = $term ? 'pll_is_translated_taxonomy' : 'pll_is_translated_post_type';
				$map = $term ? 'pll_get_term' : 'pll_get_post';
				if ( ! function_exists( $check ) || ! function_exists( $map ) ) { return self::error(); }
				$value = call_user_func( $check, $type ) ? call_user_func( $map, $id, $context['code'] ) : $id;
			} else {
				$hook = $term ? 'wpml_is_translated_taxonomy' : 'wpml_is_translated_post_type';
				if ( false === has_filter( $hook ) || false === has_filter( 'wpml_object_id' ) ) { return self::error(); }
				$value = apply_filters( $hook, false, $type ) ? apply_filters( 'wpml_object_id', $id, $type, false, $context['code'] ) : $id;
			}
		} catch ( \Throwable $error ) { return self::error(); }
		// Vendor APIs return null/false/zero for a missing translation.
		if ( null !== $value && false !== $value && ( ! is_scalar( $value ) || ! preg_match( '/^\d+$/D', (string) $value ) ) ) { return self::error(); }
		self::$mapped[ $key ] = (int) $value;
		return self::$mapped[ $key ];
	}

	private static function map_ids( $raw, $taxonomy, $exclude, $context, &$budget ) {
		$ids = self::ids( $raw, $budget );
		if ( is_wp_error( $ids ) ) { return $ids; }
		if ( ! $taxonomy && $ids ) { _prime_post_caches( array_filter( $ids ), false, false ); }
		$result = array();
		foreach ( $ids as $id ) {
			$type = $taxonomy ? $taxonomy : get_post_type( $id );
			$mapped = $type ? self::map_id( $id, $type, (bool) $taxonomy, $context ) : 0;
			if ( is_wp_error( $mapped ) ) { return $mapped; }
			// Preserve an exclusion of an original that a vendor fallback might display.
			$result[] = $mapped ? $mapped : ( $exclude ? $id : 0 );
		}
		return array_values( array_unique( $result ) );
	}

	private static function tax_query( $query, $context, &$budget, $depth = 0 ) {
		if ( ! is_array( $query ) || $depth > 5 || --$budget < 0 ) { return self::error(); }
		if ( isset( $query['taxonomy'] ) ) {
			if ( ! is_string( $query['taxonomy'] ) ) { return self::error(); }
			if ( isset( $query['terms'] ) && in_array( $query['field'] ?? 'term_id', array( 'term_id', 'id' ), true ) ) {
				$terms = self::map_ids( (array) $query['terms'], $query['taxonomy'], 'NOT IN' === ( $query['operator'] ?? 'IN' ), $context, $budget );
				if ( is_wp_error( $terms ) ) { return $terms; }
				$query['terms'] = $terms;
			}
			return $query;
		}
		foreach ( $query as $key => $clause ) {
			if ( 'relation' === $key ) { continue; }
			$query[ $key ] = self::tax_query( $clause, $context, $budget, $depth + 1 );
			if ( is_wp_error( $query[ $key ] ) ) { return $query[ $key ]; }
		}
		return $query;
	}

	/** Final WP_Query args: zero inclusions survive the builder's legacy ID parser. */
	public static function query_args( $args, $context, $saved_query = array() ) {
		$budget = 1000;
		// The base builder consumes exclusions when it intersects original IDs.
		// Retain them for a second intersection after translation collapses identities.
		if ( ! empty( $args['post__in'] ) && ! empty( $saved_query['post__not_in'] ) ) {
			$excluded = self::ids( $saved_query['post__not_in'], $budget );
			if ( is_wp_error( $excluded ) ) { return $excluded; }
			$args['post__not_in'] = array_values( array_unique( array_merge( (array) ( $args['post__not_in'] ?? array() ), $excluded ) ) );
		}
		foreach ( array( 'post__in', 'post__not_in' ) as $key ) {
			if ( ! empty( $args[ $key ] ) ) {
				$args[ $key ] = self::map_ids( $args[ $key ], '', 'post__not_in' === $key, $context, $budget );
				if ( is_wp_error( $args[ $key ] ) ) { return $args[ $key ]; }
			}
		}
		if ( ! empty( $args['post__in'] ) && ! empty( $args['post__not_in'] ) ) {
			$included = array_values( array_diff( $args['post__in'], $args['post__not_in'] ) );
			$args['post__in'] = $included ? $included : array( 0 );
		}
		if ( ! empty( $args['tax_query'] ) ) { $args['tax_query'] = self::tax_query( $args['tax_query'], $context, $budget ); }
		return is_wp_error( $args['tax_query'] ?? null ) ? $args['tax_query'] : $args;
	}

	public static function term_args( $args, $context ) {
		$budget = 1000;
		foreach ( array( 'include', 'exclude' ) as $key ) {
			if ( empty( $args[ $key ] ) ) { continue; }
			if ( ! is_string( $args['taxonomy'] ?? null ) ) { return self::error(); }
			$args[ $key ] = self::map_ids( $args[ $key ], $args['taxonomy'], 'exclude' === $key, $context, $budget );
			if ( is_wp_error( $args[ $key ] ) || ( 'include' === $key && ! array_filter( $args[ $key ] ) ) ) { return self::error(); }
		}
		return $args;
	}

	/** Facet allowlists use target IDs before public state is checked or controls render. */
	public static function config( $config, $requested = null ) {
		$context = Language_Context::resolve( $requested );
		if ( is_wp_error( $context ) || ! $context ) { return is_wp_error( $context ) ? $context : $config; }
		$check = self::query_args( $config['query'] ?? array(), $context );
		if ( is_wp_error( $check ) ) { return $check; }
		$budget = 1000;
		foreach ( $config['facets'] ?? array() as $index => $facet ) {
			if ( --$budget < 0 ) { return self::error(); }
			if ( ! is_array( $facet ) ) { continue; }
			$type = $facet['type'] ?? 'taxonomy-tabs';
			if ( ! is_string( $type ) || ( 0 !== strpos( $type, 'taxonomy-' ) && ! in_array( $type, array( 'multi-select', 'woo-attribute-swatches' ), true ) ) ) { continue; }
			$taxonomy = $facet['taxonomy'] ?? ( 'woo-attribute-swatches' === $type ? 'pa_color' : 'category' );
			if ( ! is_string( $taxonomy ) ) { return self::error(); }
			foreach ( array( 'include_terms', 'exclude_terms' ) as $key ) {
				if ( empty( $facet[ $key ] ) ) { continue; }
				$mapped = self::map_ids( $facet[ $key ], $taxonomy, 'exclude_terms' === $key, $context, $budget );
				if ( is_wp_error( $mapped ) || ( 'include_terms' === $key && ! array_filter( $mapped ) ) ) { return self::error(); }
				$config['facets'][ $index ][ $key ] = $mapped;
			}
		}
		return $config;
	}

	public static function legacy_attributes( $attributes, $context ) {
		foreach ( array( 'cat', 'terms' ) as $key ) {
			if ( empty( $attributes[ $key ] ) ) { continue; }
			$args = self::term_args( array( 'taxonomy' => $attributes['taxonomy'] ?? 'category', 'include' => $attributes[ $key ] ), $context );
			if ( is_wp_error( $args ) ) { return $args; }
			$attributes[ $key ] = implode( ',', $args['include'] );
		}
		return $attributes;
	}
}
