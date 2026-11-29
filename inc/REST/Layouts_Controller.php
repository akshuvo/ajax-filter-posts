<?php
namespace GridMaster\REST;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Card definitions are management documents, including published definitions. */
class Layouts_Controller extends \WP_REST_Posts_Controller {
	public function get_items_permissions_check( $request ) {
		return $this->management_permissions_check();
	}

	public function get_item_permissions_check( $request ) {
		return $this->management_permissions_check();
	}

	public function create_item_permissions_check( $request ) {
		return $this->management_permissions_check();
	}

	public function update_item_permissions_check( $request ) {
		return $this->management_permissions_check();
	}

	public function delete_item_permissions_check( $request ) {
		return $this->management_permissions_check();
	}

	private function management_permissions_check() {
		return current_user_can( 'manage_options' ) ? true : new \WP_Error(
			'gridmaster_layout_forbidden',
			__( 'You cannot manage grid layouts.', 'ajax-filter-posts' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}
}
