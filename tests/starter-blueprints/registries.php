<?php
/**
 * Offline registry snapshot for verify-starter-blueprints.js; no database or services.
 */
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', __DIR__ . '/../../' );
define( 'GRIDMASTER_ASSETS', '' );
define( 'GRIDMASTER_VERSION', 'test' );

$blueprint_blocks  = array();
$blueprint_actions = array();
function add_action( $hook, $callback, ...$unused ) {
	$GLOBALS['blueprint_actions'][ $hook ][] = $callback;
}
function do_action( $hook, ...$args ) {
	foreach ( $GLOBALS['blueprint_actions'][ $hook ] ?? array() as $callback ) {
		$callback( ...$args );
	}
}
function add_filter( ...$unused ) {}
function add_shortcode( ...$unused ) {}
function wp_register_script( ...$unused ) {}
function wp_register_style( ...$unused ) {}
function __( $text, ...$unused ) { return $text; }
function sanitize_key( $key ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) ); }
function plugins_url( ...$unused ) { return 'https://example.test/plugins'; }
function plugin_basename( $file ) { return basename( $file ); }
function trailingslashit( $value ) { return rtrim( $value, '/' ) . '/'; }
function is_admin() { return false; }
function register_block_type( $name, $args ) {
	$GLOBALS['blueprint_blocks'][ $name ] = $args['attributes'] ?? array();
}
class WP_Block_Type_Registry {
	public static function get_instance() { return new self(); }
	public function is_registered( $name ) { return isset( $GLOBALS['blueprint_blocks'][ $name ] ); }
}

$free = dirname( __DIR__, 2 );
require $free . '/inc/Blocks.php';
require $free . '/inc/Facets/Facet_Handler_Interface.php';
require $free . '/inc/Facets/Filter_Registry.php';
foreach ( glob( $free . '/inc/Facets/Handlers/*.php' ) as $handler ) {
	require $handler;
}

if ( ! empty( $argv[1] ) ) {
	$pro = $argv[1];
	// Bootstrap only defines constants/hooks; plugins_loaded and init are never fired.
	require $pro . '/gridmaster.php';
	require $pro . '/inc/Blocks/Pro_Blocks.php';
	new \GridMasterPro\Blocks\Pro_Blocks();
	foreach ( glob( $pro . '/inc/Facets/*.php' ) as $handler ) {
		require $handler;
	}
	add_action( 'gridmaster_register_facets', array( GridMasterProPlugin(), 'register_pro_facets' ) );
}

( new \GridMaster\Blocks() )->register_blocks();
$facets = array();
foreach ( \GridMaster\Facets\Filter_Registry::get_handlers() as $type => $handler ) {
	$method = new ReflectionMethod( $handler, 'render' );
	$source = implode( '', array_slice( file( $method->getFileName() ), $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1 ) );
	preg_match_all( '/\$facet\[\s*\x27([^\x27]+)\x27\s*\]/', $source, $matches );
	$facets[ $type ] = array_values( array_unique( $matches[1] ) );
}
echo json_encode( array( 'blocks' => $blueprint_blocks, 'facets' => $facets ), JSON_THROW_ON_ERROR );
