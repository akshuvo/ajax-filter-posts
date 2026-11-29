<?php
namespace GridMaster\Facets\Handlers;

use GridMaster\Facets\Facet_Handler_Interface;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Category / Taxonomy Button Tabs Filter Handler.
 */
class Taxonomy_Tabs implements Facet_Handler_Interface {

	public static function get_label() {
		return __( 'Taxonomy Tabs / Buttons', 'ajax-filter-posts' );
	}

	public static function render( $facet, $grid_id, $runtime_params = array(), $is_preview = false ) {
		$taxonomy     = ! empty( $facet['taxonomy'] ) ? sanitize_key( $facet['taxonomy'] ) : 'category';
		$heading      = ! empty( $facet['heading'] ) ? sanitize_text_field( $facet['heading'] ) : '';
		$show_all     = ! isset( $facet['show_all'] ) || (bool) $facet['show_all'];
		$all_label    = ! empty( $facet['all_label'] ) ? sanitize_text_field( $facet['all_label'] ) : __( 'All', 'ajax-filter-posts' );
		$style        = ! empty( $facet['style'] ) ? sanitize_key( $facet['style'] ) : 'tabs';
		$multi_select = ! empty( $facet['multi_select'] );

		$term_args = array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => true,
		);
		if ( ! empty( $facet['exclude_terms'] ) && is_array( $facet['exclude_terms'] ) ) {
			$term_args['exclude'] = array_values( array_filter( array_map( 'absint', $facet['exclude_terms'] ) ) );
		}
		if ( ! empty( $facet['include_terms'] ) && is_array( $facet['include_terms'] ) ) {
			$term_args['include'] = array_values( array_filter( array_map( 'absint', $facet['include_terms'] ) ) );
		}

		$terms = \GridMaster\Facets\Term_Options::get( $facet, $runtime_params, $term_args );
		if ( is_wp_error( $terms ) ) {
			return '<p class="gm-facet-options-notice" role="status">' . esc_html( $terms->get_error_message() ) . '</p>';
		}

		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			return '';
		}

		$active_terms = ! empty( $runtime_params['facets'][ $taxonomy ] ) ? (array) $runtime_params['facets'][ $taxonomy ] : array();
		$is_all_active = empty( $active_terms ) || in_array( 'all', $active_terms, true ) || in_array( 0, $active_terms, true );

		$extra_classes = '';
		if ( 'chips_scroll' === $style ) {
			$extra_classes = ' gm-facet-chips gm-chips-scroll';
		} elseif ( 'chips' === $style ) {
			$extra_classes = ' gm-facet-chips';
		}

		ob_start();
		?>
		<div class="gm-facet gm-facet-tabs<?php echo esc_attr( $extra_classes ); ?>" data-taxonomy="<?php echo esc_attr( $taxonomy ); ?>" data-multi-select="<?php echo $multi_select ? '1' : '0'; ?>">
			<?php if ( $heading ) : ?>
				<h4 class="gm-facet-title"><?php echo esc_html( $heading ); ?></h4>
			<?php endif; ?>
			<div class="gm-tabs-list" role="tablist">
				<?php if ( $show_all ) : ?>
					<button type="button" class="gm-filter-btn<?php echo $is_all_active ? ' gm-active' : ''; ?>" data-term-id="0" role="tab" aria-selected="<?php echo $is_all_active ? 'true' : 'false'; ?>">
						<?php echo esc_html( $all_label ); ?>
					</button>
				<?php endif; ?>
				<?php foreach ( $terms as $term ) :
					$is_active = in_array( $term->term_id, $active_terms, false );
					?>
					<button type="button" class="gm-filter-btn<?php echo $is_active ? ' gm-active' : ''; ?>" data-term-id="<?php echo esc_attr( $term->term_id ); ?>" role="tab" aria-selected="<?php echo $is_active ? 'true' : 'false'; ?>">
						<?php echo esc_html( $term->name ); ?>
					</button>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}
