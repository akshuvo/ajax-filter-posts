<?php
namespace GridMaster\Engine;

use GridMaster\Storage\Grid_Repository;
use GridMaster\Facets\Filter_Registry;
use GridMaster\Pagination\Pagination_Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Server-Side Grid Rendering Engine for GridMaster 2.0.
 */
class Grid_Renderer {
	const CARD_CONTEXT_API = 1;

	/**
	 * Tracks whether the currently rendering card is the first above-the-fold item for LCP prioritization.
	 *
	 * @var bool
	 */
	private static $is_rendering_first_card = false;

	/**
	 * Returns true when rendering the first item on page 1 so media blocks can boost LCP priority.
	 *
	 * @return bool
	 */
	public static function is_first_card_lcp_eligible() {
		return self::$is_rendering_first_card;
	}

	/**
	 * Extracts sanitized runtime filter & pagination parameters from URL query vars (`gm_*`).
	 *
	 * @param array|null $raw_query Optional query vars (defaults to $_GET).
	 * @param string     $url_namespace Optional instance namespace, e.g. g12_1.
	 * @return array
	 */
	public static function extract_url_runtime_params( $raw_query = null, $url_namespace = '' ) {
		if ( null === $raw_query ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$raw_query = isset( $_GET ) && is_array( $_GET ) ? wp_unslash( $_GET ) : array();
		}
		if ( empty( $raw_query ) || ! is_array( $raw_query ) ) {
			return array();
		}

		// Normalize only this instance's keys to the legacy parser's internal format.
		// Any own key (including the empty-state marker) overrides legacy state.
		$own_query = array();
		$has_own   = false;
		$prefix    = preg_match( '/^g[0-9]+_[1-9][0-9]*$/', $url_namespace ) ? 'gm_' . $url_namespace . '_' : '';
		foreach ( $raw_query as $key => $value ) {
			if ( $prefix && 0 === strpos( $key, $prefix ) ) {
				$has_own = true;
				if ( $key !== $prefix . 'state' ) {
					$own_query[ 'gm_' . substr( $key, strlen( $prefix ) ) ] = $value;
				}
			}
		}
		$raw_query = $has_own ? $own_query : array_filter(
			$raw_query,
			static function ( $key ) {
				return ! preg_match( '/^gm_g[0-9]+_[0-9]+_/', (string) $key );
			},
			ARRAY_FILTER_USE_KEY
		);

		$params   = array();
		$reserved = array(
			'gm_q',
			'gm_paged',
			'gm_sort',
			'gm_min_price',
			'gm_max_price',
			'gm_rating',
			'gm_sale',
			'gm_stock',
			'gm_featured',
			'gm_from',
			'gm_to',
		);

		foreach ( $reserved as $key ) {
			if ( isset( $raw_query[ $key ] ) && ! is_scalar( $raw_query[ $key ] ) ) {
				unset( $raw_query[ $key ] );
			}
		}

		if ( isset( $raw_query['gm_q'] ) && '' !== $raw_query['gm_q'] ) {
			$params['search'] = sanitize_text_field( (string) $raw_query['gm_q'] );
		}
		if ( ! empty( $raw_query['gm_paged'] ) ) {
			$paged = absint( $raw_query['gm_paged'] );
			if ( $paged > 1 ) {
				$params['paged'] = $paged;
			}
		}
		if ( ! empty( $raw_query['gm_sort'] ) ) {
			$params['orderby'] = sanitize_key( (string) $raw_query['gm_sort'] );
		}
		if ( isset( $raw_query['gm_min_price'] ) && '' !== $raw_query['gm_min_price'] ) {
			$params['min_price'] = floatval( $raw_query['gm_min_price'] );
		}
		if ( isset( $raw_query['gm_max_price'] ) && '' !== $raw_query['gm_max_price'] ) {
			$params['max_price'] = floatval( $raw_query['gm_max_price'] );
		}
		if ( ! empty( $raw_query['gm_rating'] ) ) {
			$rating = absint( $raw_query['gm_rating'] );
			if ( $rating > 0 ) {
				$params['min_rating'] = $rating;
			}
		}
		if ( ! empty( $raw_query['gm_sale'] ) && in_array( (string) $raw_query['gm_sale'], array( '1', 'true' ), true ) ) {
			$params['on_sale'] = true;
		}
		if ( ! empty( $raw_query['gm_stock'] ) && in_array( (string) $raw_query['gm_stock'], array( '1', 'true' ), true ) ) {
			$params['in_stock'] = true;
		}
		if ( ! empty( $raw_query['gm_featured'] ) && in_array( (string) $raw_query['gm_featured'], array( '1', 'true' ), true ) ) {
			$params['featured'] = true;
		}
		if ( ! empty( $raw_query['gm_from'] ) ) {
			$params['date_from'] = sanitize_text_field( (string) $raw_query['gm_from'] );
		}
		if ( ! empty( $raw_query['gm_to'] ) ) {
			$params['date_to'] = sanitize_text_field( (string) $raw_query['gm_to'] );
		}

		foreach ( $raw_query as $key => $value ) {
			if ( ! is_string( $key ) || 0 !== strpos( $key, 'gm_' ) || in_array( $key, $reserved, true ) || '' === $value ) {
				continue;
			}
			if ( 0 === strpos( $key, 'gm_meta_min_' ) ) {
				$meta_key = sanitize_key( substr( $key, strlen( 'gm_meta_min_' ) ) );
				if ( $meta_key && is_numeric( $value ) ) {
					$params['meta_ranges'][ $meta_key ]['min'] = floatval( $value );
				}
				continue;
			}
			if ( 0 === strpos( $key, 'gm_meta_max_' ) ) {
				$meta_key = sanitize_key( substr( $key, strlen( 'gm_meta_max_' ) ) );
				if ( $meta_key && is_numeric( $value ) ) {
					$params['meta_ranges'][ $meta_key ]['max'] = floatval( $value );
				}
				continue;
			}
			if ( 0 === strpos( $key, 'gm_meta_' ) ) {
				$meta_key = sanitize_key( substr( $key, strlen( 'gm_meta_' ) ) );
				if ( $meta_key && is_array( $value ) ) {
					$values = array_map( 'sanitize_text_field', array_map( 'strval', array_filter( $value, 'is_scalar' ) ) );
					$values = array_values( array_unique( array_filter( $values, 'strlen' ) ) );
					if ( $values ) {
						$params['meta'][ $meta_key ] = $values;
					}
				} elseif ( $meta_key && is_scalar( $value ) ) {
					$params['meta'][ $meta_key ] = sanitize_text_field( (string) $value );
				}
				continue;
			}
			$taxonomy = sanitize_key( substr( $key, 3 ) );
			if ( $taxonomy ) {
				$parts    = is_array( $value ) ? array_filter( $value, 'is_scalar' ) : explode( ',', (string) $value );
				$term_ids = array_values( array_filter( array_map( 'absint', $parts ) ) );
				if ( ! empty( $term_ids ) ) {
					$params['facets'][ $taxonomy ] = $term_ids;
				}
			}
		}

		return $params;
	}

	/**
	 * Captures sanitized current page/archive context for AJAX preservation.
	 *
	 * @return array
	 */
	public static function capture_page_context() {
		$context = array();
		if ( function_exists( 'is_singular' ) && is_singular() ) {
			$post_id = absint( get_queried_object_id() );
			if ( $post_id > 0 ) {
				$context['post_id']   = $post_id;
				$context['post_type'] = sanitize_key( get_post_type( $post_id ) );
			}
		}
		if ( function_exists( 'is_category' ) && ( is_category() || is_tag() || is_tax() ) ) {
			$q_obj = get_queried_object();
			if ( $q_obj instanceof \WP_Term ) {
				$context['term_id']  = (int) $q_obj->term_id;
				$context['taxonomy'] = sanitize_key( $q_obj->taxonomy );
			}
		}
		if ( function_exists( 'is_author' ) && is_author() ) {
			$author_id = absint( get_queried_object_id() );
			if ( $author_id > 0 ) {
				$context['author_id'] = $author_id;
			}
		}
		if ( function_exists( 'is_search' ) && is_search() ) {
			$search_q = get_search_query( false );
			if ( '' !== $search_q ) {
				$context['search_query'] = sanitize_text_field( $search_q );
			}
		}
		if ( is_post_type_archive() ) {
			$post_type = get_query_var( 'post_type' );
			if ( is_string( $post_type ) ) {
				$context['post_type'] = sanitize_key( $post_type );
			}
		}
		return $context;
	}

	/**
	 * Renders a grid by numeric ID.
	 *
	 * @param int   $grid_id Grid ID.
	 * @param array $runtime_params Optional runtime params (page, active facets, search).
	 * @param string $placement_id Optional trusted host placement identity for generated DOM IDs.
	 * @return string HTML output.
	 */
	public static function render_grid( $grid_id, $runtime_params = array(), $placement_id = '' ) {
		if ( class_exists( '\GridMaster\Integrations\Language_Context' ) ) {
			$result = \GridMaster\Integrations\Language_Context::run( $runtime_params['language'] ?? null, static function ( $language ) use ( $grid_id, $runtime_params, $placement_id ) {
				if ( $language ) { $runtime_params['language'] = $language; }
				return self::render_grid_in_language( $grid_id, $runtime_params, $placement_id );
			} );
			return is_wp_error( $result ) ? self::render_state_error( $result ) : $result;
		}
		return self::render_grid_in_language( $grid_id, $runtime_params, $placement_id );
	}

	private static function render_grid_in_language( $grid_id, $runtime_params, $placement_id ) {
		static $rendering_grids = array();
		static $url_occurrences = array();

		$grid_id = absint( $grid_id );
		if ( isset( $rendering_grids[ $grid_id ] ) ) {
			return '<!-- GridMaster: Recursion prevented for Grid #' . $grid_id . ' -->';
		}

		$grid = Grid_Repository::get( $grid_id );
		if ( ! $grid ) {
			return '<!-- GridMaster: Grid #' . $grid_id . ' not found -->';
		}

		// Backward compatibility: If rolled back to legacy status, route to legacy shortcode renderer.
		if ( 'legacy' === $grid->migration_status && ! empty( $grid->attributes ) ) {
			if ( class_exists( 'GridMaster\Shortcode' ) ) {
				$rendering_grids[ $grid_id ] = true;
				$shortcode = \GridMaster\Shortcode::init();
				$buffer_level = ob_get_level();
				try {
					ob_start();
					$legacy_markup = $shortcode->render_shortcode( array( 'id' => $grid_id ), null, '', $placement_id );
					$output = ob_get_contents();
				} finally {
					while ( ob_get_level() > $buffer_level ) { ob_end_clean(); }
					unset( $rendering_grids[ $grid_id ] );
				}
				return $output . ( is_string( $legacy_markup ) ? $legacy_markup : '' );
			}
		}

		$rendering_grids[ $grid_id ] = true;

		// Enqueue frontend runtime assets.
		self::enqueue_assets();

		// Trigger hook for modular asset loaders (e.g. Pro WooCommerce modules)
		do_action( 'gridmaster_enqueue_grid_assets', $grid, ! empty( $grid->config ) ? $grid->config : array() );
		if ( class_exists( '\GridMasterPro\Assets\Pro_Assets' ) ) {
			\GridMasterPro\Assets\Pro_Assets::detect_and_enqueue_from_content( ! empty( $grid->block_content ) ? $grid->block_content : '', ! empty( $grid->config ) ? $grid->config : array() );
		}

		$config        = ! empty( $grid->config ) ? $grid->config : Grid_Repository::default_config();
		$default_cfg   = Grid_Repository::default_config();
		if ( empty( $config['query'] ) ) {
			$config['query'] = $default_cfg['query'];
		}
		if ( empty( $config['layout'] ) ) {
			$config['layout'] = $default_cfg['layout'];
		}
		if ( empty( $config['pagination'] ) ) {
			$config['pagination'] = $default_cfg['pagination'];
		}
		$block_content = ! empty( $grid->block_content ) ? $grid->block_content : Grid_Repository::default_block_content();

		$url_occurrences[ $grid_id ] = isset( $url_occurrences[ $grid_id ] ) ? $url_occurrences[ $grid_id ] + 1 : 1;
		$url_namespace = 'g' . $grid_id . '_' . $url_occurrences[ $grid_id ];

		$url_hydrated = false;
		if ( ! array_diff_key( $runtime_params, array( 'language' => true ) ) && ! is_admin() ) {
			$url_params = self::extract_url_runtime_params( null, $url_namespace );
			$url_hydrated = true;
			if ( ! empty( $url_params ) ) {
				$runtime_params = array_merge( $runtime_params, $url_params );
			}
		}
		if ( Runtime_Policy::needs_context( $config ) && empty( $runtime_params['context'] ) ) {
			$runtime_params['context'] = self::capture_page_context();
			if ( empty( $runtime_params['context'] ) && ! empty( $config['query']['context_mode'] ) && 'default' !== $config['query']['context_mode'] ) {
				unset( $rendering_grids[ $grid_id ] );
				return self::render_state_error( new \WP_Error( 'gridmaster_context_unavailable', __( 'This grid needs a page or archive context.', 'ajax-filter-posts' ) ) );
			}
			$runtime_params['context'] = Runtime_Policy::sign_context( $runtime_params['context'], $grid_id, $grid->config );
		}
		$valid = Runtime_Policy::validate( $config, $runtime_params );
		if ( is_wp_error( $valid ) ) {
			unset( $rendering_grids[ $grid_id ] );
			return self::render_state_error( $valid, $url_namespace );
		}

		// Execute a read-adapted query; context signatures above bind the saved definition.
		if ( class_exists( '\GridMaster\Integrations\Language_Config' ) ) { $config = \GridMaster\Integrations\Language_Config::config( $config, $runtime_params['language'] ?? null ); }
		if ( is_wp_error( $config ) ) { unset( $rendering_grids[ $grid_id ] ); return self::render_state_error( $config ); }
		$config = class_exists( '\GridMaster\Fields\Published_Fields' ) ? \GridMaster\Fields\Published_Fields::map_query_config( $config ) : $config;
		if ( is_wp_error( $config ) ) { unset( $rendering_grids[ $grid_id ] ); return self::render_state_error( $config ); }
		if ( function_exists( 'wc_get_product' ) && has_block( 'gridmaster-pro/add-to-cart', $block_content ) ) { wp_enqueue_script( 'wc-add-to-cart' ); }
		$query_config = \GridMaster\Sources\Source_Registry::query_config( $config );
		$query                 = Query_Builder::execute( $query_config, $runtime_params );

		$extra_attrs = array(
			'data-url-namespace' => $url_namespace,
			'id' => 'gm-grid-' . $grid_id . ( is_string( $placement_id ) && preg_match( '/^[a-zA-Z0-9_-]{1,80}$/D', $placement_id ) ? '-' . $placement_id : ( $url_occurrences[ $grid_id ] > 1 ? '-' . $url_occurrences[ $grid_id ] : '' ) ),
		);
		if ( ! empty( $url_hydrated ) ) {
			$extra_attrs['data-url-hydrated'] = '1';
		}

		$needs_context = ( ! empty( $config['query']['context_mode'] ) && 'default' !== $config['query']['context_mode'] ) || ! empty( $config['query']['exclude_current'] );
		if ( $needs_context ) {
			$context_data = ! empty( $runtime_params['context'] ) && is_array( $runtime_params['context'] )
				? $runtime_params['context']
				: self::capture_page_context();
			if ( ! empty( $context_data ) ) {
				$extra_attrs['data-context'] = wp_json_encode( $context_data );
			}
		}

		$output = self::render_configured_grid(
			$query,
			$config,
			$block_content,
			$grid_id,
			$runtime_params,
			false,
			! empty( $grid->title ) ? $grid->title : '',
			$extra_attrs
		);

		unset( $rendering_grids[ $grid_id ] );
		return $output;
	}

	/**
	 * Renders live repeated preview HTML for builder editing.
	 *
	 * @param array  $config Grid config.
	 * @param string $block_content Gutenberg card markup.
	 * @param int    $grid_id Optional grid ID.
	 * @param array  $runtime_params Optional runtime params (page, facets, search).
	 * @return string HTML output.
	 */
	public static function render_preview( $config, $block_content, $grid_id = 0, $runtime_params = array() ) {
		if ( class_exists( '\GridMaster\Integrations\Language_Context' ) ) {
			$result = \GridMaster\Integrations\Language_Context::run( $runtime_params['language'] ?? null, static function ( $language ) use ( $config, $block_content, $grid_id, $runtime_params ) {
				if ( $language ) { $runtime_params['language'] = $language; }
				return self::render_preview_in_language( $config, $block_content, $grid_id, $runtime_params );
			} );
			return is_wp_error( $result ) ? self::render_state_error( $result ) : $result;
		}
		return self::render_preview_in_language( $config, $block_content, $grid_id, $runtime_params );
	}

	private static function render_preview_in_language( $config, $block_content, $grid_id, $runtime_params ) {
		$valid = Runtime_Policy::validate( $config, $runtime_params );
		if ( is_wp_error( $valid ) ) {
			return self::render_state_error( $valid );
		}
		if ( class_exists( '\GridMaster\Integrations\Language_Config' ) ) { $config = \GridMaster\Integrations\Language_Config::config( $config, $runtime_params['language'] ?? null ); }
		if ( is_wp_error( $config ) ) { return self::render_state_error( $config ); }
		$config = class_exists( '\GridMaster\Fields\Published_Fields' ) ? \GridMaster\Fields\Published_Fields::map_query_config( $config ) : $config;
		// Cap preview query to 6 posts for responsive performance.
		if ( is_wp_error( $config ) ) { return self::render_state_error( $config ); }
		$preview_query_config = \GridMaster\Sources\Source_Registry::query_config( $config );
		$posts_per_page = isset( $preview_query_config['posts_per_page'] ) ? absint( $preview_query_config['posts_per_page'] ) : 6;
		$preview_query_config['posts_per_page'] = min( 6, max( 1, $posts_per_page ) );

		$query = Query_Builder::execute( $preview_query_config, $runtime_params );

		return self::render_configured_grid(
			$query,
			$config,
			$block_content,
			$grid_id,
			$runtime_params,
			true,
			__( 'Preview Carousel', 'ajax-filter-posts' ),
			array( 'data-preview-mode' => '1' )
		);
	}

	private static function render_state_error( $error, $url_namespace = '' ) {
		$message = esc_html( $error->get_error_message() );
		if ( current_user_can( 'manage_options' ) && in_array( $error->get_error_code(), array( 'gridmaster_source_unavailable', 'gridmaster_query_provider_unavailable' ), true ) ) {
			$message .= '<p>' . esc_html__( 'Check the content source and required query extensions in GridMaster.', 'ajax-filter-posts' ) . '</p>';
		}
		if ( $url_namespace && 'gridmaster_invalid_state' === $error->get_error_code() ) {
			$keys = array();
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only reset link.
			foreach ( array_keys( $_GET ) as $key ) {
				if ( 0 === strpos( $key, 'gm_' . $url_namespace . '_' ) || ( 0 === strpos( $key, 'gm_' ) && ! preg_match( '/^gm_g[0-9]+_[0-9]+_/', $key ) ) ) {
					$keys[] = $key;
				}
			}
			if ( $keys ) {
				$message .= '<p><a class="gm-btn" href="' . esc_url( remove_query_arg( $keys ) ) . '">' . esc_html__( 'Clear filters', 'ajax-filter-posts' ) . '</a></p>';
			}
		}
		return '<div class="gm-no-results gm-empty-results" role="alert" style="padding:32px;text-align:center;">' . $message . '</div>';
	}

	/**
	 * Shared renderer for live grids and builder previews, supporting top/sidebar/drawer filter layouts and grid/masonry/metro/slider/reels modes.
	 *
	 * @param \WP_Query $query          Executed query.
	 * @param array     $config         Full grid configuration.
	 * @param string    $block_content  Gutenberg card markup.
	 * @param int       $grid_id        Grid ID.
	 * @param array     $runtime_params Active filter/page runtime params.
	 * @param bool      $is_preview     True for preview mode.
	 * @param string    $grid_title     Optional accessible title.
	 * @param array     $extra_attrs    Additional wrapper attributes.
	 * @return string HTML output.
	 */
	private static function render_configured_grid( $query, $config, $block_content, $grid_id, $runtime_params, $is_preview = false, $grid_title = '', $extra_attrs = array() ) {
		if ( class_exists( '\GridMaster\Integrations\Language_Labels' ) ) { $config = \GridMaster\Integrations\Language_Labels::config( $config, $grid_id, $runtime_params['language'] ?? null ); }
		$layout   = isset( $config['layout'] ) ? $config['layout'] : array();
		$css_vars = self::compile_css_vars( $layout );

		$layout_type     = ! empty( $layout['type'] ) ? sanitize_key( $layout['type'] ) : 'grid';
		$is_slider       = 'slider' === $layout_type || 'carousel' === $layout_type;
		$is_reels        = 'reels' === $layout_type || 'shorts' === $layout_type;
		$slider_cfg      = ! empty( $layout['slider'] ) ? $layout['slider'] : array();
		$filter_position = ! empty( $layout['filter_position'] ) && in_array( $layout['filter_position'], array( 'top', 'left_sidebar', 'right_sidebar', 'drawer' ), true )
			? $layout['filter_position']
			: 'top';
		$sticky_sidebar  = ! empty( $layout['sticky_sidebar'] );
		$drawer_label    = ! empty( $layout['drawer_button_label'] ) ? sanitize_text_field( $layout['drawer_button_label'] ) : __( 'Filters', 'ajax-filter-posts' );

		$wrapper_classes = array(
			'gm-grid-wrapper',
			'gm-v2-grid',
			'gm-filter-pos-' . str_replace( '_', '-', $filter_position ),
		);
		if ( $is_preview ) {
			$wrapper_classes[] = 'gm-preview-grid';
		}
		if ( $sticky_sidebar && in_array( $filter_position, array( 'left_sidebar', 'right_sidebar' ), true ) ) {
			$wrapper_classes[] = 'gm-sidebar-sticky';
		}

		$wrapper_attrs = array_merge(
			array(
				'id'                   => 'gm-grid-' . $grid_id,
				'data-grid-id'         => (string) $grid_id,
				'data-filter-position' => $filter_position,
				'style'                => $css_vars,
			),
			$extra_attrs
		);
		if ( ! empty( $runtime_params['language'] ) ) {
			$wrapper_attrs['data-language'] = wp_json_encode( \GridMaster\Integrations\Language_Context::sign( $runtime_params['language'] ) );
			$wrapper_attrs = array_merge( $wrapper_attrs, \GridMaster\Integrations\Language_Context::html_attributes( $runtime_params['language'] ) );
		}
		if ( ! empty( $runtime_params['language'] ) && class_exists( '\GridMaster\Integrations\Language_Labels' ) ) { $wrapper_attrs['data-runtime-messages'] = wp_json_encode( \GridMaster\Integrations\Language_Labels::messages() ); }

		if ( $is_slider ) {
			$wrapper_classes[]                    = 'gm-layout-slider';
			$wrapper_attrs['data-layout']        = 'slider';
			$wrapper_attrs['data-slider-config'] = wp_json_encode( $slider_cfg );
			$wrapper_attrs['role']                = 'region';
			$wrapper_attrs['aria-roledescription'] = 'carousel';
			$wrapper_attrs['aria-label']          = $grid_title ? $grid_title : ( $is_preview ? __( 'Live Carousel Preview', 'ajax-filter-posts' ) : __( 'Post Carousel', 'ajax-filter-posts' ) );
		} elseif ( $is_reels ) {
			$reels_cfg                            = ! empty( $layout['reels'] ) ? $layout['reels'] : array();
			$wrapper_classes[]                    = 'gm-layout-reels';
			$wrapper_attrs['data-layout']        = 'reels';
			$wrapper_attrs['data-nav-position']  = ! empty( $reels_cfg['nav_position'] ) ? $reels_cfg['nav_position'] : 'outside';
			$wrapper_attrs['role']                = 'region';
			$wrapper_attrs['aria-roledescription'] = 'feed';
			$wrapper_attrs['aria-label']          = $grid_title ? $grid_title : ( $is_preview ? __( 'Live Reels Feed Preview', 'ajax-filter-posts' ) : __( 'Vertical Video Reels Feed', 'ajax-filter-posts' ) );
		} elseif ( 'masonry' === $layout_type ) {
			$wrapper_classes[]            = 'gm-layout-masonry';
			$wrapper_attrs['data-layout'] = 'masonry';
		} elseif ( 'metro' === $layout_type ) {
			$wrapper_classes[]            = 'gm-layout-metro';
			$wrapper_attrs['data-layout'] = 'metro';
		} else {
			$wrapper_classes[]            = 'gm-layout-grid';
			$wrapper_attrs['data-layout'] = 'grid';
		}

		$attrs_rendered = '';
		$instance_id = $wrapper_attrs['id'];
		$filter_id = str_replace( 'gm-grid-', 'gm-filters-', $instance_id );
		foreach ( $wrapper_attrs as $attr_k => $attr_v ) {
			$attrs_rendered .= ' ' . esc_attr( $attr_k ) . '="' . esc_attr( $attr_v ) . '"';
		}

		$has_facets        = ! empty( $config['facets'] ) && is_array( $config['facets'] );
		$facets_html       = $has_facets ? Filter_Registry::render_facets( $config['facets'], $grid_id, $runtime_params, $is_preview, $layout, $config, $instance_id ) : '';
		$has_split_wrapper = $has_facets && in_array( $filter_position, array( 'left_sidebar', 'right_sidebar', 'drawer' ), true );

		$pagination_cfg  = ! empty( $config['pagination'] ) ? $config['pagination'] : array();
		$pagination_type = ! empty( $pagination_cfg['type'] ) ? $pagination_cfg['type'] : 'numbered';
		$pagination_html = '';
		if ( ! $is_slider && 'none' !== $pagination_type && class_exists( 'GridMaster\Pagination\Pagination_Registry' ) && $query->max_num_pages > 1 ) {
			$pagination_html = Pagination_Registry::render( $pagination_type, $query, $pagination_cfg, $grid_id );
		}

		$items_html = self::render_grid_items_markup(
			$query,
			$block_content,
			$layout,
			$grid_id,
			$grid_title ? $grid_title : ( $is_preview ? __( 'Preview Carousel', 'ajax-filter-posts' ) : '' ),
			$config
		);

		ob_start();
		?>
		<div class="<?php echo esc_attr( implode( ' ', $wrapper_classes ) ); ?>"<?php echo $attrs_rendered; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<?php if ( $has_split_wrapper ) : ?>
				<div class="gm-filter-drawer-bar">
					<button type="button" class="gm-filter-drawer-toggle" aria-expanded="false" aria-controls="<?php echo esc_attr( $filter_id ); ?>">
						<span class="dashicons dashicons-filter" aria-hidden="true"></span>
						<span class="gm-drawer-toggle-label"><?php echo esc_html( $drawer_label ); ?></span>
						<span class="gm-drawer-count" hidden>0</span>
					</button>
				</div>
				<div class="gm-grid-shell">
					<div class="gm-filters-drawer-backdrop" hidden></div>
					<?php
					if ( 'right_sidebar' !== $filter_position ) {
						echo $facets_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					?>
					<div class="gm-grid-main">
						<?php
						echo $items_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						echo $pagination_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						?>
					</div>
					<?php
					if ( 'right_sidebar' === $filter_position ) {
						echo $facets_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					?>
				</div>
			<?php else : ?>
				<?php
				echo $facets_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo $items_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo $pagination_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
			<?php endif; ?>

			<div class="gm-sr-status screen-reader-text" role="status" aria-live="polite" aria-atomic="true"></div>
			<?php echo self::render_custom_code( $config, $grid_id, $is_preview, $instance_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Renders grid items or accessible slider track markup.
	 *
	 * @param \WP_Query $query Query instance.
	 * @param string    $block_content Gutenberg card markup.
	 * @param array     $layout Layout configuration.
	 * @param int       $grid_id Grid ID.
	 * @param string    $grid_title Optional grid title for ARIA label.
	 * @return string HTML output.
	 */
	public static function render_grid_items_markup( $query, $block_content, $layout, $grid_id, $grid_title = '', $grid_config = array() ) {
		$field_definitions = array();
		$field_values = array();
		if ( array_key_exists( 'dynamic_fields', $grid_config ) ) {
			$field_definitions = \GridMaster\Fields\Published_Fields::definitions( $grid_config );
			$field_values = is_wp_error( $field_definitions ) ? array() : \GridMaster\Fields\Published_Fields::resolve_many( $query->posts, $grid_config );
		}
		if ( is_wp_error( $field_definitions ) || is_wp_error( $field_values ) ) {
			$field_definitions = array();
			$field_values = array();
		}
		$commerce_contexts = apply_filters( 'gridmaster_card_contexts', array(), $query, $block_content );
		$commerce_contexts = is_array( $commerce_contexts ) ? $commerce_contexts : array();
		$layout_type = ! empty( $layout['type'] ) ? $layout['type'] : 'grid';
		$is_slider   = 'slider' === $layout_type || 'carousel' === $layout_type;
		$is_reels    = 'reels' === $layout_type || 'shorts' === $layout_type;
		$slider_cfg  = ! empty( $layout['slider'] ) ? $layout['slider'] : array();

		$show_arrows = ! isset( $slider_cfg['arrows'] ) || ! empty( $slider_cfg['arrows'] );
		$show_dots   = ! isset( $slider_cfg['dots'] ) || ! empty( $slider_cfg['dots'] );
		$autoplay    = ! empty( $slider_cfg['autoplay'] );

		ob_start();

		if ( ! $query->have_posts() ) {
			?>
			<div class="gm-no-results gm-empty-results" style="grid-column: 1 / -1; padding: 32px; text-align: center; color: #64748b;">
				<p><?php esc_html_e( 'No posts found matching the criteria.', 'ajax-filter-posts' ); ?></p>
			</div>
			<?php
			return ob_get_clean();
		}

		$parsed_blocks = parse_blocks( $block_content );
		$total_posts   = $query->post_count;
		$slide_index   = 0;

		if ( $is_slider ) {
			?>
			<p class="screen-reader-text sr-only"><?php esc_html_e( 'This is a carousel with post cards. Use the previous and next buttons or arrow keys to navigate.', 'ajax-filter-posts' ); ?></p>
			<div class="gm-slider-viewport">
				<?php if ( $show_arrows ) : ?>
					<button class="gm-slider-btn gm-slider-prev" type="button" aria-label="<?php esc_attr_e( 'Previous cards', 'ajax-filter-posts' ); ?>">
						<span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>
						<span class="screen-reader-text"><?php esc_html_e( 'Previous cards', 'ajax-filter-posts' ); ?></span>
					</button>
				<?php endif; ?>

				<div class="gm-grid-items gm-slider-track" role="group" aria-label="<?php esc_attr_e( 'Carousel slides', 'ajax-filter-posts' ); ?>" tabindex="0">
					<?php
					while ( $query->have_posts() ) :
						$query->the_post();
						global $post;
						$post_id   = get_the_ID();
						$post_type = get_post_type();
						$slide_index++;
						?>
						<article class="gm-grid-item gm-slider-slide gm-post-<?php echo esc_attr( $post_id ); ?>" data-post-id="<?php echo esc_attr( $post_id ); ?>" role="group" aria-roledescription="slide" aria-label="<?php echo esc_attr( sprintf( __( 'card %1$d of %2$d', 'ajax-filter-posts' ), $slide_index, $total_posts ) ); ?>">
							<?php
							foreach ( $parsed_blocks as $parsed_block ) {
								echo self::render_block_with_context( $parsed_block, $post_id, $post_type, $grid_id, array( 'definitions' => $field_definitions, 'values' => $field_values[ $post_id ] ?? array(), 'commerce' => $commerce_contexts[ $post_id ] ?? array() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							}
							?>
						</article>
						<?php
					endwhile;
					wp_reset_postdata();
					?>
				</div>

				<?php if ( $show_arrows ) : ?>
					<button class="gm-slider-btn gm-slider-next" type="button" aria-label="<?php esc_attr_e( 'Next cards', 'ajax-filter-posts' ); ?>">
						<span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
						<span class="screen-reader-text"><?php esc_html_e( 'Next cards', 'ajax-filter-posts' ); ?></span>
					</button>
				<?php endif; ?>
			</div><!-- /.gm-slider-viewport -->

			<?php if ( $show_dots ) : ?>
				<div class="gm-slider-dots" role="tablist" aria-label="<?php esc_attr_e( 'Slide selection', 'ajax-filter-posts' ); ?>"></div>
			<?php endif; ?>

			<?php if ( $autoplay ) : ?>
				<div class="gm-slider-autoplay-control">
					<button class="gm-slider-playpause" type="button" aria-label="<?php esc_attr_e( 'Pause carousel autoplay', 'ajax-filter-posts' ); ?>">
						<span class="dashicons dashicons-controls-pause" aria-hidden="true"></span>
						<span class="screen-reader-text"><?php esc_html_e( 'Pause autoplay', 'ajax-filter-posts' ); ?></span>
					</button>
				</div>
			<?php endif; ?>
			<?php
		} elseif ( $is_reels ) {
			$reels_cfg       = ! empty( $layout['reels'] ) ? $layout['reels'] : array();
			$show_nav        = ! isset( $reels_cfg['show_nav'] ) || ! empty( $reels_cfg['show_nav'] );
			$end_text        = ! empty( $reels_cfg['end_text'] ) ? $reels_cfg['end_text'] : __( "You're All Caught Up!", 'ajax-filter-posts' );
			$show_end_slide  = ! isset( $reels_cfg['show_end_slide'] ) || ! empty( $reels_cfg['show_end_slide'] );
			$current_paged   = max( 1, (int) $query->get( 'paged' ) );
			$is_last_page    = $current_paged >= $query->max_num_pages;
			?>
			<p class="screen-reader-text sr-only"><?php esc_html_e( 'Vertical video reels feed. Swipe up or down, or use the arrow buttons or keys to navigate reels one by one.', 'ajax-filter-posts' ); ?></p>
			<div class="gm-reels-viewport">
				<div class="gm-grid-items gm-reels-track" role="feed" aria-label="<?php esc_attr_e( 'Vertical video reels feed', 'ajax-filter-posts' ); ?>" tabindex="0">
					<?php
					while ( $query->have_posts() ) :
						$query->the_post();
						global $post;
						$post_id   = get_the_ID();
						$post_type = get_post_type();
						$slide_index++;
						?>
						<article class="gm-grid-item gm-reels-slide gm-post-<?php echo esc_attr( $post_id ); ?>" data-post-id="<?php echo esc_attr( $post_id ); ?>" role="article" aria-label="<?php echo esc_attr( sprintf( __( 'Reel %1$d of %2$d: %3$s', 'ajax-filter-posts' ), $slide_index, $total_posts, get_the_title( $post_id ) ) ); ?>">
							<?php
							foreach ( $parsed_blocks as $parsed_block ) {
								echo self::render_block_with_context( $parsed_block, $post_id, $post_type, $grid_id, array( 'definitions' => $field_definitions, 'values' => $field_values[ $post_id ] ?? array(), 'commerce' => $commerce_contexts[ $post_id ] ?? array() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							}
							?>
						</article>
						<?php
					endwhile;
					wp_reset_postdata();

					if ( $is_last_page && $show_end_slide ) :
						?>
						<div class="gm-grid-item gm-reels-slide gm-reels-end-slide" role="article" aria-label="<?php esc_attr_e( 'End of reels feed', 'ajax-filter-posts' ); ?>">
							<div class="gm-reels-end-card">
								<div class="gm-reels-end-icon">
									<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
								</div>
								<h3 class="gm-reels-end-title"><?php echo esc_html( $end_text ); ?></h3>
								<p class="gm-reels-end-desc"><?php esc_html_e( "You've watched all available video reels.", 'ajax-filter-posts' ); ?></p>
								<button type="button" class="gm-reels-restart-btn">
									<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
									<span><?php esc_html_e( 'Watch Again', 'ajax-filter-posts' ); ?></span>
								</button>
							</div>
						</div>
						<?php
					endif;
					?>
				</div>
				<?php if ( $show_nav ) : ?>
					<div class="gm-reels-nav" aria-label="<?php esc_attr_e( 'Reel navigation', 'ajax-filter-posts' ); ?>">
						<button class="gm-reels-nav-btn gm-reels-prev" type="button" aria-label="<?php esc_attr_e( 'Previous reel', 'ajax-filter-posts' ); ?>">
							<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="18 15 12 9 6 15"/></svg>
							<span class="screen-reader-text"><?php esc_html_e( 'Previous reel', 'ajax-filter-posts' ); ?></span>
						</button>
						<button class="gm-reels-nav-btn gm-reels-next" type="button" aria-label="<?php esc_attr_e( 'Next reel', 'ajax-filter-posts' ); ?>">
							<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
							<span class="screen-reader-text"><?php esc_html_e( 'Next reel', 'ajax-filter-posts' ); ?></span>
						</button>
					</div>
				<?php endif; ?>
			</div>
			<?php
		} else {
			?>
			<div class="gm-grid-items" aria-live="polite">
				<?php
				$paged_num  = max( 1, (int) $query->get( 'paged' ) );
				$item_index = 0;
				while ( $query->have_posts() ) :
					$query->the_post();
					global $post;
					$post_id   = get_the_ID();
					$post_type = get_post_type();
					self::$is_rendering_first_card = ( 0 === $item_index && 1 === $paged_num );
					?>
					<article class="gm-grid-item gm-post-<?php echo esc_attr( $post_id ); ?>" data-post-id="<?php echo esc_attr( $post_id ); ?>">
						<?php
						foreach ( $parsed_blocks as $parsed_block ) {
							echo self::render_block_with_context( $parsed_block, $post_id, $post_type, $grid_id, array( 'definitions' => $field_definitions, 'values' => $field_values[ $post_id ] ?? array(), 'commerce' => $commerce_contexts[ $post_id ] ?? array() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						}
						?>
					</article>
					<?php
					self::$is_rendering_first_card = false;
					++$item_index;
				endwhile;
				self::$is_rendering_first_card = false;
				wp_reset_postdata();
				?>
			</div>
			<?php
		}

		return ob_get_clean();
	}

	/**
	 * Recursively renders a block while injecting post context.
	 *
	 * @param array  $parsed_block Parsed block structure.
	 * @param int    $post_id Post ID.
	 * @param string $post_type Post Type.
	 * @param int    $grid_id Grid ID.
	 * @return string HTML.
	 */
	public static function render_block_with_context( $parsed_block, $post_id, $post_type, $grid_id, $field_context = array() ) {
		if ( ! Runtime_Policy::is_public_post( $post_id ) ) {
			return '';
		}
		if ( empty( $parsed_block['blockName'] ) && empty( $parsed_block['innerBlocks'] ) ) {
			return $parsed_block['innerHTML'];
		}

		// Gracefully omit Pro blocks if Pro is not active
		if ( ! empty( $parsed_block['blockName'] ) && 0 === strpos( $parsed_block['blockName'], 'gridmaster-pro/' ) && ! class_exists( 'GridMasterPro\Blocks\Pro_Blocks' ) && ! in_array( $parsed_block['blockName'], array( 'gridmaster-pro/product-price', 'gridmaster-pro/add-to-cart' ), true ) ) {
			return '';
		}

		$parsed_block = self::prune_conditional_blocks( $parsed_block, $post_id, $post_type, $grid_id, $field_context );
		if ( null === $parsed_block ) {
			return '';
		}

		// Contextual evaluation for core/shortcode block
		if ( 'core/shortcode' === $parsed_block['blockName'] ) {
			$raw = ! empty( $parsed_block['attrs']['text'] ) ? $parsed_block['attrs']['text'] : ( ! empty( $parsed_block['innerHTML'] ) ? wp_strip_all_tags( $parsed_block['innerHTML'] ) : '' );
			if ( empty( $raw ) ) {
				return '';
			}
			$raw = str_replace( array( '{post_id}', '{id}' ), array( $post_id, $post_id ), $raw );
			global $post;
			$orig_post = $post;
			$post      = get_post( $post_id );
			if ( $post ) {
				setup_postdata( $post );
			}
			$output = do_shortcode( $raw );
			if ( $orig_post ) {
				$post = $orig_post;
				setup_postdata( $post );
			} else {
				wp_reset_postdata();
			}
			return '<div class="gm-field gm-field-shortcode">' . $output . '</div>';
		}

		// Contextual evaluation for core/html block
		if ( 'core/html' === $parsed_block['blockName'] ) {
			$raw = ! empty( $parsed_block['innerHTML'] ) ? $parsed_block['innerHTML'] : ( ! empty( $parsed_block['attrs']['content'] ) ? $parsed_block['attrs']['content'] : '' );
			if ( empty( $raw ) ) {
				return '';
			}
			$rendered = str_replace(
				array( '{post_id}', '{id}', '{title}', '{permalink}' ),
				array( $post_id, $post_id, esc_html( get_the_title( $post_id ) ), esc_url( get_permalink( $post_id ) ) ),
				$raw
			);
			return '<div class="gm-field gm-field-html">' . $rendered . '</div>';
		}

		$context = array(
			'postId'            => $post_id,
			'postType'          => $post_type,
			'gridmaster/gridId' => $grid_id,
			'gridmaster/fieldDefinitions' => $field_context['definitions'] ?? array(),
			'gridmaster/fieldValues' => $field_context['values'] ?? array(),
			'gridmaster/commerce' => $field_context['commerce'] ?? array(),
		);

		$block = new \WP_Block( $parsed_block, $context );
		return $block->render();
	}

	/**
	 * Evaluates a card block's conditional visibility rules (`gmVisibility` attribute).
	 *
	 * @param array  $parsed_block Parsed Gutenberg block array.
	 * @param int    $post_id      Current loop post ID.
	 * @param string $post_type    Current loop post type.
	 * @param int    $grid_id      Grid ID.
	 * @return bool True if the block should render, false to omit it.
	 */
	public static function should_render_card_block( $parsed_block, $post_id, $post_type, $grid_id, $field_context = array() ) {
		$should_render = true;
		$visibility    = ! empty( $parsed_block['attrs']['gmVisibility'] ) && is_array( $parsed_block['attrs']['gmVisibility'] )
			? $parsed_block['attrs']['gmVisibility']
			: array();
		$rule          = isset( $visibility['rule'] ) ? sanitize_key( $visibility['rule'] ) : 'always';

		if ( isset( $visibility['fieldId'] ) && '' !== $visibility['fieldId'] && in_array( $rule, array( 'meta_not_empty', 'meta_empty', 'meta_equals' ), true ) ) {
			$id = $visibility['fieldId'];
			$result = is_string( $id ) ? ( $field_context['values'][ $id ] ?? null ) : null;
			$definition = is_string( $id ) ? ( $field_context['definitions'][ $id ] ?? null ) : null;
			if ( ! $definition || ! $result || ! in_array( $result['state'], array( 'valid', 'missing' ), true ) || 'image' === $definition['type'] ) { return false; }
			$present = 'valid' === $result['state'] && '' !== $result['value'] && null !== $result['value'];
			if ( 'meta_equals' === $rule ) {
				$actual = is_bool( $result['value'] ) ? ( $result['value'] ? '1' : '0' ) : (string) $result['value'];
				$should_render = 'valid' === $result['state'] && $actual === (string) ( $visibility['metaValue'] ?? '' );
			} else { $should_render = 'meta_not_empty' === $rule ? $present : ! $present; }
			return (bool) apply_filters( 'gridmaster_should_render_card_block', $should_render, $parsed_block, $post_id, $post_type, $grid_id );
		}

		switch ( $rule ) {
			case 'logged_in':
				$should_render = is_user_logged_in();
				break;

			case 'logged_out':
				$should_render = ! is_user_logged_in();
				break;

			case 'has_thumbnail':
				$should_render = has_post_thumbnail( $post_id );
				break;

			case 'meta_not_empty':
			case 'meta_empty':
				$meta_key = isset( $visibility['metaKey'] ) ? sanitize_text_field( (string) $visibility['metaKey'] ) : '';
				if ( ! Runtime_Policy::is_public_meta( $meta_key ) ) {
					return false;
				}
				if ( '' !== $meta_key ) {
					$val      = get_post_meta( $post_id, $meta_key, true );
					$has_val  = ( '' !== $val && null !== $val && false !== $val && array() !== $val );
					$should_render = ( 'meta_not_empty' === $rule ) ? $has_val : ! $has_val;
				}
				break;

			case 'meta_equals':
				$meta_key = isset( $visibility['metaKey'] ) ? sanitize_text_field( (string) $visibility['metaKey'] ) : '';
				if ( ! Runtime_Policy::is_public_meta( $meta_key ) ) {
					return false;
				}
				if ( '' !== $meta_key ) {
					$expected      = isset( $visibility['metaValue'] ) ? (string) $visibility['metaValue'] : '';
					$actual        = get_post_meta( $post_id, $meta_key, true );
					$should_render = (string) $actual === $expected;
				}
				break;

			case 'in_taxonomy':
				$taxonomy  = isset( $visibility['taxonomy'] ) ? sanitize_key( (string) $visibility['taxonomy'] ) : '';
				$term_slug = isset( $visibility['termSlug'] ) ? sanitize_text_field( (string) $visibility['termSlug'] ) : '';
				if ( '' !== $taxonomy && '' !== $term_slug ) {
					$should_render = has_term( is_numeric( $term_slug ) ? absint( $term_slug ) : $term_slug, $taxonomy, $post_id );
				}
				break;
		}

		/**
		 * Filters whether a block inside a GridMaster card should be rendered for the current post.
		 *
		 * @param bool   $should_render Computed visibility boolean.
		 * @param array  $parsed_block  Parsed block structure.
		 * @param int    $post_id       Current loop post ID.
		 * @param string $post_type     Current loop post type.
		 * @param int    $grid_id       Grid ID.
		 */
		return (bool) apply_filters( 'gridmaster_should_render_card_block', $should_render, $parsed_block, $post_id, $post_type, $grid_id );
	}

	/**
	 * Recursively prunes hidden blocks and aligns innerContent slots before WP_Block instantiation.
	 *
	 * @param array  $parsed_block Parsed block array.
	 * @param int    $post_id      Post ID.
	 * @param string $post_type    Post Type.
	 * @param int    $grid_id      Grid ID.
	 * @return array|null Pruned block array or null if hidden.
	 */
	private static function prune_conditional_blocks( $parsed_block, $post_id, $post_type, $grid_id, $field_context = array() ) {
		if ( ! self::should_render_card_block( $parsed_block, $post_id, $post_type, $grid_id, $field_context ) ) {
			return null;
		}

		if ( empty( $parsed_block['innerBlocks'] ) || ! is_array( $parsed_block['innerBlocks'] ) ) {
			return $parsed_block;
		}

		if ( ! empty( $parsed_block['innerContent'] ) && is_array( $parsed_block['innerContent'] ) ) {
			$new_inner_blocks  = array();
			$new_inner_content = array();
			$block_idx         = 0;

			foreach ( $parsed_block['innerContent'] as $chunk ) {
				if ( null === $chunk ) {
					if ( isset( $parsed_block['innerBlocks'][ $block_idx ] ) ) {
						$pruned_child = self::prune_conditional_blocks( $parsed_block['innerBlocks'][ $block_idx ], $post_id, $post_type, $grid_id, $field_context );
						if ( null !== $pruned_child ) {
							$new_inner_blocks[]  = $pruned_child;
							$new_inner_content[] = null;
						}
					}
					++$block_idx;
				} else {
					$new_inner_content[] = $chunk;
				}
			}

			$parsed_block['innerBlocks']  = $new_inner_blocks;
			$parsed_block['innerContent'] = $new_inner_content;
		} else {
			$filtered = array();
			foreach ( $parsed_block['innerBlocks'] as $child ) {
				$pruned_child = self::prune_conditional_blocks( $child, $post_id, $post_type, $grid_id, $field_context );
				if ( null !== $pruned_child ) {
					$filtered[] = $pruned_child;
				}
			}
			$parsed_block['innerBlocks'] = $filtered;
		}

		return $parsed_block;
	}

	/**
	 * Compiles layout configuration into CSS custom properties.
	 *
	 * @param array $layout Layout config array.
	 * @return string CSS string.
	 */
	public static function compile_css_vars( $layout = array() ) {
		$cols = isset( $layout['columns'] ) ? $layout['columns'] : array();
		$xs   = isset( $cols['xs'] ) ? absint( $cols['xs'] ) : 1;
		$sm   = isset( $cols['sm'] ) ? absint( $cols['sm'] ) : 2;
		$md   = isset( $cols['md'] ) ? absint( $cols['md'] ) : 3;
		$lg   = isset( $cols['lg'] ) ? absint( $cols['lg'] ) : 3;
		$xl   = isset( $cols['xl'] ) ? absint( $cols['xl'] ) : 3;

		$col_gap = isset( $layout['col_gap'] ) && '' !== $layout['col_gap'] ? absint( $layout['col_gap'] ) : 30;
		$row_gap = isset( $layout['row_gap'] ) && '' !== $layout['row_gap'] ? absint( $layout['row_gap'] ) : 30;

		$slider_slides = isset( $layout['slider']['slides_to_show'] ) ? $layout['slider']['slides_to_show'] : $cols;
		$s_xs   = isset( $slider_slides['xs'] ) ? absint( $slider_slides['xs'] ) : $xs;
		$s_sm   = isset( $slider_slides['sm'] ) ? absint( $slider_slides['sm'] ) : $sm;
		$s_md   = isset( $slider_slides['md'] ) ? absint( $slider_slides['md'] ) : $md;
		$s_lg   = isset( $slider_slides['lg'] ) ? absint( $slider_slides['lg'] ) : $lg;
		$s_xl   = isset( $slider_slides['xl'] ) ? absint( $slider_slides['xl'] ) : $xl;

		$reels_cfg       = ! empty( $layout['reels'] ) ? $layout['reels'] : array();
		$nav_bg          = ! empty( $reels_cfg['nav_bg'] ) ? $reels_cfg['nav_bg'] : 'rgba(20, 20, 20, 0.75)';
		$nav_color       = ! empty( $reels_cfg['nav_color'] ) ? $reels_cfg['nav_color'] : '#ffffff';
		$nav_hover_bg    = ! empty( $reels_cfg['nav_hover_bg'] ) ? $reels_cfg['nav_hover_bg'] : 'rgba(30, 30, 30, 0.95)';
		$nav_hover_color = ! empty( $reels_cfg['nav_hover_color'] ) ? $reels_cfg['nav_hover_color'] : '#ffffff';
		$nav_size        = ! empty( $reels_cfg['nav_size'] ) ? absint( $reels_cfg['nav_size'] ) : 48;
		$sidebar_width   = ! empty( $layout['sidebar_width'] ) ? max( 180, min( 480, absint( $layout['sidebar_width'] ) ) ) : 280;

		return sprintf(
			'--gm-cols-xs:%d;--gm-cols-sm:%d;--gm-cols-md:%d;--gm-cols-lg:%d;--gm-cols-xl:%d;--gm-slides-xs:%d;--gm-slides-sm:%d;--gm-slides-md:%d;--gm-slides-lg:%d;--gm-slides-xl:%d;--gm-col-gap:%dpx;--gm-row-gap:%dpx;--gm-sidebar-width:%dpx;--gm-reels-btn-bg:%s;--gm-reels-btn-color:%s;--gm-reels-btn-hover-bg:%s;--gm-reels-btn-hover-color:%s;--gm-reels-btn-size:%dpx;',
			$xs,
			$sm,
			$md,
			$lg,
			$xl,
			$s_xs,
			$s_sm,
			$s_md,
			$s_lg,
			$s_xl,
			$col_gap,
			$row_gap,
			$sidebar_width,
			esc_attr( $nav_bg ),
			esc_attr( $nav_color ),
			esc_attr( $nav_hover_bg ),
			esc_attr( $nav_hover_color ),
			$nav_size
		);
	}

	/**
	 * Renders scoped custom CSS and safe custom JavaScript for the grid.
	 *
	 * @param array $config Grid config.
	 * @param int   $grid_id Grid ID.
	 * @param bool  $is_preview Whether rendering in live preview mode.
	 * @return string HTML output (<style> and <script>).
	 */
	public static function render_custom_code( $config, $grid_id, $is_preview = false, $instance_id = '' ) {
		$instance_id = $instance_id ? $instance_id : 'gm-grid-' . $grid_id;
		$custom_code = ! empty( $config['custom_code'] ) && is_array( $config['custom_code'] ) ? $config['custom_code'] : array();
		$custom_css  = ! empty( $custom_code['css'] ) ? $custom_code['css'] : ( ! empty( $config['custom_css'] ) ? $config['custom_css'] : '' );
		$custom_js   = ! empty( $custom_code['js'] ) ? $custom_code['js'] : ( ! empty( $config['custom_js'] ) ? $config['custom_js'] : '' );

		$output = '';

		// 1. Process Custom CSS
		if ( ! empty( $custom_css ) && is_string( $custom_css ) ) {
			// Strip rogue <style> tags if user entered them
			$clean_css = preg_replace( '/<\/?style[^>]*>/i', '', $custom_css );

			// Determine selector prefix for {{GRID}} or {{GRID_ID}}
			$scope_selector = '#' . $instance_id;
			if ( $is_preview || 0 === (int) $grid_id ) {
				$scope_selector = '#' . $instance_id . ', [data-preview-mode="1"]';
			}

			$compiled_css = str_replace( array( '{{GRID}}', '{{GRID_ID}}', '{{grid}}' ), $scope_selector, $clean_css );

			$output .= sprintf(
				'<style class="gm-grid-custom-css" data-grid-id="%1$s">%2$s</style>',
				esc_attr( $grid_id ),
				$compiled_css
			);
		}

		// 2. Process Custom JS
		if ( ! empty( $custom_js ) && is_string( $custom_js ) ) {
			// Strip rogue <script> tags if user entered them
			$clean_js = preg_replace( '/<\/?script[^>]*>/i', '', $custom_js );

			$safe_id = esc_js( $grid_id );
			$int_id  = (int) $grid_id;

			$output .= sprintf(
				'<script class="gm-grid-custom-js" data-grid-id="%1$s">
(function() {
	function gmInitCustom_%2$s() {
		var grid = document.getElementById(%5$s);
		if (!grid) return;
		try {
			(function(gridEl, gridId) {
%3$s
			})(grid, %4$d);
		} catch (err) {
			if (window.console && console.error) {
				console.error("[GridMaster Grid #%4$d Custom Script Error]:", err);
			}
		}
	}
	if (document.readyState === "loading") {
		document.addEventListener("DOMContentLoaded", gmInitCustom_%2$s);
	} else {
		gmInitCustom_%2$s();
	}
	document.addEventListener("gridmaster_loaded_posts", function(e) {
		if (e.detail && (e.detail.gridId === %4$d || String(e.detail.gridId) === "%2$s")) {
			gmInitCustom_%2$s();
		}
	});
})();
</script>',
				esc_attr( $grid_id ),
				$safe_id,
				$clean_js,
				$int_id,
				wp_json_encode( $instance_id, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT )
			);
		}

		return $output;
	}

	/**
	 * Registers frontend scripts and stylesheets early so builders/widgets can declare dependency.
	 */
	public static function register_assets() {
		$js_path  = GRIDMASTER_PATH . '/assets/js/frontend-v2.js';
		$css_path = GRIDMASTER_PATH . '/assets/css/frontend-v2.css';
		$js_ver   = defined( 'WP_DEBUG' ) && WP_DEBUG ? time() : ( file_exists( $js_path ) ? GRIDMASTER_VERSION . '.' . filemtime( $js_path ) : GRIDMASTER_VERSION );
		$css_ver  = defined( 'WP_DEBUG' ) && WP_DEBUG ? time() : ( file_exists( $css_path ) ? GRIDMASTER_VERSION . '.' . filemtime( $css_path ) : GRIDMASTER_VERSION );

		if ( ! wp_script_is( 'gridmaster-frontend-v2', 'registered' ) ) {
			wp_register_script(
				'gridmaster-frontend-v2',
				GRIDMASTER_ASSETS . 'js/frontend-v2.js',
				array(),
				$js_ver,
				true
			);

			wp_localize_script(
				'gridmaster-frontend-v2',
				'gridmasterV2',
				array(
					'restUrl'   => esc_url_raw( rest_url( 'gridmaster/v2/' ) ),
					'nonce'     => wp_create_nonce( 'wp_rest' ),
					'errorText' => __( 'Could not load posts. Please retry.', 'ajax-filter-posts' ),
					'retryText' => __( 'Retry', 'ajax-filter-posts' ),
					'countsUnavailableText' => __( 'Some filter counts are unavailable. You can still filter results.', 'ajax-filter-posts' ),
					/* translators: %d: Number of visible grid items. */
					'showingItemText' => __( 'Showing %d item.', 'ajax-filter-posts' ),
					/* translators: %d: Number of visible grid items. */
					'showingItemsText' => __( 'Showing %d items.', 'ajax-filter-posts' ),
					'noResultsText' => __( 'No posts found matching your filters.', 'ajax-filter-posts' ),
				)
			);
		}

		if ( ! wp_style_is( 'gridmaster-frontend-v2', 'registered' ) ) {
			wp_register_style(
				'gridmaster-frontend-v2',
				GRIDMASTER_ASSETS . 'css/frontend-v2.css',
				array( 'dashicons' ),
				$css_ver
			);
		}
	}

	/**
	 * Enqueues frontend scripts and stylesheets.
	 */
	public static function enqueue_assets() {
		self::register_assets();

		wp_enqueue_script( 'gridmaster-frontend-v2' );
		wp_enqueue_style( 'gridmaster-frontend-v2' );
	}
}
