<?php
namespace GridMaster\Sources;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Public-only WP Job Manager catalogue policy; no application/customer APIs. */
class Job_Manager {
	public static function register() {
		add_filter( 'posts_where', array( __CLASS__, 'open_jobs_where' ), 20, 2 );
	}

	public static function dependency() {
		if ( ! defined( 'JOB_MANAGER_VERSION' ) || ! post_type_exists( 'job_listing' ) || ! function_exists( 'get_job_listings' ) || ! function_exists( 'job_manager_user_can_browse_job_listings' ) || ! function_exists( 'job_manager_user_can_view_job_listing' ) ) {
			return new \WP_Error( 'missing_dependency' );
		}
		return version_compare( JOB_MANAGER_VERSION, '2.4.12', '>=' ) && version_compare( JOB_MANAGER_VERSION, '3.0', '<' ) ? true : new \WP_Error( 'unsupported_version' );
	}

	/** Never infer anonymous access from the current manager's capabilities. */
	public static function is_public_catalogue() {
		if ( ! defined( 'JOB_MANAGER_VERSION' ) ) { return true; }
		try {
			if ( true !== self::dependency() ) { return false; }
			foreach ( array( 'job_manager_browse_job_listings_capability', 'job_manager_view_job_listing_capability' ) as $option ) {
				if ( get_option( $option ) ) { return false; }
			}
			// These callbacks can impose per-row or implicit user/session restrictions.
			foreach ( array( 'job_manager_user_can_browse_job_listings', 'job_manager_user_can_view_job', 'job_manager_get_listings', 'get_job_listings_query_args', 'get_job_listings_init' ) as $hook ) {
				if ( has_filter( $hook ) ) { return false; }
			}
			return true === job_manager_user_can_browse_job_listings();
		} catch ( \Throwable $error ) {
			return false;
		}
	}

	public static function includes_jobs( $types ) {
		$types = is_array( $types ) ? $types : ( is_string( $types ) ? explode( ',', $types ) : array() );
		return in_array( 'job_listing', array_map( 'trim', array_filter( $types, 'is_string' ) ), true );
	}

	/** Saved native restrictions require the exact source and a loaded query provider. */
	public static function valid_location( $location ) {
		if ( ! is_string( $location ) || strlen( $location ) > 800 ) { return false; }
		$length = preg_match_all( '/./us', $location );
		return false !== $length && $length <= 200 && sanitize_text_field( $location ) === trim( $location );
	}

	public static function validate_query( $config, $source = null ) {
		$query = $config['query'] ?? array();
		if ( ! is_array( $query ) || ! is_array( $config['facets'] ?? array() ) ) { return false; }
		$remote = array_key_exists( 'job_remote', $query ) ? $query['job_remote'] : 'all';
		$location = array_key_exists( 'job_location', $query ) ? $query['job_location'] : '';
		$native_facets = array();
		foreach ( $config['facets'] ?? array() as $facet ) {
			if ( is_array( $facet ) && in_array( $facet['type'] ?? '', array( 'job-remote', 'job-location' ), true ) ) { $native_facets[] = $facet['type']; }
		}
		if ( ! is_string( $remote ) || ! in_array( $remote, array( '', 'all', 'remote', 'onsite' ), true ) || ! self::valid_location( $location ) ) { return false; }
		if ( ( 'onsite' === $remote || in_array( 'job-remote', $native_facets, true ) ) && has_filter( 'job_manager_get_job_listings_remote_position_check_not_exists' ) ) { return false; }
		if ( ! $native_facets && in_array( $remote, array( '', 'all' ), true ) && '' === trim( $location ) ) { return true; }
		if ( 'wp-job-manager/open-jobs' !== ( $config['source']['id'] ?? '' ) || 1 !== ( $config['source']['schema_version'] ?? null ) ) { return false; }
		$source = null === $source ? Source_Registry::get( 'wp-job-manager/open-jobs' ) : $source;
		return ! is_wp_error( $source ) && ! empty( $source['available'] ) && in_array( 'job-query', $source['capabilities'], true ) && ! array_diff( $native_facets, $source['capabilities'] );
	}

	/** Final query boundary; reused by legacy generic jobs without changing availability. */
	public static function apply_policy( $args, $query_config = array() ) {
		unset( $args['_gm_open_jobs'], $args['_gm_job_policy_failed'] );
		$explicit = 'wp-job-manager/open-jobs' === ( $query_config['_gm_source']['id'] ?? '' );
		if ( ! self::validate_query( array( 'query' => $query_config, 'source' => $query_config['_gm_source'] ?? array(), 'facets' => $query_config['facets'] ?? array() ) ) ) { return self::deny_query( $args ); }
		if ( $explicit && ( 1 !== ( $query_config['_gm_source']['schema_version'] ?? null ) || true !== self::dependency() || array( 'job_listing' ) !== array_values( array_map( 'trim', (array) ( $args['post_type'] ?? array() ) ) ) ) ) {
			return self::deny_query( $args );
		}
		if ( ! self::includes_jobs( $args['post_type'] ?? array() ) ) { return $args; }
		if ( ! self::is_public_catalogue() ) { return self::deny_query( $args ); }
		if ( $explicit ) {
			$policy = self::expiry_policy();
			if ( is_wp_error( $policy ) ) { return self::deny_query( $args ); }
			$args['_gm_open_jobs'] = $policy;
		}
		return $args;
	}

	/** Internal native date boundary; failures stay unavailable rather than a zero count. */
	public static function expiry_policy() {
		try {
			$end_of_day = (bool) apply_filters( 'job_manager_jobs_expire_end_of_day', true );
			$now = current_datetime();
			return array( 'date' => $now->format( 'Y-m-d' ), 'include_today' => $end_of_day || '00:00:00' === $now->format( 'H:i:s' ) );
		} catch ( \Throwable $error ) {
			return new \WP_Error( 'gridmaster_job_expiry_unavailable' );
		}
	}

	private static function deny_query( $args ) {
		$args['post__in'] = array( 0 );
		$args['_gm_job_policy_failed'] = true;
		return $args;
	}

	/** Two correlated predicates, no per-job queries or full-catalogue ID arrays. */
	public static function open_jobs_where( $where, $query ) {
		$policy = $query->get( '_gm_open_jobs' );
		if ( ! is_array( $policy ) || ! isset( $policy['date'] ) || ! is_string( $policy['date'] ) || ! preg_match( '/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $policy['date'] ) ) { return $where; }
		global $wpdb;
		$comparison = ! empty( $policy['include_today'] ) ? '<' : '<=';
		// The comparison is server-selected; all values are prepared, identifiers are core-owned.
		$where .= $wpdb->prepare(
			" AND NOT EXISTS (SELECT 1 FROM {$wpdb->postmeta} gm_job_filled WHERE gm_job_filled.post_id = {$wpdb->posts}.ID AND gm_job_filled.meta_key = %s AND gm_job_filled.meta_value = %s)
			AND NOT EXISTS (SELECT 1 FROM {$wpdb->postmeta} gm_job_expiry WHERE gm_job_expiry.post_id = {$wpdb->posts}.ID AND gm_job_expiry.meta_key = %s AND gm_job_expiry.meta_value <> '' AND (gm_job_expiry.meta_value NOT REGEXP %s OR CAST(gm_job_expiry.meta_value AS DATE) IS NULL OR CAST(SUBSTRING(gm_job_expiry.meta_value, 9, 2) AS UNSIGNED) > DAY(LAST_DAY(CONCAT(SUBSTRING(gm_job_expiry.meta_value, 1, 7), '-01'))) OR CAST(gm_job_expiry.meta_value AS DATE) {$comparison} %s))",
			'_filled', '1', '_job_expires', '^[0-9]{4}-[0-9]{2}-[0-9]{2}$', $policy['date']
		);
		return $where;
	}
}
