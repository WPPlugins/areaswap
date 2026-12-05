<?php
/**
 * The import screen (Appearance > Import Widget Areas) with the plugin's settings.
 *
 * @package AreaSwap
 */

namespace AreaSwap\Admin;

use AreaSwap\AreaType;
use AreaSwap\Importer;
use AreaSwap\Plugin;
use AreaSwap\Registrar;

defined( 'ABSPATH' ) || exit;

/**
 * Import screen and settings.
 */
final class ImportPage {

	const SLUG = 'areaswap-import';

	const SETTINGS = 'areaswap_settings';

	/**
	 * Hooks the screen.
	 */
	public static function hook() {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_init', array( self::class, 'register_setting' ) );
		add_action( 'admin_init', array( self::class, 'register_importer' ) );
		add_action( 'admin_post_areaswap_import', array( self::class, 'handle_import' ) );
		add_action( 'admin_post_areaswap_undo', array( self::class, 'handle_undo' ) );
		add_action( 'load-importer-areaswap-woosidebars', array( AreaEditor::class, 'enqueue' ) );
		add_filter( 'option_page_capability_' . self::SETTINGS, array( self::class, 'settings_capability' ) );
	}

	/**
	 * Lets everyone who can manage widget areas save the settings.
	 *
	 * @return string
	 */
	public static function settings_capability() {
		return 'edit_theme_options';
	}

	/**
	 * URL of the screen.
	 *
	 * @return string
	 */
	public static function url() {
		return admin_url( 'themes.php?page=' . self::SLUG );
	}

	/**
	 * Adds the screen under Appearance.
	 */
	public static function menu() {
		add_theme_page(
			__( 'Import from WooSidebars', 'areaswap' ),
			__( 'Import Widget Areas', 'areaswap' ),
			'edit_theme_options',
			self::SLUG,
			array( self::class, 'render' )
		);
	}

	/**
	 * Registers the settings.
	 */
	public static function register_setting() {
		register_setting(
			self::SETTINGS,
			self::SETTINGS,
			array(
				'type'              => 'object',
				'sanitize_callback' => array( self::class, 'sanitize_settings' ),
				'default'           => array( 'delete_data' => false ),
			)
		);
	}

	/**
	 * Sanitizes the settings.
	 *
	 * @param mixed $value Submitted value.
	 * @return array
	 */
	public static function sanitize_settings( $value ) {
		return array( 'delete_data' => is_array( $value ) && ! empty( $value['delete_data'] ) );
	}

	/**
	 * Lists the move in Tools > Import too.
	 */
	public static function register_importer() {
		if ( function_exists( 'register_importer' ) ) {
			register_importer(
				'areaswap-woosidebars',
				__( 'WooSidebars widget areas', 'areaswap' ),
				__( 'Move your WooSidebars widget areas and their rules to AreaSwap.', 'areaswap' ),
				array( self::class, 'render' )
			);
		}
	}

	/**
	 * Runs the import.
	 */
	public static function handle_import() {
		check_admin_referer( 'areaswap_import' );
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'areaswap' ), 403 );
		}
		$counts = Importer::import();
		if ( $counts['locked'] ) {
			self::flash( 'warning', __( 'An import is already running. Reload this page in a minute.', 'areaswap' ) );
			wp_safe_redirect( self::url() );
			exit;
		}
		self::flash(
			'success',
			/* translators: %d: number of widget areas. */
			sprintf( __( 'Widget areas imported: %d. Your widgets stay where they are. You can deactivate WooSidebars now.', 'areaswap' ), $counts['imported'] )
		);
		wp_safe_redirect( self::url() );
		exit;
	}

	/**
	 * Undoes the import.
	 */
	public static function handle_undo() {
		check_admin_referer( 'areaswap_undo' );
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'areaswap' ), 403 );
		}
		$removed = Importer::undo();
		self::flash(
			'success',
			/* translators: %d: number of widget areas. */
			sprintf( __( 'Import undone. Widget areas removed: %d.', 'areaswap' ), $removed )
		);
		wp_safe_redirect( self::url() );
		exit;
	}

	/**
	 * Keeps one message for the next screen this user sees.
	 *
	 * @param string $type    success, warning or error.
	 * @param string $message Message.
	 */
	private static function flash( $type, $message ) {
		set_transient(
			'areaswap_flash_' . get_current_user_id(),
			array(
				'type'    => $type,
				'message' => $message,
			),
			MINUTE_IN_SECONDS
		);
	}

	/**
	 * Prints and forgets the kept message.
	 */
	private static function print_flash() {
		$key   = 'areaswap_flash_' . get_current_user_id();
		$flash = get_transient( $key );
		if ( ! is_array( $flash ) ) {
			return;
		}
		delete_transient( $key );
		printf(
			'<div class="notice notice-%1$s"><p>%2$s</p></div>',
			esc_attr( in_array( $flash['type'], array( 'success', 'warning', 'error' ), true ) ? $flash['type'] : 'info' ),
			esc_html( $flash['message'] )
		);
	}

	/**
	 * The screen.
	 */
	public static function render() {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		$scan  = Importer::scan();
		$areas = Registrar::theme_areas();
		?>
		<div class="wrap areaswap-import">
			<h1><?php esc_html_e( 'Import from WooSidebars', 'areaswap' ); ?></h1>
			<?php settings_errors(); ?>
			<?php self::print_flash(); ?>

			<?php if ( ! $scan['areas'] ) : ?>
				<p><?php esc_html_e( 'No WooSidebars widget areas found on this site.', 'areaswap' ); ?></p>
			<?php else : ?>
				<p><?php esc_html_e( 'This list comes from a scan of your WooSidebars widget areas. The scan changes nothing.', 'areaswap' ); ?></p>
				<p>
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: number of widget areas, 2: number of widgets. */
							__( 'Widget areas found: %1$d. Widgets in them: %2$d.', 'areaswap' ),
							count( $scan['areas'] ),
							$scan['widgets']
						)
					);
					?>
				</p>

				<?php if ( Plugin::woosidebars_active() && $scan['imported'] ) : ?>
					<div class="notice notice-info inline"><p><?php esc_html_e( 'WooSidebars is still active, so it keeps showing these areas for now. Deactivate it when you are ready.', 'areaswap' ); ?></p></div>
				<?php endif; ?>

				<table class="widefat striped areaswap-scan">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Widget area', 'areaswap' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Replaces', 'areaswap' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Rules', 'areaswap' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Widgets', 'areaswap' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Status', 'areaswap' ); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ( $scan['areas'] as $area ) : ?>
						<tr>
							<td>
								<?php echo esc_html( '' !== $area['name'] ? $area['name'] : __( '(no title)', 'areaswap' ) ); ?>
								<?php if ( 'publish' !== $area['post_status'] ) : ?>
									<br><span class="description"><?php esc_html_e( 'Not published in WooSidebars, so it shows nowhere.', 'areaswap' ); ?></span>
								<?php endif; ?>
							</td>
							<td>
								<?php
								if ( '' === $area['replaces'] ) {
									esc_html_e( 'Not set', 'areaswap' );
								} else {
									echo esc_html( isset( $areas[ $area['replaces'] ] ) ? $areas[ $area['replaces'] ]['name'] : $area['replaces'] );
								}
								if ( $area['replaces_missing'] ) {
									echo '<br><span class="description">' . esc_html__( 'It replaces a widget area the current theme does not have, so it will not show with this theme.', 'areaswap' ) . '</span>';
								}
								?>
							</td>
							<td>
								<?php
								echo esc_html( implode( ', ', array_map( array( Catalog::class, 'label' ), $area['conditions'] ) ) );
								if ( $area['unreadable'] ) {
									echo '<br><span class="description">' . esc_html(
										sprintf(
											/* translators: %s: rules exactly as WooSidebars saved them. */
											__( 'These rules cannot be read and are left out: %s.', 'areaswap' ),
											implode( ', ', $area['unreadable'] )
										)
									) . '</span>';
								}
								if ( $area['newly_applied'] ) {
									echo '<br><span class="description">' . esc_html(
										sprintf(
											/* translators: %s: page names, for example "Cart page, Checkout page". */
											__( 'WooSidebars never applied these rules, so this area will now also show on: %s.', 'areaswap' ),
											implode( ', ', array_map( array( Catalog::class, 'label' ), $area['newly_applied'] ) )
										)
									) . '</span>';
								}
								?>
							</td>
							<td><?php echo esc_html( number_format_i18n( $area['widgets'] ) ); ?></td>
							<td>
								<?php
								if ( 'imported' === $area['status'] ) {
									echo '<a href="' . esc_url( (string) get_edit_post_link( $area['imported_id'] ) ) . '">' . esc_html__( 'Already imported', 'areaswap' ) . '</a>';
								} elseif ( 0 === $area['widgets'] && 'publish' === $area['post_status'] ) {
									esc_html_e( 'Ready, but empty', 'areaswap' );
								} else {
									esc_html_e( 'Ready', 'areaswap' );
								}
								?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>

				<?php if ( $scan['ready'] ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="areaswap-action">
						<input type="hidden" name="action" value="areaswap_import">
						<?php wp_nonce_field( 'areaswap_import' ); ?>
						<p><?php esc_html_e( "WooSidebars' own data is never changed or deleted.", 'areaswap' ); ?></p>
						<?php
						/* translators: %d: number of widget areas. */
						submit_button( sprintf( __( 'Import widget areas (%d)', 'areaswap' ), $scan['ready'] ), 'primary', 'submit', false );
						?>
					</form>
				<?php endif; ?>

				<?php if ( $scan['imported'] ) : ?>
					<?php
					$confirm = sprintf(
						/* translators: %d: number of widget areas. */
						__( "Remove the widget areas made by the import (%d)? WooSidebars' data is not touched.", 'areaswap' ),
						$scan['imported']
					);
					if ( ! Plugin::woosidebars_active() ) {
						$confirm .= ' ' . __( 'WooSidebars is not active, so the widgets in these areas move to Inactive Widgets.', 'areaswap' );
					}
					?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="areaswap-action" data-areaswap-confirm="<?php echo esc_attr( $confirm ); ?>">
						<input type="hidden" name="action" value="areaswap_undo">
						<?php wp_nonce_field( 'areaswap_undo' ); ?>
						<?php submit_button( __( 'Undo the import', 'areaswap' ), 'secondary', 'submit', false ); ?>
					</form>
				<?php endif; ?>
			<?php endif; ?>

			<h2 id="areaswap-settings"><?php esc_html_e( 'Settings', 'areaswap' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
				<?php settings_fields( self::SETTINGS ); ?>
				<?php $settings = get_option( self::SETTINGS, array() ); ?>
				<p>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( self::SETTINGS ); ?>[delete_data]" value="1" <?php checked( is_array( $settings ) && ! empty( $settings['delete_data'] ) ); ?>>
						<?php esc_html_e( 'When the plugin is deleted, also delete its widget areas and settings', 'areaswap' ); ?>
					</label>
				</p>
				<p class="description"><?php esc_html_e( 'The widgets in those areas then move to Inactive Widgets. Widget areas still used by WooSidebars keep their widgets.', 'areaswap' ); ?></p>
				<?php submit_button( __( 'Save settings', 'areaswap' ) ); ?>
			</form>

			<p><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . AreaType::NAME ) ); ?>"><?php esc_html_e( 'Go to Widget Areas', 'areaswap' ); ?></a></p>
		</div>
		<?php
	}
}
