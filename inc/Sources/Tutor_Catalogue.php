<?php
namespace GridMaster\Sources;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Public course overviews only; native learning/enrollment/payment routes stay native. */
class Tutor_Catalogue {
	public static function course_type() {
		if ( ! defined( 'TUTOR_VERSION' ) || ! function_exists( 'tutor' ) ) { return ''; }
		try {
			$native = tutor();
			$type = is_object( $native ) ? $native->course_post_type : null;
			return is_string( $type ) && '' !== $type && strlen( $type ) <= 20 && sanitize_key( $type ) === $type ? $type : '';
		} catch ( \Throwable $error ) { return ''; }
	}

	public static function dependency() {
		$type = self::course_type();
		if ( '' === $type || ! post_type_exists( $type ) || ! is_post_type_viewable( $type ) || ! class_exists( '\TUTOR\Course_Filter' ) ) { return new \WP_Error( 'missing_dependency' ); }
		return version_compare( TUTOR_VERSION, '4.1.3', '>=' ) && version_compare( TUTOR_VERSION, '4.2', '<' ) ? true : new \WP_Error( 'unsupported_version' );
	}

	/** Unknown native catalogue constraints must not disappear on public query/card routes. */
	public static function is_public_catalogue() {
		if ( ! defined( 'TUTOR_VERSION' ) ) { return true; }
		try {
			if ( true !== self::dependency() ) { return false; }
			foreach ( array( 'tutor_course_archive_post_types', 'tutor_get_course_list_filter_args', 'tutor_course_filter_args', 'tutor_limit_course_archive_list_filter' ) as $hook ) {
				if ( has_filter( $hook ) ) { return false; }
			}
			return true;
		} catch ( \Throwable $error ) { return false; }
	}

	public static function availability() {
		$dependency = self::dependency();
		return true === $dependency && ! self::is_public_catalogue() ? new \WP_Error( 'provider_unavailable' ) : $dependency;
	}

	/** Canonical identity only; never coerce arrays, booleans, signs or overflow. */
	public static function valid_instructor( $value ) {
		return '' === $value || ( ( is_int( $value ) || is_string( $value ) ) && preg_match( '/^[1-9][0-9]{0,18}$/D', (string) $value ) && (string) (int) $value === (string) $value );
	}

	/** Fixed native rules need the explicit source and its loaded query provider. */
	public static function validate_query( $config, $source = null ) {
		$query = $config['query'] ?? array();
		if ( ! is_array( $query ) || ! is_array( $config['facets'] ?? array() ) ) { return false; }
		$has_control = false; $has_instructors = false;
		foreach ( $config['facets'] ?? array() as $facet ) {
			if ( is_array( $facet ) && 'tutor-difficulty' === ( $facet['type'] ?? '' ) ) { $has_control = true; }
			if ( is_array( $facet ) && 'tutor-instructor' === ( $facet['type'] ?? '' ) ) { $has_instructors = true; }
		}
		$level = array_key_exists( 'tutor_difficulty', $query ) ? $query['tutor_difficulty'] : 'all_levels';
		if ( ! is_string( $level ) || ! in_array( $level, array( '', 'all_levels', 'beginner', 'intermediate', 'expert' ), true ) ) { return false; }
		$instructor = array_key_exists( 'tutor_instructor', $query ) ? $query['tutor_instructor'] : '';
		if ( ! self::valid_instructor( $instructor ) ) { return false; }
		$needs_instructors = $has_instructors || '' !== $instructor;
		if ( ! $has_control && ! $needs_instructors && ( '' === $level || 'all_levels' === $level ) ) { return true; }
		if ( 'tutor-lms/courses' !== ( $config['source']['id'] ?? '' ) || 1 !== ( $config['source']['schema_version'] ?? null ) ) { return false; }
		$source = null === $source ? Source_Registry::get( 'tutor-lms/courses' ) : $source;
		return ! is_wp_error( $source ) && ! empty( $source['available'] ) && in_array( 'tutor-query', $source['capabilities'], true ) && ( ! $has_control || in_array( 'tutor-difficulty', $source['capabilities'], true ) )
			&& ( ! $needs_instructors || in_array( 'tutor-instructor-query', $source['capabilities'], true ) )
			&& ( ! $has_instructors || in_array( 'tutor-instructor', $source['capabilities'], true ) );
	}

	/** Recheck after extension query hooks, including direct trusted query consumers. */
	public static function apply_policy( $args, $query_config ) {
		if ( ! self::validate_query( array( 'query' => $query_config, 'source' => $query_config['_gm_source'] ?? array(), 'facets' => $query_config['facets'] ?? array() ) ) ) {
			$args['post__in'] = array( 0 ); $args['_gm_source_failed'] = true; return $args;
		}
		if ( 'tutor-lms/courses' !== ( $query_config['_gm_source']['id'] ?? '' ) ) { return $args; }
		$types = is_string( $args['post_type'] ?? null ) ? explode( ',', $args['post_type'] ) : ( $args['post_type'] ?? array() );
		if ( 1 !== ( $query_config['_gm_source']['schema_version'] ?? null ) || ! self::is_public_catalogue() || array( self::course_type() ) !== array_values( $types ) ) {
			$args['post__in'] = array( 0 );
			$args['_gm_source_failed'] = true;
		}
		return $args;
	}
}
