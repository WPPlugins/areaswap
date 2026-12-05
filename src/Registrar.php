<?php
/**
 * Registers each published area as a widget area.
 *
 * @package AreaSwap
 */

namespace AreaSwap;

defined( 'ABSPATH' ) || exit;

/**
 * Widget area registration.
 */
final class Registrar {

	/**
	 * Registers the published areas. Runs after the theme registered its own.
	 */
	public static function register_areas() {
		foreach ( Rules::all() as $rule ) {
			// Never overwrite a widget area someone else registered with the
			// same ID: the theme's own markup would be lost. While WooSidebars
			// is active it has registered the imported areas already.
			if ( is_registered_sidebar( $rule['sidebar'] ) ) {
				continue;
			}
			$args = array(
				'id'          => $rule['sidebar'],
				'name'        => '' !== $rule['name'] ? $rule['name'] : $rule['sidebar'],
				'description' => $rule['description'],
			);

			/**
			 * Filters the arguments one area is registered with.
			 *
			 * @param array $args Arguments for register_sidebar().
			 * @param array $rule The area's saved rule.
			 */
			register_sidebar( apply_filters( 'areaswap_area_args', $args, $rule ) );
		}
	}

	/**
	 * Widget area IDs that belong to this plugin.
	 *
	 * @return string[]
	 */
	public static function own_ids() {
		return wp_list_pluck( Rules::all(), 'sidebar' );
	}

	/**
	 * The theme's widget areas (and any other plugin's), without this plugin's own.
	 *
	 * @return array<string, array> Registered widget areas by ID.
	 */
	public static function theme_areas() {
		global $wp_registered_sidebars;

		$own   = array_flip( self::own_ids() );
		$areas = array();
		foreach ( (array) $wp_registered_sidebars as $id => $area ) {
			if ( isset( $own[ $id ] ) || 0 === strpos( (string) $id, 'areaswap-area-' ) ) {
				continue;
			}
			$areas[ $id ] = $area;
		}
		return $areas;
	}
}
