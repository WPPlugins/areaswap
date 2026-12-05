<?php
/**
 * Wires the plugin into WordPress.
 *
 * @package AreaSwap
 */

namespace AreaSwap;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin bootstrap.
 */
final class Plugin {

	/**
	 * Hooks everything up once.
	 */
	public static function boot() {
		static $booted = false;
		if ( $booted ) {
			return;
		}
		$booted = true;

		add_action( 'init', array( AreaType::class, 'register' ) );
		add_action( 'widgets_init', array( Registrar::class, 'register_areas' ), 20 );
		add_action( 'template_redirect', array( Swapper::class, 'start' ) );

		add_action( 'save_post_' . AreaType::NAME, array( Rules::class, 'rebuild' ), 99 );
		add_action( 'deleted_post', array( self::class, 'maybe_rebuild' ), 10, 2 );
		add_action( 'trashed_post', array( self::class, 'maybe_rebuild' ) );
		add_action( 'untrashed_post', array( self::class, 'maybe_rebuild' ) );
		add_action( 'transition_post_status', array( self::class, 'on_status_change' ), 10, 3 );
		foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $meta_hook ) {
			add_action( $meta_hook, array( self::class, 'on_meta_change' ), 10, 3 );
		}

		add_action(
			'before_woocommerce_init',
			static function () {
				if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
					\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', AREASWAP_FILE, true );
					\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', AREASWAP_FILE, true );
				}
			}
		);

		if ( is_admin() ) {
			Admin\AreaEditor::hook();
			Admin\AreaList::hook();
			Admin\ImportPage::hook();
			Admin\Notices::hook();
		}
	}

	/**
	 * Builds the saved rules and puts back widgets parked at deactivation.
	 */
	public static function activate() {
		Rules::rebuild();
		WidgetParking::restore( wp_list_pluck( Rules::all(), 'sidebar' ) );
	}

	/**
	 * Parks the widgets of the areas that stop being registered, so WordPress
	 * cannot merge them into a theme widget area while AreaSwap is off.
	 */
	public static function deactivate() {
		WidgetParking::park( WidgetParking::own_registered_ids() );
	}

	/**
	 * Rebuilds the rules once, at the end of the request, when an area's
	 * fields change outside its edit screen (an import file, WP-CLI).
	 *
	 * @param int|int[] $meta_ids  Meta ID or IDs.
	 * @param int       $object_id Post ID.
	 * @param string    $meta_key  Meta key.
	 */
	public static function on_meta_change( $meta_ids, $object_id, $meta_key ) {
		unset( $meta_ids );
		if ( 0 !== strpos( (string) $meta_key, '_areaswap_' ) || AreaType::NAME !== get_post_type( $object_id ) ) {
			return;
		}
		if ( ! has_action( 'shutdown', array( Rules::class, 'rebuild' ) ) ) {
			add_action( 'shutdown', array( Rules::class, 'rebuild' ) );
		}
	}

	/**
	 * Rebuilds the rules when one of our areas is trashed, restored or deleted.
	 *
	 * @param int           $post_id Post ID.
	 * @param \WP_Post|null $post    Post, when WordPress passes it.
	 */
	public static function maybe_rebuild( $post_id, $post = null ) {
		$type = $post instanceof \WP_Post ? $post->post_type : get_post_type( $post_id );
		if ( AreaType::NAME === $type ) {
			Rules::rebuild();
		}
	}

	/**
	 * Rebuilds the rules when an area is published or unpublished outside the edit screen.
	 *
	 * @param string   $new_status New status.
	 * @param string   $old_status Old status.
	 * @param \WP_Post $post       Post.
	 */
	public static function on_status_change( $new_status, $old_status, $post ) {
		if ( $new_status !== $old_status && AreaType::NAME === $post->post_type ) {
			Rules::rebuild();
		}
	}

	/**
	 * Whether WooSidebars is running on this request.
	 *
	 * @return bool
	 */
	public static function woosidebars_active() {
		/**
		 * Filters whether WooSidebars counts as active.
		 *
		 * While it is active it keeps serving the areas it made, so the
		 * imported copies of those areas are left to it.
		 *
		 * @param bool $active Whether the WooSidebars class is loaded.
		 */
		return (bool) apply_filters( 'areaswap_woosidebars_active', class_exists( 'Woo_Sidebars', false ) );
	}
}
