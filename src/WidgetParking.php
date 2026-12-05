<?php
/**
 * Keeps widgets safe while their widget area is not registered.
 *
 * When a widget area stops being registered, the next visit to the Widgets
 * screen or the Customizer lets WordPress map its widgets by name: an area
 * whose ID contains "sidebar", "footer", "header" and similar words gets
 * merged into a live theme area and shows on every page. Before AreaSwap
 * unregisters areas, it moves their widgets to Inactive Widgets itself and
 * remembers where they were, so they can go back.
 *
 * @package AreaSwap
 */

namespace AreaSwap;

defined( 'ABSPATH' ) || exit;

/**
 * Parks and restores widgets.
 */
final class WidgetParking {

	const OPTION = 'areaswap_parked_widgets';

	/**
	 * Moves the widgets of these widget areas to Inactive Widgets.
	 *
	 * @param string[] $sidebar_ids Widget area IDs.
	 * @return int How many widgets were moved.
	 */
	public static function park( array $sidebar_ids ) {
		$widgets = get_option( 'sidebars_widgets', array() );
		if ( ! is_array( $widgets ) ) {
			return 0;
		}
		$parked   = self::parked();
		$inactive = isset( $widgets['wp_inactive_widgets'] ) && is_array( $widgets['wp_inactive_widgets'] ) ? $widgets['wp_inactive_widgets'] : array();
		$moved    = 0;
		$changed  = false;

		foreach ( $sidebar_ids as $id ) {
			if ( 'wp_inactive_widgets' === $id || ! isset( $widgets[ $id ] ) || ! is_array( $widgets[ $id ] ) ) {
				continue;
			}
			if ( $widgets[ $id ] ) {
				$parked[ $id ] = array_values( $widgets[ $id ] );
				$inactive      = array_merge( $inactive, $widgets[ $id ] );
				$moved        += count( $widgets[ $id ] );
			}
			unset( $widgets[ $id ] );
			$changed = true;
		}

		if ( $changed ) {
			$widgets['wp_inactive_widgets'] = array_values( array_unique( $inactive ) );
			update_option( 'sidebars_widgets', $widgets );
			update_option( self::OPTION, $parked, false );
		}
		return $moved;
	}

	/**
	 * Puts parked widgets back into their widget areas, when they are still
	 * in Inactive Widgets and the area has no widgets of its own by now.
	 *
	 * @param string[] $sidebar_ids Widget area IDs.
	 * @return int How many widgets went back.
	 */
	public static function restore( array $sidebar_ids ) {
		$parked = self::parked();
		if ( ! $parked ) {
			return 0;
		}
		$widgets = get_option( 'sidebars_widgets', array() );
		if ( ! is_array( $widgets ) ) {
			return 0;
		}
		$inactive = isset( $widgets['wp_inactive_widgets'] ) && is_array( $widgets['wp_inactive_widgets'] ) ? $widgets['wp_inactive_widgets'] : array();
		$restored = 0;
		$changed  = false;

		foreach ( $sidebar_ids as $id ) {
			if ( ! isset( $parked[ $id ] ) ) {
				continue;
			}
			if ( empty( $widgets[ $id ] ) ) {
				$back = array_values( array_intersect( $parked[ $id ], $inactive ) );
				if ( $back ) {
					$widgets[ $id ] = $back;
					$inactive       = array_values( array_diff( $inactive, $back ) );
					$restored      += count( $back );
				}
			}
			unset( $parked[ $id ] );
			$changed = true;
		}

		if ( $changed ) {
			$widgets['wp_inactive_widgets'] = $inactive;
			update_option( 'sidebars_widgets', $widgets );
			update_option( self::OPTION, $parked, false );
		}
		return $restored;
	}

	/**
	 * Widget IDs parked per widget area.
	 *
	 * @return array<string, string[]>
	 */
	public static function parked() {
		$parked = get_option( self::OPTION, array() );
		return is_array( $parked ) ? $parked : array();
	}

	/**
	 * Widget area IDs of the published areas that AreaSwap alone registers:
	 * while WooSidebars is active it registers the imported ones itself.
	 *
	 * @return string[]
	 */
	public static function own_registered_ids() {
		$ids = array();
		foreach ( Rules::all() as $rule ) {
			if ( Plugin::woosidebars_active() && 0 === strpos( $rule['source'], Importer::SOURCE_PREFIX ) ) {
				continue;
			}
			$ids[] = $rule['sidebar'];
		}
		return $ids;
	}
}
