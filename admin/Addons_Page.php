<?php
namespace GridMaster;

use GridMaster\Integrations\Addons;

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Native POST form: no frontend settings payload, remote calls or activation side effects. */
class Addons_Page {
	public function __construct() {
		add_action( 'admin_post_gridmaster_save_addons', array( $this, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	public function assets( $hook ) {
		if ( 'gridmaster_page_gridmaster-addons' === $hook ) {
			wp_enqueue_style( 'gridmaster-addons', GRIDMASTER_URL . '/admin/assets/addons.css', array(), GRIDMASTER_VERSION );
		}
	}

	/** Validate the entire submitted set before performing a single option write. */
	public static function validate( $input ) {
		if ( ! is_array( $input ) || count( $input ) > count( Addons::catalog() ) || array_diff( array_keys( $input ), array_keys( Addons::catalog() ) ) ) { return false; }
		foreach ( $input as $value ) { if ( '1' !== $value ) { return false; } }
		return array_fill_keys( array_keys( $input ), true );
	}

	public function save() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You cannot manage GridMaster addons.', 'ajax-filter-posts' ), '', array( 'response' => 403 ) ); }
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { wp_die( esc_html__( 'Submit the addon settings form to make changes.', 'ajax-filter-posts' ), '', array( 'response' => 405 ) ); }
		if ( ! isset( $_REQUEST['_wpnonce'] ) || ! is_string( $_REQUEST['_wpnonce'] ) || strlen( $_REQUEST['_wpnonce'] ) > 64 ) { wp_die( esc_html__( 'Security check failed. Reload the page and try again.', 'ajax-filter-posts' ), '', array( 'response' => 403 ) ); }
		check_admin_referer( 'gridmaster_save_addons' );
		$enabled = self::validate( isset( $_POST['gm_addons'] ) ? wp_unslash( $_POST['gm_addons'] ) : array() );
		if ( false === $enabled ) { wp_die( esc_html__( 'Invalid addon selection. Reload the page and try again.', 'ajax-filter-posts' ), '', array( 'response' => 400 ) ); }
		$previous = get_option( Addons::OPTION, null );
		if ( null !== $previous && ( ! is_array( $previous ) || 1 !== ( $previous['schema_version'] ?? null ) || ! is_array( $previous['addons'] ?? null ) ) ) {
			wp_die( esc_html__( 'The addon settings format is unavailable. Restore a compatible GridMaster version before saving.', 'ajax-filter-posts' ), '', array( 'response' => 409 ) );
		}
		// Preserve unknown future addon keys on a downgrade; they never enable code here.
		$settings = is_array( $previous ) ? $previous : array( 'schema_version' => 1, 'addons' => array() );
		foreach ( Addons::catalog() as $id => $addon ) { $settings['addons'][ $id ] = isset( $enabled[ $id ] ); }
		update_option( Addons::OPTION, $settings, false );
		if ( get_option( Addons::OPTION ) !== $settings ) { wp_die( esc_html__( 'Addon settings could not be saved. Please retry.', 'ajax-filter-posts' ), '', array( 'response' => 500 ) ); }
		wp_safe_redirect( admin_url( 'admin.php?page=gridmaster-addons&saved=1' ) );
		exit;
	}

	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		$settings = get_option( Addons::OPTION, null );
		$editable = null === $settings || ( is_array( $settings ) && 1 === ( $settings['schema_version'] ?? null ) && is_array( $settings['addons'] ?? null ) );
		?>
		<div class="wrap gm-addons-page">
			<h1><?php esc_html_e( 'GridMaster Addons', 'ajax-filter-posts' ); ?></h1>
			<p class="gm-addons-intro"><?php esc_html_e( 'Enable the integrations you use. Disabled integrations do not register their blocks, filters or native query modules.', 'ajax-filter-posts' ); ?></p>
			<?php if ( defined( 'GRIDMASTER_PRO_VERSION' ) && ! defined( 'GridMasterProPlugin::ADDONS_API' ) ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'Update GridMaster Pro to apply addon switches to all premium modules. Older Pro versions may still load their integration code.', 'ajax-filter-posts' ); ?></p></div>
			<?php endif; ?>
			<?php if ( isset( $_GET['saved'] ) && '1' === $_GET['saved'] ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success" role="status"><p><?php esc_html_e( 'Addon settings saved. Changes apply to new requests.', 'ajax-filter-posts' ); ?></p></div>
			<?php endif; ?>
			<div class="notice notice-info inline"><p><?php esc_html_e( 'Existing sites keep their previous integrations until you change these settings. Disabling retains saved grids, but grids that need the integration become unavailable. Re-enable it to restore them. Reload open editors and purge any page cache after changing addons.', 'ajax-filter-posts' ); ?></p></div>
			<?php if ( ! $editable ) : ?><div class="notice notice-error inline"><p><?php esc_html_e( 'The addon settings format is unavailable. Restore a compatible GridMaster version before saving.', 'ajax-filter-posts' ); ?></p></div><?php endif; ?>
			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
				<input type="hidden" name="action" value="gridmaster_save_addons">
				<?php wp_nonce_field( 'gridmaster_save_addons' ); ?>
				<div class="gm-addons-cards">
				<?php foreach ( Addons::catalog() as $id => $addon ) : ?>
					<div class="gm-addon-card">
						<h2><?php echo esc_html( $addon['label'] ); ?></h2>
						<p id="gm-addon-description-<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $addon['description'] ); ?></p>
						<?php if ( isset( $addon['source'] ) ) :
							$source = \GridMaster\Sources\Source_Registry::get( $addon['source'] );
							$message = ! is_wp_error( $source ) && $source['available'] ? __( 'Ready. Advanced fields and filters require Pro.', 'ajax-filter-posts' ) : ( ! is_wp_error( $source ) ? $source['message'] : __( 'The provider is unavailable.', 'ajax-filter-posts' ) ); ?>
							<p class="gm-addon-status"><?php echo esc_html( $message ); ?></p>
						<?php else : ?>
							<p class="gm-addon-status"><?php esc_html_e( 'Loads when enabled and the matching builder is available.', 'ajax-filter-posts' ); ?></p>
						<?php endif; ?>
						<label class="gm-addon-toggle"><input type="checkbox" name="gm_addons[<?php echo esc_attr( $id ); ?>]" value="1" <?php disabled( ! $editable ); ?> <?php checked( Addons::enabled( $id ) ); ?> aria-describedby="gm-addon-description-<?php echo esc_attr( $id ); ?>"> <?php /* translators: %s: integration name. */ echo esc_html( sprintf( __( 'Enable %s', 'ajax-filter-posts' ), $addon['label'] ) ); ?></label>
					</div>
				<?php endforeach; ?>
				</div>
				<?php submit_button( __( 'Save addon settings', 'ajax-filter-posts' ), 'primary', 'submit', true, $editable ? array() : array( 'disabled' => 'disabled' ) ); ?>
			</form>
			<p class="description"><?php esc_html_e( 'WordPress grids, shortcodes, shared custom fields, multilingual context and content privacy checks remain part of the core. These switches control GridMaster integrations and do not activate or deactivate other plugins.', 'ajax-filter-posts' ); ?></p>
		</div>
		<?php
	}
}
