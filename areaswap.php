<?php
/**
 * Plugin Name:       AreaSwap: Sidebars by Page, Category and Product
 * Description:       Show different widgets on different pages: make extra widget areas and choose where each one replaces the theme's own. Moves a WooSidebars setup over in one click.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            guruburu
 * Author URI:        https://profiles.wordpress.org/guruburu/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       areaswap
 * Domain Path:       /languages
 * WC tested up to:   11.3
 *
 * @package AreaSwap
 */

defined( 'ABSPATH' ) || exit;

define( 'AREASWAP_VERSION', '1.0.0' );
define( 'AREASWAP_FILE', __FILE__ );
define( 'AREASWAP_DIR', __DIR__ . '/' );

spl_autoload_register(
	static function ( $class_name ) {
		if ( 0 !== strpos( $class_name, 'AreaSwap\\' ) ) {
			return;
		}
		$relative = str_replace( '\\', '/', substr( $class_name, strlen( 'AreaSwap\\' ) ) );
		$file     = AREASWAP_DIR . 'src/' . $relative . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

register_activation_hook( __FILE__, array( 'AreaSwap\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'AreaSwap\\Plugin', 'deactivate' ) );

AreaSwap\Plugin::boot();
