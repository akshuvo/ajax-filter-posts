<?php
namespace GridMaster\Facets\Handlers;

use GridMaster\Facets\Facet_Handler_Interface;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Dropdown Select Filter Handler.
 */
class Taxonomy_Dropdown implements Facet_Handler_Interface {

	public static function get_label() {
		return __( 'Taxonomy Dropdown', 'ajax-filter-posts' );
	}

	public static function render( $facet, $grid_id, $runtime_params = array(), $is_preview = false ) {
		$taxonomy  = ! empty( $facet['taxonomy'] ) ? sanitize_key( $facet['taxonomy'] ) : 'category';
		$heading   = ! empty( $facet['heading'] ) ? sanitize_text_field( $facet['heading'] ) : '';
		$all_label = ! empty( $facet['all_label'] ) ? sanitize_text_field( $facet['all_label'] ) : __( 'All Categories', 'ajax-filter-posts' );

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
		$active_id    = ! empty( $active_terms[0] ) ? absint( $active_terms[0] ) : 0;
		$input_id = wp_unique_id( 'gm-dropdown-' . $grid_id . '-' . $taxonomy . '-' );

		ob_start();
		?>
		<div class="gm-facet gm-facet-dropdown" data-taxonomy="<?php echo esc_attr( $taxonomy ); ?>">
			<?php if ( $heading ) : ?>
				<label class="gm-facet-title" for="<?php echo esc_attr( $input_id ); ?>"><?php echo esc_html( $heading ); ?></label>
			<?php endif; ?>
			<select class="gm-filter-select" id="<?php echo esc_attr( $input_id ); ?>" data-taxonomy="<?php echo esc_attr( $taxonomy ); ?>">
				<option value="0"><?php echo esc_html( $all_label ); ?></option>
				<?php foreach ( $terms as $term ) : ?>
					<option value="<?php echo esc_attr( $term->term_id ); ?>" <?php selected( $active_id, $term->term_id ); ?>>
						<?php echo esc_html( $term->name ); ?> (<?php echo esc_html( $term->count ); ?>)
					</option>
				<?php endforeach; ?>
			</select>
		</div>
		<?php
		return ob_get_clean();
	}
}
