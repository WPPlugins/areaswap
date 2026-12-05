<?php
/**
 * The list of widget areas, and the links on the Plugins screen.
 *
 * @package AreaSwap
 */

namespace AreaSwap\Admin;

use AreaSwap\AreaType;
use AreaSwap\Registrar;

defined( 'ABSPATH' ) || exit;

/**
 * Area list screen.
 */
final class AreaList {

	/**
	 * Hooks the list screen.
	 */
	public static function hook() {
		add_filter( 'manage_' . AreaType::NAME . '_posts_columns', array( self::class, 'columns' ) );
		add_action( 'manage_' . AreaType::NAME . '_posts_custom_column', array( self::class, 'column' ), 10, 2 );
		add_action( 'pre_get_posts', array( self::class, 'order' ) );
		add_action( 'load-edit.php', array( self::class, 'empty_list_text' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( AREASWAP_FILE ), array( self::class, 'plugin_links' ) );
	}

	/**
	 * Column headings.
	 *
	 * @param array $columns Default columns.
	 * @return array
	 */
	public static function columns( $columns ) {
		$date = isset( $columns['date'] ) ? $columns['date'] : null;
		unset( $columns['date'] );

		$columns['areaswap_replaces'] = __( 'Replaces', 'areaswap' );
		$columns['areaswap_shows_on'] = __( 'Shows on', 'areaswap' );
		$columns['areaswap_priority'] = __( 'Priority', 'areaswap' );
		$columns['areaswap_widgets']  = __( 'Widgets', 'areaswap' );
		if ( null !== $date ) {
			$columns['date'] = $date;
		}
		return $columns;
	}

	/**
	 * Column content.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Area ID.
	 */
	public static function column( $column, $post_id ) {
		switch ( $column ) {
			case 'areaswap_replaces':
				$replaces = (string) get_post_meta( $post_id, AreaType::META_REPLACES, true );
				if ( '' === $replaces ) {
					echo esc_html__( 'Not set', 'areaswap' );
					break;
				}
				$areas = Registrar::theme_areas();
				echo esc_html( isset( $areas[ $replaces ] ) ? $areas[ $replaces ]['name'] : $replaces );
				break;

			case 'areaswap_shows_on':
				$tokens = AreaType::conditions( $post_id );
				if ( ! $tokens ) {
					echo esc_html__( 'Nowhere yet', 'areaswap' );
					break;
				}
				$labels = array_map( array( Catalog::class, 'label' ), array_slice( $tokens, 0, 3 ) );
				$text   = implode( ', ', $labels );
				if ( count( $tokens ) > 3 ) {
					/* translators: 1: the first rules, comma separated, 2: how many more rules there are. */
					$text = sprintf( __( '%1$s and %2$d more', 'areaswap' ), $text, count( $tokens ) - 3 );
				}
				echo esc_html( $text );
				break;

			case 'areaswap_priority':
				echo esc_html( number_format_i18n( (int) get_post_field( 'menu_order', $post_id ) ) );
				break;

			case 'areaswap_widgets':
				$widgets = get_option( 'sidebars_widgets', array() );
				$id      = AreaType::sidebar_id( $post_id );
				$count   = isset( $widgets[ $id ] ) && is_array( $widgets[ $id ] ) ? count( $widgets[ $id ] ) : 0;
				echo esc_html( number_format_i18n( $count ) );
				break;
		}
	}

	/**
	 * Points to the import in the empty list, only on sites with WooSidebars data.
	 */
	public static function empty_list_text() {
		$screen = get_current_screen();
		$type   = get_post_type_object( AreaType::NAME );
		if ( ! $screen || AreaType::NAME !== $screen->post_type || ! $type || ! \AreaSwap\Importer::has_source() ) {
			return;
		}
		$type->labels->not_found = __( 'No widget areas yet. Add one, or import your areas from WooSidebars.', 'areaswap' );
	}

	/**
	 * Lists areas in the order they win: priority, then newest.
	 *
	 * @param \WP_Query $query Admin list query.
	 */
	public static function order( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || AreaType::NAME !== $query->get( 'post_type' ) || $query->get( 'orderby' ) ) {
			return;
		}
		$query->set(
			'orderby',
			array(
				'menu_order' => 'DESC',
				'date'       => 'DESC',
			)
		);
	}

	/**
	 * Links on the Plugins screen.
	 *
	 * @param array $links Default links.
	 * @return array
	 */
	public static function plugin_links( $links ) {
		$own = array(
			'<a href="' . esc_url( admin_url( 'edit.php?post_type=' . AreaType::NAME ) ) . '">' . esc_html__( 'Widget Areas', 'areaswap' ) . '</a>',
			'<a href="' . esc_url( ImportPage::url() . '#areaswap-settings' ) . '">' . esc_html__( 'Settings', 'areaswap' ) . '</a>',
		);
		return array_merge( $own, $links );
	}
}
