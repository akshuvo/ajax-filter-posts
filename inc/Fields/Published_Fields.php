<?php
namespace GridMaster\Fields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Internal GM-M04 foundation. Consumers must escape normalized values by context. */
class Published_Fields {
	private static $acf_definitions = array();
	private static function error( $code = 'gridmaster_invalid_fields' ) {
		return new \WP_Error( $code, __( 'The published field mapping is unavailable.', 'ajax-filter-posts' ) );
	}

	/** Validate an opt-in mapping without rewriting any saved or unfamiliar data. */
	public static function definitions( $config ) {
		if ( ! is_array( $config ) ) {
			return self::error();
		}
		if ( ! array_key_exists( 'dynamic_fields', $config ) ) {
			return array();
		}
		$container = $config['dynamic_fields'];
		if ( ! is_array( $container ) || 1 !== ( $container['schema_version'] ?? null ) || ! isset( $container['items'] ) || ! is_array( $container['items'] ) || count( $container['items'] ) > 50 ) {
			return self::error();
		}
		$fields = array();
		foreach ( $container['items'] as $field ) {
			if ( ! is_array( $field ) || true !== ( $field['public'] ?? null ) ) {
				return self::error();
			}
			$id = $field['id'] ?? null;
			$key = $field['storage_key'] ?? null;
			$type = $field['type'] ?? null;
			if ( ! is_string( $id ) || ! preg_match( '/^[a-z0-9][a-z0-9_-]{0,63}$/D', $id ) || isset( $fields[ $id ] )
				|| ! is_string( $key ) || strlen( $key ) > 100 || sanitize_key( $key ) !== $key || ! \GridMaster\Engine\Runtime_Policy::is_public_meta( $key )
				|| ! in_array( $type, array( 'text', 'number', 'boolean', 'choice', 'date', 'image' ), true ) ) {
				return self::error();
			}
			$provider = $field['provider'] ?? null;
			if ( ! in_array( $provider, array( 'native', 'acf' ), true ) ) {
				return self::error( 'gridmaster_field_provider_unavailable' );
			}
			$acf_definition = null;
			$available = true;
			if ( 'acf' === $provider ) {
				$acf_key = $field['acf_field_key'] ?? null;
				if ( ! is_string( $acf_key ) || strlen( $acf_key ) > 100 || ! preg_match( '/^field_[a-zA-Z0-9_]+$/D', $acf_key ) ) { return self::error(); }
				if ( function_exists( 'get_field_object' ) && function_exists( 'get_field' ) ) {
					if ( ! array_key_exists( $acf_key, self::$acf_definitions ) ) {
						try { self::$acf_definitions[ $acf_key ] = get_field_object( $acf_key, false, false, false ); } catch ( \Throwable $error ) { self::$acf_definitions[ $acf_key ] = null; }
					}
					$acf_definition = self::$acf_definitions[ $acf_key ];
				}
				$types = array( 'text' => array( 'text', 'textarea', 'email', 'url' ), 'number' => array( 'number', 'range' ), 'boolean' => array( 'true_false' ), 'choice' => array( 'select', 'radio', 'button_group' ), 'date' => array( 'date_picker' ), 'image' => array( 'image' ) );
				$available = is_array( $acf_definition ) && ( $acf_definition['name'] ?? '' ) === $key && in_array( $acf_definition['type'] ?? '', $types[ $type ], true ) && empty( $acf_definition['multiple'] );
				if ( $available && 'choice' === $type ) { $field['choices'] = $acf_definition['choices'] ?? array(); }
				if ( 'date' === $type ) { $field['storage_format'] = 'Ymd'; }
			}
			$label = $field['label'] ?? $id;
			$fallback = $field['fallback'] ?? '';
			if ( ! is_string( $label ) || strlen( $label ) > 200 || ! is_string( $fallback ) || strlen( $fallback ) > 500 ) {
				return self::error();
			}
			$label = sanitize_text_field( $label );
			if ( '' === $label ) {
				return self::error();
			}
			$definition = array(
				'id' => $id, 'provider' => $provider, 'storage_key' => $key, 'type' => $type,
				'label' => $label, 'fallback' => sanitize_text_field( $fallback ),
				'available' => $available,
				'message' => $available ? '' : __( 'The selected ACF field is unavailable, mismatched or uses unsupported storage.', 'ajax-filter-posts' ),
			);
			if ( 'acf' === $provider ) { $definition['acf_field_key'] = $acf_key; }
			if ( 'number' === $type ) {
				$decimals = $field['decimals'] ?? 0;
				if ( ! is_int( $decimals ) || $decimals < 0 || $decimals > 8 ) {
					return self::error();
				}
				$definition['decimals'] = $decimals;
			} elseif ( 'choice' === $type ) {
				$choices = $field['choices'] ?? null;
				if ( ! $available ) { $choices = array(); }
				if ( ! is_array( $choices ) || ( $available && ! $choices ) || count( $choices ) > 100 ) {
					return self::error();
				}
				$definition['choices'] = array();
				foreach ( $choices as $value => $choice_label ) {
					if ( strlen( (string) $value ) > 200 || preg_match( '/[\r\n|]/', (string) $value ) || ! is_string( $choice_label ) || strlen( $choice_label ) > 200 ) {
						return self::error();
					}
					$definition['choices'][ $value ] = sanitize_text_field( $choice_label );
				}
			} elseif ( 'date' === $type ) {
				$storage = $field['storage_format'] ?? 'Y-m-d';
				$display = $field['display_format'] ?? 'Y-m-d';
				if ( ! in_array( $storage, array( 'Y-m-d', 'Ymd' ), true ) || ! in_array( $display, array( 'Y-m-d', 'j F Y', 'F j, Y', 'd/m/Y', 'm/d/Y' ), true ) ) {
					return self::error();
				}
				$definition['storage_format'] = $storage;
				$definition['display_format'] = $display;
			}
			$fields[ $id ] = $definition;
		}
		return $fields;
	}

	/** Read-adapt typed query references; saved definitions/context signatures stay raw. */
	public static function map_query_config( $config ) {
		$facets = is_array( $config['facets'] ?? null ) ? $config['facets'] : array();
		$has_references = isset( $config['query']['field_sort'] ) && '' !== $config['query']['field_sort'];
		foreach ( $facets as $facet ) { $has_references = $has_references || ( is_array( $facet ) && isset( $facet['field_id'] ) && '' !== $facet['field_id'] ); }
		if ( ! $has_references ) { return $config; }
		$fields = self::definitions( $config );
		if ( is_wp_error( $fields ) ) { return $fields; }
		if ( ! in_array( 'advanced-query', (array) apply_filters( 'gridmaster_query_capabilities', array() ), true ) ) { return self::error( 'gridmaster_query_provider_unavailable' ); }
		foreach ( $facets as $index => $facet ) {
			if ( ! is_array( $facet ) || ! isset( $facet['field_id'] ) || '' === $facet['field_id'] ) { continue; }
			$field = is_string( $facet['field_id'] ) ? ( $fields[ $facet['field_id'] ] ?? null ) : null;
			$allowed = 'meta-range' === ( $facet['type'] ?? '' ) ? array( 'number' ) : array( 'text', 'number', 'boolean', 'choice' );
			if ( ! $field || ! $field['available'] || '0' === $field['storage_key'] || ! in_array( $facet['type'] ?? '', array( 'meta-filter', 'meta-range' ), true ) || ! in_array( $field['type'], $allowed, true ) ) { return self::error( 'gridmaster_query_provider_unavailable' ); }
			$facet['meta_key'] = $field['storage_key'];
			$facet['_gm_field_type'] = $field['type'];
			if ( in_array( $field['type'], array( 'boolean', 'choice' ), true ) ) {
				$choices = 'boolean' === $field['type'] ? array( '0' => __( 'No', 'ajax-filter-posts' ), '1' => __( 'Yes', 'ajax-filter-posts' ) ) : $field['choices'];
				if ( array_key_exists( '', $choices ) ) { return self::error( 'gridmaster_query_provider_unavailable' ); } // Empty is reserved for the All control.
				$facet['control_type'] = in_array( $facet['control_type'] ?? '', array( 'select', 'radio', 'checkbox' ), true ) ? $facet['control_type'] : 'select';
				$facet['option_source'] = 'manual';
				$facet['manual_options'] = implode( "\n", array_map( static function ( $value, $label ) { return $value . '|' . $label; }, array_keys( $choices ), array_values( $choices ) ) );
				$facet['compare'] = 'checkbox' === $facet['control_type'] ? 'IN' : '=';
			} elseif ( 'number' === $field['type'] ) { $facet['compare'] = '='; }
			$config['facets'][ $index ] = $facet;
		}
		$id = $config['query']['field_sort'] ?? '';
		if ( '' !== $id ) {
			$field = is_string( $id ) ? ( $fields[ $id ] ?? null ) : null;
			if ( ! $field || ! $field['available'] || '0' === $field['storage_key'] || 'image' === $field['type'] ) { return self::error( 'gridmaster_query_provider_unavailable' ); }
			$config['query']['_gm_field_sort'] = array( 'key' => $field['storage_key'], 'type' => $field['type'] );
			$config['query']['orderby'] = 'date'; // Dormant default sorting must not add a different meta join.
		}
		return $config;
	}

	/**
	 * Resolve already queried posts, never user/option/term objects or browser IDs.
	 * The caller must have enforced provider-specific item access before this batch.
	 * No result here grants access beyond the current public-post guard.
	 */
	public static function resolve_many( $posts, $config ) {
		$fields = self::definitions( $config );
		if ( is_wp_error( $fields ) ) {
			return $fields;
		}
		if ( ! is_array( $posts ) || count( $posts ) > 100 ) {
			return self::error();
		}
		$allowed = array();
		foreach ( $posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				return self::error();
			}
			if ( \GridMaster\Engine\Runtime_Policy::is_public_post( $post->ID ) ) {
				$allowed[ $post->ID ] = $post;
			}
		}
		if ( ! $fields || ! $allowed ) {
			return array();
		}
		update_meta_cache( 'post', array_keys( $allowed ) );
		$results = array();
		foreach ( $allowed as $post_id => $post ) {
			foreach ( $fields as $id => $field ) {
				if ( ! $field['available'] ) {
					$results[ $post_id ][ $id ] = array( 'state' => 'unavailable', 'value' => null, 'text' => '' );
					continue;
				}
				if ( ! metadata_exists( 'post', $post_id, $field['storage_key'] ) ) {
					$results[ $post_id ][ $id ] = array( 'state' => 'missing', 'value' => null, 'text' => $field['fallback'] );
					continue;
				}
				try {
					$raw = 'acf' === $field['provider'] ? get_field( $field['acf_field_key'], $post_id, false ) : get_post_meta( $post_id, $field['storage_key'], true );
					$results[ $post_id ][ $id ] = self::normalize( $raw, $field );
				} catch ( \Throwable $error ) {
					$results[ $post_id ][ $id ] = array( 'state' => 'unavailable', 'value' => null, 'text' => '' );
				}
			}
		}
		return self::hydrate_images( $results, $fields );
	}

	/** Batch attachment and parent validation; never resolve a URL with a database scan. */
	private static function hydrate_images( $results, $fields ) {
		$ids = array();
		foreach ( $results as $values ) {
			foreach ( $values as $id => $result ) {
				if ( 'image' === $fields[ $id ]['type'] && 'valid' === $result['state'] && ! empty( $result['value']['id'] ) ) {
					$ids[ $result['value']['id'] ] = $result['value']['id'];
				}
			}
		}
		$attachments = array();
		$parents = array();
		if ( $ids && count( $ids ) <= 500 ) {
			$attachments = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'post__in' => array_values( $ids ), 'posts_per_page' => count( $ids ), 'suppress_filters' => false, 'no_found_rows' => true, 'update_post_meta_cache' => true, 'update_post_term_cache' => false ) );
			$parent_ids = array_filter( array_unique( wp_list_pluck( $attachments, 'post_parent' ) ) );
			if ( $parent_ids ) {
				$parent_posts = get_posts( array( 'post_type' => 'any', 'post_status' => 'publish', 'has_password' => false, 'post__in' => array_values( $parent_ids ), 'posts_per_page' => count( $parent_ids ), 'suppress_filters' => false, 'no_found_rows' => true, 'update_post_meta_cache' => false, 'update_post_term_cache' => false ) );
				foreach ( $parent_posts as $parent ) {
					if ( \GridMaster\Engine\Runtime_Policy::is_public_post( $parent->ID ) ) {
						$parents[ $parent->ID ] = true;
					}
				}
			}
		}
		$images = array();
		foreach ( $attachments as $attachment ) {
			if ( 0 === strpos( $attachment->post_mime_type, 'image/' ) && '' === (string) $attachment->post_password && ( ! $attachment->post_parent || isset( $parents[ $attachment->post_parent ] ) ) ) {
				$url = wp_get_attachment_url( $attachment->ID );
				if ( $url ) {
					$images[ $attachment->ID ] = array( 'id' => $attachment->ID, 'url' => esc_url_raw( $url, array( 'http', 'https' ) ), 'alt' => sanitize_text_field( (string) get_post_meta( $attachment->ID, '_wp_attachment_image_alt', true ) ) );
				}
			}
		}
		foreach ( $results as &$values ) {
			foreach ( $values as $id => &$result ) {
				if ( 'image' === $fields[ $id ]['type'] && 'valid' === $result['state'] && ! empty( $result['value']['id'] ) ) {
					$image = $images[ $result['value']['id'] ] ?? null;
					$result = $image ? array( 'state' => 'valid', 'value' => $image, 'text' => '' ) : array( 'state' => 'invalid', 'value' => null, 'text' => '' );
				}
			}
			unset( $result );
		}
		unset( $values );
		return $results;
	}

	private static function normalize( $raw, $field ) {
		$invalid = array( 'state' => 'invalid', 'value' => null, 'text' => '' );
		$value = $raw;
		$text = '';
		if ( 'image' === $field['type'] ) {
			// Hydration belongs to the image consumer; do not query each attachment here.
			if ( is_int( $raw ) || ( is_string( $raw ) && ctype_digit( $raw ) ) ) {
				$id = filter_var( $raw, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
				if ( false === $id ) { return $invalid; }
				$value = array( 'id' => $id, 'url' => '', 'alt' => '' );
			} else {
				$url = is_array( $raw ) ? ( $raw['url'] ?? null ) : $raw;
				$alt = is_array( $raw ) ? ( $raw['alt'] ?? '' ) : '';
				if ( ! is_string( $url ) || strlen( $url ) > 2048 || ! is_string( $alt ) || strlen( $alt ) > 1000 || ! preg_match( '~^https?://~i', $url ) || ! wp_parse_url( $url, PHP_URL_HOST ) || ! esc_url_raw( $url, array( 'http', 'https' ) ) ) { return $invalid; }
				$value = array( 'id' => 0, 'url' => esc_url_raw( $url, array( 'http', 'https' ) ), 'alt' => sanitize_text_field( $alt ) );
			}
		} elseif ( ! is_scalar( $raw ) || strlen( (string) $raw ) > 10000 ) {
			return $invalid;
		} elseif ( 'number' === $field['type'] ) {
			if ( ! preg_match( '/^[+-]?(?:\d+(?:\.\d*)?|\.\d+)$/D', (string) $raw ) || ! is_finite( (float) $raw ) ) { return $invalid; }
			$value = (float) $raw;
			$text = number_format_i18n( $value, $field['decimals'] );
		} elseif ( 'boolean' === $field['type'] ) {
			if ( ! in_array( $raw, array( true, false, 0, 1, '', '0', '1' ), true ) ) { return $invalid; }
			$value = in_array( $raw, array( true, 1, '1' ), true );
			$text = $value ? __( 'Yes', 'ajax-filter-posts' ) : __( 'No', 'ajax-filter-posts' );
		} elseif ( 'choice' === $field['type'] ) {
			if ( ! array_key_exists( (string) $raw, $field['choices'] ) ) { return $invalid; }
			$value = (string) $raw;
			$text = $field['choices'][ $value ];
		} elseif ( 'date' === $field['type'] ) {
			$zone = new \DateTimeZone( 'UTC' );
			try { $date = \DateTimeImmutable::createFromFormat( '!' . $field['storage_format'], (string) $raw, $zone ); } catch ( \ValueError $error ) { return $invalid; }
			if ( ! $date || $date->format( $field['storage_format'] ) !== (string) $raw ) { return $invalid; }
			$value = $date->format( 'Y-m-d' );
			$text = wp_date( $field['display_format'], $date->getTimestamp(), $zone );
		} else {
			$value = (string) $raw;
			$text = $value;
		}
		return array( 'state' => 'valid', 'value' => $value, 'text' => $text );
	}
}
