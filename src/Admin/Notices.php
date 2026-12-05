<?php
/**
 * Admin notices: WooSidebars data found, and themes without widget areas.
 *
 * @package AreaSwap
 */

namespace AreaSwap\Admin;

use AreaSwap\AreaType;
use AreaSwap\Importer;
use AreaSwap\Registrar;

defined( 'ABSPATH' ) || exit;

/**
 * Admin notices.
 */
final class Notices {

	const DISMISSED = 'areaswap_import_notice_dismissed';

	/**
	 * Hooks the notices.
	 */
	public static function hook() {
		add_action( 'admin_notices', array( self::class, 'render' ) );
		add_action( 'admin_post_areaswap_dismiss', array( self::class, 'dismiss' ) );
		add_action( 'wp_ajax_areaswap_dismiss', array( self::class, 'dismiss_ajax' ) );
	}

	/**
	 * Prints the notices on the screens where they help.
	 */
	public static function render() {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		$ours = AreaType::NAME === $screen->post_type || false !== strpos( (string) $screen->id, ImportPage::SLUG );

		if ( $ours && ! Registrar::theme_areas() && wp_is_block_theme() ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Your theme is a block theme and has no widget areas, so AreaSwap has nothing to replace. It works with classic themes.', 'areaswap' ) . '</p></div>';
		}

		$where = $ours || in_array( $screen->id, array( 'plugins', 'dashboard', 'widgets' ), true );
		if ( ! $where || false !== strpos( (string) $screen->id, ImportPage::SLUG ) || get_user_meta( get_current_user_id(), self::DISMISSED, true ) ) {
			return;
		}

		$ready = Importer::ready_count();
		if ( ! $ready ) {
			return;
		}

		$dismiss = add_query_arg(
			array(
				'action'   => 'areaswap_dismiss',
				'_wpnonce' => wp_create_nonce( 'areaswap_dismiss' ),
			),
			admin_url( 'admin-post.php' )
		);
		printf(
			'<div class="notice notice-info is-dismissible areaswap-import-notice" data-ajax-url="%6$s" data-nonce="%7$s"><p>%2$s <a href="%3$s">%4$s</a> <a href="%1$s" class="areaswap-hide">%5$s</a></p></div>',
			esc_url( $dismiss ),
			esc_html(
				sprintf(
					/* translators: %d: number of widget areas. */
					__( 'AreaSwap found widget areas from WooSidebars (%d).', 'areaswap' ),
					$ready
				)
			),
			esc_url( ImportPage::url() ),
			esc_html__( 'Import them', 'areaswap' ),
			esc_html__( 'Hide this notice', 'areaswap' ),
			esc_url( admin_url( 'admin-ajax.php' ) ),
			esc_attr( wp_create_nonce( 'areaswap_dismiss' ) )
		);
		// The close button saves the choice too, on every screen the notice shows on.
		wp_print_inline_script_tag( 'document.addEventListener("click",function(e){var b=e.target.closest(".areaswap-import-notice .notice-dismiss");if(!b){return;}var n=b.closest(".areaswap-import-notice"),d=new FormData();d.append("action","areaswap_dismiss");d.append("_ajax_nonce",n.getAttribute("data-nonce"));fetch(n.getAttribute("data-ajax-url"),{method:"POST",body:d,credentials:"same-origin"});});' );
	}

	/**
	 * Hides the WooSidebars notice for this user, from the notice's close button.
	 */
	public static function dismiss_ajax() {
		check_ajax_referer( 'areaswap_dismiss' );
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		update_user_meta( get_current_user_id(), self::DISMISSED, 1 );
		wp_send_json_success();
	}

	/**
	 * Hides the WooSidebars notice for this user.
	 */
	public static function dismiss() {
		check_admin_referer( 'areaswap_dismiss' );
		if ( current_user_can( 'edit_theme_options' ) ) {
			update_user_meta( get_current_user_id(), self::DISMISSED, 1 );
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}
}
