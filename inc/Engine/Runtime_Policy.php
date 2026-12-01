<?php
namespace GridMaster\Engine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Validation at public rendering boundaries; saved configuration is never rewritten. */
class Runtime_Policy {
	private static function invalid( $code = 'gridmaster_invalid_state', $status = 400 ) {
		$message = __( 'This grid cannot load the requested filters. Refresh the page or clear the filters.', 'ajax-filter-posts' );
		if ( 503 === $status ) {
			$message = __( 'This grid is temporarily unavailable.', 'ajax-filter-posts' );
		}
		if ( 'gridmaster_job_policy_unavailable' === $code ) {
			$message = __( 'This job grid needs an unrestricted public job catalogue.', 'ajax-filter-posts' );
		} elseif ( 'gridmaster_invalid_context' === $code ) {
			$message = __( 'The page context has expired or changed. Refresh the page and try again.', 'ajax-filter-posts' );
		}
		return new \WP_Error( $code, $message, array( 'status' => $status ) );
	}

	/** Reject nested/coercible transport values before the legacy sanitizer casts them. */
	public static function validate_request( $request ) {
		$lists = array( 'facets', 'meta', 'meta_ranges', 'bookmarks', 'context', 'language' );
		$scalars = array( 'page', 'search', 'orderby', 'min_price', 'max_price', 'min_rating', 'on_sale', 'in_stock', 'featured', 'date_from', 'date_to' );
		foreach ( array_merge( $lists, $scalars ) as $key ) {
			$value = $request->get_param( $key );
			if ( null === $value ) {
				continue;
			}
			if ( in_array( $key, $lists, true ) ? ! is_array( $value ) : ! is_scalar( $value ) ) {
				return self::invalid();
			}
			$budget = 500;
			if ( ! self::bounded_value( $value, 0, $budget ) ) {
				return self::invalid();
			}
			if ( is_array( $value ) ) {
				foreach ( $value as $child ) {
					if ( is_array( $child ) && ( in_array( $key, array( 'context', 'bookmarks', 'language' ), true ) || array_filter( $child, 'is_array' ) ) ) {
						return self::invalid();
					}
				}
			}
		}
		foreach ( array( 'page', 'min_price', 'max_price', 'min_rating' ) as $key ) {
			$value = $request->get_param( $key );
			if ( null !== $value && '' !== $value && ( ! is_numeric( $value ) || ! is_finite( (float) $value ) ) ) {
				return self::invalid();
			}
		}
		$page = $request->get_param( 'page' );
		if ( null !== $page && ( $page < 1 || $page > 10000 || (float) $page !== (float) (int) $page ) ) {
			return self::invalid();
		}
		foreach ( array( 'on_sale', 'in_stock', 'featured' ) as $key ) {
			$value = $request->get_param( $key );
			if ( null !== $value && ! in_array( $value, array( true, false, 1, 0, '1', '0', 'true', 'false', '' ), true ) ) {
				return self::invalid();
			}
		}
		foreach ( (array) $request->get_param( 'meta_ranges' ) as $bounds ) {
			if ( ! is_array( $bounds ) || array_diff( array_keys( $bounds ), array( 'min', 'max' ) ) ) {
				return self::invalid();
			}
			foreach ( $bounds as $value ) {
				if ( '' !== $value && ( ! is_numeric( $value ) || ! is_finite( (float) $value ) ) ) {
					return self::invalid();
				}
			}
		}
		return true;
	}

	private static function bounded_value( $value, $depth, &$budget ) {
		if ( --$budget < 0 || $depth > 3 ) {
			return false;
		}
		if ( is_array( $value ) ) {
			if ( count( $value ) > 100 ) {
				return false;
			}
			foreach ( $value as $key => $child ) {
				if ( strlen( (string) $key ) > 100 || ! self::bounded_value( $child, $depth + 1, $budget ) ) {
					return false;
				}
			}
			return true;
		}
		return is_scalar( $value ) && strlen( (string) $value ) <= 1024;
	}

	/** Native learning routes can be public while their contents require LMS access. */
	public static function is_public_type( $type ) {
		if ( ! is_string( $type ) || ! is_post_type_viewable( $type ) ) { return false; }
		if ( class_exists( '\GridMaster\Integrations\Addons' ) && ! \GridMaster\Integrations\Addons::type_enabled( $type ) ) { return false; }
		$object = get_post_type_object( $type );
		if ( in_array( $object->cap->read_post ?? '', array( 'read_tutor_lesson', 'read_tutor_quiz', 'read_tutor_assignment' ), true ) ) { return false; }
		if ( ! defined( 'TUTOR_VERSION' ) ) { return true; }
		$lesson_type = 'lesson';
		try { if ( function_exists( 'tutor' ) ) { $native = tutor(); if ( is_object( $native ) && is_string( $native->lesson_post_type ) ) { $lesson_type = $native->lesson_post_type; } } }
		catch ( \Throwable $error ) { return false; }
		if ( 'read_tutor_course' === ( $object->cap->read_post ?? '' ) || ( class_exists( '\GridMaster\Sources\Tutor_Catalogue' ) && $type === \GridMaster\Sources\Tutor_Catalogue::course_type() ) ) {
			return class_exists( '\GridMaster\Sources\Tutor_Catalogue' ) && \GridMaster\Sources\Tutor_Catalogue::is_public_catalogue();
		}
		return $type !== $lesson_type && ! in_array( $type, array( 'tutor_quiz', 'tutor_assignments', 'topics', 'tutor_enrolled', 'tutor_announcements', 'tutor_zoom_meeting', 'tutor-google-meet' ), true );
	}

	/** Accept explicit public type lists only; mixed protected sources never widen. */
	public static function has_public_types( $types ) {
		$types = is_string( $types ) ? explode( ',', $types ) : $types;
		if ( ! is_array( $types ) || ! $types ) { return false; }
		foreach ( $types as $type ) { if ( ! is_string( $type ) || ! self::is_public_type( trim( $type ) ) ) { return false; } }
		return true;
	}

	public static function is_public_post( $post_id ) {
		$post = get_post( $post_id );
		return $post && 'publish' === $post->post_status && '' === (string) $post->post_password && self::is_public_type( $post->post_type ) && ( 'job_listing' !== $post->post_type || ! class_exists( '\GridMaster\Sources\Job_Manager' ) || \GridMaster\Sources\Job_Manager::is_public_catalogue() );
	}

	/** Raw fields never gain public access from the viewer's editing capabilities. */
	public static function is_public_meta( $key ) {
		return is_string( $key ) && '' !== $key && 'edd_download_files' !== strtolower( $key ) && ! is_protected_meta( $key, 'post' );
	}

	/** Normalize jQuery form serialization without changing the signed attributes. */
	private static function canonical_attributes( $values ) {
		if ( is_object( $values ) ) {
			$values = (array) $values;
		}
		if ( ! is_array( $values ) ) {
			return is_bool( $values ) ? ( $values ? 'true' : 'false' ) : (string) $values;
		}
		foreach ( $values as $key => $value ) {
			$value = self::canonical_attributes( $value );
			if ( array() === $value ) {
				unset( $values[ $key ] ); // jQuery omits empty objects/arrays from form data.
			} else {
				$values[ $key ] = $value;
			}
		}
		ksort( $values );
		return $values;
	}

	public static function sign_legacy_attributes( $attributes ) {
		unset( $attributes['_gm_signature'] );
		$attributes['_gm_expires'] = time() + 2 * DAY_IN_SECONDS;
		$attributes['_gm_signature'] = hash_hmac( 'sha256', wp_json_encode( self::canonical_attributes( $attributes ) ), wp_salt( 'auth' ) );
		return $attributes;
	}

	public static function validate_legacy_request( $attributes, $tax_input, $term_id, $page ) {
		$budget = 1000;
		if ( ! is_array( $attributes ) || ! self::bounded_value( $attributes, 0, $budget ) || empty( $attributes['_gm_signature'] ) || empty( $attributes['_gm_expires'] ) || (int) $attributes['_gm_expires'] < time() ) {
			return self::invalid( 'gridmaster_invalid_context', 403 );
		}
		$signature = $attributes['_gm_signature'];
		unset( $attributes['_gm_signature'] );
		if ( ! hash_equals( hash_hmac( 'sha256', wp_json_encode( self::canonical_attributes( $attributes ) ), wp_salt( 'auth' ) ), (string) $signature ) ) {
			return self::invalid( 'gridmaster_invalid_context', 403 );
		}
		if ( class_exists( '\GridMaster\Integrations\Language_Context' ) ) {
			$language = empty( $attributes['_gm_language'] ) ? \GridMaster\Integrations\Language_Context::resolve() : \GridMaster\Integrations\Language_Context::verify( $attributes['_gm_language'] );
			if ( is_wp_error( $language ) ) { return $language; }
			if ( $language && empty( $attributes['_gm_language'] ) ) { return self::invalid( 'gridmaster_invalid_context', 403 ); }
		}
		if ( ! is_scalar( $page ) || ! is_numeric( $page ) || $page < 1 || $page > 10000 || ! is_scalar( $term_id ) || ! is_array( $tax_input ) || array_diff( array_keys( $tax_input ), array( 'tax_input' ) ) ) {
			return self::invalid();
		}
		if ( ! self::has_public_types( $attributes['post_type'] ?? 'post' ) ) { return self::invalid( 'gridmaster_source_unavailable', 503 ); }
		if ( class_exists( '\GridMaster\Sources\Job_Manager' ) && \GridMaster\Sources\Job_Manager::includes_jobs( $attributes['post_type'] ?? 'post' ) && ! \GridMaster\Sources\Job_Manager::is_public_catalogue() ) { return self::invalid( 'gridmaster_job_policy_unavailable', 503 ); }
		$taxonomy = ! empty( $attributes['taxonomy'] ) ? $attributes['taxonomy'] : 'category';
		$selected = isset( $tax_input['tax_input'] ) ? $tax_input['tax_input'] : array();
		if ( ! is_array( $selected ) || count( $selected ) > 1 ) {
			return self::invalid();
		}
		if ( '' !== (string) $term_id && '-1' !== (string) $term_id && '0' !== (string) $term_id ) {
			$selected['category'][] = $term_id;
		}
		$allowed = ! empty( $attributes['terms'] ) ? $attributes['terms'] : ( $attributes['cat'] ?? '' );
		$allowed = '' !== $allowed ? array_map( 'absint', explode( ',', $allowed ) ) : array();
		foreach ( $selected as $tax => $terms ) {
			if ( $tax !== $taxonomy || ! is_array( $terms ) || count( $terms ) > 100 ) {
				return self::invalid();
			}
			foreach ( $terms as $term ) {
				if ( ! is_scalar( $term ) || ! is_numeric( $term ) || ( '-1' !== (string) $term && ( ! term_exists( (int) $term, $tax ) || ( $allowed && ! in_array( (int) $term, $allowed, true ) ) || ( class_exists( '\GridMaster\Integrations\Language_Context' ) && ! \GridMaster\Integrations\Language_Context::accepts_term( $term, $tax, $attributes['_gm_language'] ?? null ) ) ) ) ) {
					return self::invalid();
				}
			}
		}
		return true;
	}

	public static function needs_context( $config ) {
		$query = isset( $config['query'] ) ? $config['query'] : array();
		return ! empty( $query['exclude_current'] ) || ( ! empty( $query['context_mode'] ) && 'default' !== $query['context_mode'] );
	}

	public static function sign_context( $context, $grid_id, $config ) {
		unset( $context['_signature'], $context['_expires'] );
		$context['_expires'] = time() + 2 * DAY_IN_SECONDS;
		$context['_signature'] = self::context_signature( $context, $grid_id, $config );
		return $context;
	}

	private static function context_signature( $context, $grid_id, $config ) {
		unset( $context['_signature'] );
		$context['_expires'] = (int) $context['_expires'];
		ksort( $context );
		return hash_hmac( 'sha256', wp_json_encode( array( (int) $grid_id, $config, $context ) ), wp_salt( 'auth' ) );
	}

	public static function verify_context( $context, $grid_id, $config ) {
		if ( ! is_array( $context ) || empty( $context['_signature'] ) || empty( $context['_expires'] ) || (int) $context['_expires'] < time() ) {
			return self::invalid( 'gridmaster_invalid_context', 403 );
		}
		return hash_equals( self::context_signature( $context, $grid_id, $config ), (string) $context['_signature'] ) ? true : self::invalid( 'gridmaster_invalid_context', 403 );
	}

	/** Both initial HTML and REST use the saved controls as the visitor's allowlist. */
	public static function validate( $config, $runtime ) {
		$budget = 1000;
		if ( ! is_array( $runtime ) || ! self::bounded_value( $runtime, 0, $budget ) ) {
			return self::invalid();
		}
		foreach ( array( 'search', 'orderby', 'paged', 'min_price', 'max_price', 'min_rating', 'on_sale', 'in_stock', 'featured', 'date_from', 'date_to' ) as $key ) {
			if ( isset( $runtime[ $key ] ) && ! is_scalar( $runtime[ $key ] ) ) {
				return self::invalid();
			}
		}
		if ( isset( $config['query'] ) && ! is_array( $config['query'] ) ) {
			return self::invalid( 'gridmaster_source_unavailable', 503 );
		}
		if ( class_exists( '\GridMaster\Integrations\Language_Config' ) ) {
			$config = \GridMaster\Integrations\Language_Config::config( $config, $runtime['language'] ?? null );
			if ( is_wp_error( $config ) ) { return $config; }
		}
		if ( class_exists( '\GridMaster\Fields\Published_Fields' ) ) {
			$config = \GridMaster\Fields\Published_Fields::map_query_config( $config );
			if ( is_wp_error( $config ) ) { return self::invalid( 'gridmaster_query_provider_unavailable', 503 ); }
		}
		$query = isset( $config['query'] ) ? $config['query'] : array();
		if ( class_exists( '\GridMaster\Integrations\Addons' ) && ! \GridMaster\Integrations\Addons::query_enabled( $query, $runtime ) ) { return self::invalid( 'gridmaster_source_unavailable', 503 ); }
		foreach ( array( 'tax_query', 'meta_query' ) as $key ) {
			if ( isset( $query[ $key ] ) && ! is_array( $query[ $key ] ) ) {
				return self::invalid( 'gridmaster_source_unavailable', 503 );
			}
		}
		if ( isset( $query['product_visibility'] ) && ! in_array( $query['product_visibility'], array( 'catalog', 'search' ), true ) ) {
			return self::invalid( 'gridmaster_source_unavailable', 503 );
		}
		if ( array_key_exists( 'source', $config ) && ! \GridMaster\Sources\Source_Registry::validate_config( $config ) ) {
			return self::invalid( 'gridmaster_source_unavailable', 503 );
		}
		if ( 'wp-job-manager/open-jobs' === ( $config['source']['id'] ?? '' ) && class_exists( '\GridMaster\Sources\Job_Manager' ) && is_wp_error( \GridMaster\Sources\Job_Manager::expiry_policy() ) ) { return self::invalid( 'gridmaster_job_expiry_unavailable', 503 ); }
		if ( class_exists( '\GridMaster\Sources\Job_Manager' ) && ! \GridMaster\Sources\Job_Manager::validate_query( $config ) ) { return self::invalid( 'gridmaster_query_provider_unavailable', 503 ); }
		if ( class_exists( '\GridMaster\Sources\Tutor_Catalogue' ) && ! \GridMaster\Sources\Tutor_Catalogue::validate_query( $config ) ) { return self::invalid( 'gridmaster_query_provider_unavailable', 503 ); }
		$types = isset( $query['post_type'] ) ? $query['post_type'] : 'post';
		if ( class_exists( '\GridMaster\Sources\Job_Manager' ) && \GridMaster\Sources\Job_Manager::includes_jobs( $types ) && ! \GridMaster\Sources\Job_Manager::is_public_catalogue() ) {
			return self::invalid( 'gridmaster_job_policy_unavailable', 503 );
		}
		if ( ! empty( $query['context_mode'] ) && ! in_array( $query['context_mode'], array( 'default', 'current_archive', 'related_posts' ), true ) ) {
			return self::invalid( 'gridmaster_source_unavailable', 503 );
		}
		$context = $runtime['context'] ?? array();
		if ( isset( $query['context_mode'] ) && 'current_archive' === $query['context_mode'] ) {
			$has_archive = ( ! empty( $context['term_id'] ) && ! empty( $context['taxonomy'] ) ) || ! empty( $context['author_id'] )
				|| ( isset( $context['search_query'] ) && '' !== (string) $context['search_query'] )
				|| ( ! empty( $context['post_type'] ) && empty( $context['post_id'] ) );
			if ( ! $has_archive ) {
				return new \WP_Error( 'gridmaster_context_unavailable', __( 'This grid needs an archive context. Preview it on an archive page.', 'ajax-filter-posts' ), array( 'status' => 400 ) );
			}
		}
		if ( isset( $query['context_mode'] ) && 'related_posts' === $query['context_mode'] && ( empty( $context['post_id'] ) || ! self::is_public_post( $context['post_id'] ) ) ) {
			return new \WP_Error( 'gridmaster_context_unavailable', __( 'This grid needs a public reference post to find related content.', 'ajax-filter-posts' ), array( 'status' => 400 ) );
		}
		if ( isset( $query['context_mode'] ) && 'current_archive' === $query['context_mode'] && isset( $runtime['context']['search_query'] ) && '' !== (string) $runtime['context']['search_query'] ) {
			foreach ( array( $runtime['search'] ?? '', $query['search'] ?? '' ) as $search ) {
				if ( '' !== (string) $search && $search !== $runtime['context']['search_query'] ) {
					return self::invalid();
				}
			}
		}
		if ( ! self::has_public_types( $types ) ) {
			return self::invalid( 'gridmaster_source_unavailable', 503 );
		}
		$types = is_array( $types ) ? $types : explode( ',', $types );
		$capabilities = (array) apply_filters( 'gridmaster_query_capabilities', array() );
		if ( isset( $query['product_source'] ) && ! in_array( $query['product_source'], array( 'all', 'on_sale', 'featured', 'best_selling', 'top_rated', 'in_stock', 'wishlist', '' ), true ) ) {
			return self::invalid( 'gridmaster_source_unavailable', 503 );
		}
		if ( ( ! empty( $query['meta_query'] ) || ! empty( $query['search_by_sku'] ) || ! empty( $query['hide_out_of_stock'] ) || ( ! empty( $query['product_source'] ) && 'all' !== $query['product_source'] ) ) && ! in_array( 'advanced-query', $capabilities, true ) ) {
			return self::invalid( 'gridmaster_query_provider_unavailable', 503 );
		}
		if ( isset( $query['product_matching'] ) && ( ! in_array( $query['product_matching'], array( 'parent', 'variation' ), true ) || ( 'variation' === $query['product_matching'] && ( array( 'product' ) !== array_values( array_map( 'trim', $types ) ) || ! in_array( 'woo-variation-match', $capabilities, true ) ) ) ) ) {
			return self::invalid( 'gridmaster_query_provider_unavailable', 503 );
		}
		$facets = isset( $config['facets'] ) && is_array( $config['facets'] ) ? $config['facets'] : array();
		$rules = array( 'facets' => array(), 'meta' => array(), 'meta_ranges' => array() );
		$handlers = \GridMaster\Facets\Filter_Registry::get_handlers();
		foreach ( $facets as $facet ) {
			if ( ! is_array( $facet ) ) {
				continue;
			}
			$type = isset( $facet['type'] ) ? sanitize_key( $facet['type'] ) : 'taxonomy-tabs';
			if ( ! isset( $handlers[ $type ] ) || ! class_exists( $handlers[ $type ] ) ) {
				continue; // Optional presentation may disappear; no runtime filtering is granted.
			}
			if ( 0 === strpos( $type, 'taxonomy-' ) || in_array( $type, array( 'multi-select', 'woo-attribute-swatches' ), true ) ) {
				$tax = ! empty( $facet['taxonomy'] ) ? sanitize_key( $facet['taxonomy'] ) : ( 'woo-attribute-swatches' === $type ? 'pa_color' : 'category' );
				$rules['facets'][ $tax ][] = $facet;
			} elseif ( in_array( $type, array( 'meta-filter', 'meta-range' ), true ) && ! empty( $facet['meta_key'] ) && self::is_public_meta( $facet['meta_key'] ) ) {
				$rules[ 'meta-range' === $type ? 'meta_ranges' : 'meta' ][ sanitize_key( $facet['meta_key'] ) ] = $facet;
			} elseif ( 'search' === $type ) {
				$rules['search'] = true;
			} elseif ( 'woo-sort-dropdown' === $type ) {
				$rules['orderby'] = array( 'popularity', 'rating', 'date', 'price', 'price-desc', 'title' );
			} elseif ( 'woo-price-range' === $type ) {
				$rules['min_price'] = $rules['max_price'] = true;
			} elseif ( 'woo-rating-filter' === $type ) {
				$rules['min_rating'] = true;
			} elseif ( 'woo-status-toggles' === $type ) {
				foreach ( array( 'on_sale', 'in_stock', 'featured' ) as $key ) {
					$rules[ $key ] = true;
				}
			} elseif ( 'date-range' === $type ) {
				$rules['date_from'] = $rules['date_to'] = true;
			}
		}
		/** Extensions explicitly publish runtime rules, rather than accepting raw query arguments. */
		$rules = apply_filters( 'gridmaster_public_runtime_rules', $rules, $config );
		foreach ( array( 'facets', 'meta', 'meta_ranges' ) as $group ) {
			foreach ( isset( $runtime[ $group ] ) ? (array) $runtime[ $group ] : array() as $key => $values ) {
				if ( ! isset( $rules[ $group ][ $key ] ) ) {
					return self::invalid();
				}
				$facet = $rules[ $group ][ $key ];
				if ( 'meta' === $group && 'number' === ( $facet['_gm_field_type'] ?? '' ) ) {
					foreach ( (array) $values as $value ) {
						if ( ! is_scalar( $value ) || ! preg_match( '/^[+-]?(?:\d+(?:\.\d*)?|\.\d+)$/D', (string) $value ) || ! is_finite( (float) $value ) ) { return self::invalid(); }
					}
				}
				if ( 'facets' === $group ) {
					$taxonomy = get_taxonomy( $key );
					if ( ! $taxonomy || ! $taxonomy->public ) {
						return self::invalid();
					}
					foreach ( (array) $values as $value ) {
						$enabled = false;
						foreach ( $facet as $definition ) {
							if ( ( empty( $definition['include_terms'] ) || in_array( (int) $value, array_map( 'absint', $definition['include_terms'] ), true ) ) && ( empty( $definition['exclude_terms'] ) || ! in_array( (int) $value, array_map( 'absint', $definition['exclude_terms'] ), true ) ) ) {
								$enabled = true;
								break;
							}
						}
						if ( ! is_numeric( $value ) || ! term_exists( (int) $value, $key ) || ! $enabled || ( class_exists( '\GridMaster\Integrations\Language_Context' ) && ! \GridMaster\Integrations\Language_Context::accepts_term( $value, $key, $runtime['language'] ?? null ) ) ) {
							return self::invalid();
						}
					}
				} elseif ( 'meta_ranges' === $group ) {
					foreach ( (array) $values as $bound => $value ) {
						if ( ! in_array( $bound, array( 'min', 'max' ), true ) || ! is_numeric( $value ) || ! is_finite( (float) $value ) ) {
							return self::invalid();
						}
					}
					if ( isset( $values['min'], $values['max'] ) && $values['min'] > $values['max'] ) {
						return self::invalid();
					}
				} elseif ( isset( $facet['option_source'] ) && 'manual' === $facet['option_source'] && ( ! isset( $facet['control_type'] ) || 'text' !== $facet['control_type'] ) ) {
					$allowed = array();
					foreach ( preg_split( '/\r\n|\r|\n/', is_string( $facet['manual_options'] ?? '' ) ? ( $facet['manual_options'] ?? '' ) : '' ) as $line ) {
						$allowed[] = sanitize_text_field( trim( explode( '|', $line, 2 )[0] ) );
					}
					if ( array_diff( (array) $values, $allowed ) ) {
						return self::invalid();
					}
				}
			}
		}
		foreach ( array( 'search', 'orderby', 'min_price', 'max_price', 'min_rating', 'on_sale', 'in_stock', 'featured', 'date_from', 'date_to' ) as $key ) {
			if ( isset( $runtime[ $key ] ) && '' !== $runtime[ $key ] && false !== $runtime[ $key ] && ( 0 !== $runtime[ $key ] || in_array( $key, array( 'min_price', 'max_price' ), true ) ) ) {
				if ( empty( $rules[ $key ] ) || ( 'orderby' === $key && ! in_array( $runtime[ $key ], $rules[ $key ], true ) ) ) {
					return self::invalid();
				}
				if ( in_array( $key, array( 'date_from', 'date_to' ), true ) ) {
					if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/D', (string) $runtime[ $key ] ) ) {
						return self::invalid();
					}
					$date = \DateTime::createFromFormat( '!Y-m-d', $runtime[ $key ] );
					if ( ! $date || $date->format( 'Y-m-d' ) !== $runtime[ $key ] ) {
						return self::invalid();
					}
				}
			}
		}
		if ( ! empty( $query['search'] ) && isset( $runtime['search'] ) && '' !== $runtime['search'] && $query['search'] !== $runtime['search'] ) {
			return self::invalid();
		}
		// The frontend sends its bounded guest bookmark list for every grid. Only the
		// saved wishlist source consumes it; it never grants a different source/query.
		if ( isset( $runtime['paged'] ) && ( $runtime['paged'] < 1 || $runtime['paged'] > 10000 ) ) {
			return self::invalid();
		}
		if ( ( isset( $runtime['min_rating'] ) && ( $runtime['min_rating'] < 0 || $runtime['min_rating'] > 5 ) ) || ( isset( $runtime['min_price'], $runtime['max_price'] ) && '' !== $runtime['min_price'] && '' !== $runtime['max_price'] && $runtime['min_price'] > $runtime['max_price'] ) ) {
			return self::invalid();
		}
		foreach ( array( 'min_price', 'max_price' ) as $key ) {
			if ( isset( $runtime[ $key ] ) && '' !== $runtime[ $key ] && ( ! is_numeric( $runtime[ $key ] ) || ! is_finite( (float) $runtime[ $key ] ) || $runtime[ $key ] < 0 ) ) {
				return self::invalid();
			}
		}
		if ( ! empty( $runtime['date_from'] ) && ! empty( $runtime['date_to'] ) && $runtime['date_from'] > $runtime['date_to'] ) {
			return self::invalid();
		}
		$extension = apply_filters( 'gridmaster_validate_public_runtime', true, $config, $runtime );
		return true === $extension || is_wp_error( $extension ) ? $extension : self::invalid( 'gridmaster_query_provider_unavailable', 503 );
	}
}
