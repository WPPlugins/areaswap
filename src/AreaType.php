<?php
/**
 * The widget area post type and its fields.
 *
 * @package AreaSwap
 */

namespace AreaSwap;

defined( 'ABSPATH' ) || exit;

/**
 * Widget area post type.
 */
final class AreaType {

	const NAME = 'areaswap_area';

	/** Theme widget area this area replaces. */
	const META_REPLACES = '_areaswap_replaces';

	/** List of condition tokens. */
	const META_CONDITIONS = '_areaswap_conditions';

	/** ID the area is registered with as a widget area. */
	const META_SIDEBAR_ID = '_areaswap_sidebar_id';

	/** Where an imported area came from, for example "woosidebars:12". */
	const META_SOURCE = '_areaswap_source';

	/** WPML language of an imported area, empty for all languages. */
	const META_LANGUAGE = '_areaswap_language';

	/**
	 * Registers the post type.
	 */
	public static function register() {
		$cap = 'edit_theme_options';

		// While WooSidebars is active its menu item is also called "Widget Areas".
		$menu = Plugin::woosidebars_active() ? __( 'Widget Areas (AreaSwap)', 'areaswap' ) : __( 'Widget Areas', 'areaswap' );

		register_post_type(
			self::NAME,
			array(
				'labels'              => array(
					'name'               => __( 'Widget Areas', 'areaswap' ),
					'singular_name'      => __( 'Widget Area', 'areaswap' ),
					'add_new'            => __( 'Add New Widget Area', 'areaswap' ),
					'add_new_item'       => __( 'Add New Widget Area', 'areaswap' ),
					'edit_item'          => __( 'Edit Widget Area', 'areaswap' ),
					'new_item'           => __( 'New Widget Area', 'areaswap' ),
					'search_items'       => __( 'Search Widget Areas', 'areaswap' ),
					'not_found'          => __( 'No widget areas yet. Add your first one.', 'areaswap' ),
					'not_found_in_trash' => __( 'No widget areas in the Trash.', 'areaswap' ),
					'all_items'          => $menu,
					'menu_name'          => $menu,
					'item_published'     => __( 'Widget area saved.', 'areaswap' ),
					'item_updated'       => __( 'Widget area saved.', 'areaswap' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => 'themes.php',
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'show_in_rest'        => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'hierarchical'        => false,
				'delete_with_user'    => false,
				'supports'            => array( 'title' ),
				'map_meta_cap'        => false,
				'capabilities'        => array(
					'edit_post'              => $cap,
					'read_post'              => $cap,
					'delete_post'            => $cap,
					'edit_posts'             => $cap,
					'edit_others_posts'      => $cap,
					'delete_posts'           => $cap,
					'publish_posts'          => $cap,
					'read_private_posts'     => $cap,
					'read'                   => $cap,
					'delete_private_posts'   => $cap,
					'delete_published_posts' => $cap,
					'delete_others_posts'    => $cap,
					'edit_private_posts'     => $cap,
					'edit_published_posts'   => $cap,
					'create_posts'           => $cap,
				),
			)
		);
	}

	/**
	 * The widget area ID an area is registered with.
	 *
	 * @param int $post_id Area post ID.
	 * @return string
	 */
	public static function sidebar_id( $post_id ) {
		$id = (string) get_post_meta( $post_id, self::META_SIDEBAR_ID, true );
		return '' !== $id ? $id : self::default_sidebar_id( $post_id );
	}

	/**
	 * The widget area ID for an area made in this plugin.
	 *
	 * @param int $post_id Area post ID.
	 * @return string
	 */
	public static function default_sidebar_id( $post_id ) {
		return 'areaswap-area-' . (int) $post_id;
	}

	/**
	 * The condition tokens saved on an area.
	 *
	 * @param int $post_id Area post ID.
	 * @return string[]
	 */
	public static function conditions( $post_id ) {
		$tokens = get_post_meta( $post_id, self::META_CONDITIONS, true );
		return is_array( $tokens ) ? Conditions::clean( $tokens ) : array();
	}
}
