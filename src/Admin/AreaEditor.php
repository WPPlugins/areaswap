<?php
/**
 * The edit screen of one widget area.
 *
 * @package AreaSwap
 */

namespace AreaSwap\Admin;

use AreaSwap\AreaType;
use AreaSwap\Conditions;
use AreaSwap\Registrar;

defined( 'ABSPATH' ) || exit;

/**
 * Area edit screen: boxes, saving and the entry search.
 */
final class AreaEditor {

	const NONCE = 'areaswap_area_nonce';

	/**
	 * Hooks the edit screen.
	 */
	public static function hook() {
		add_action( 'add_meta_boxes_' . AreaType::NAME, array( self::class, 'add_boxes' ) );
		add_action( 'save_post_' . AreaType::NAME, array( self::class, 'save' ) );
		add_filter( 'enter_title_here', array( self::class, 'title_placeholder' ), 10, 2 );
		add_filter( 'post_updated_messages', array( self::class, 'messages' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		add_action( 'wp_ajax_areaswap_search_entries', array( self::class, 'search_entries' ) );
	}

	/**
	 * Placeholder of the title field.
	 *
	 * @param string   $placeholder Default placeholder.
	 * @param \WP_Post $post        Post being edited.
	 * @return string
	 */
	public static function title_placeholder( $placeholder, $post ) {
		return AreaType::NAME === $post->post_type ? __( 'Widget area name', 'areaswap' ) : $placeholder;
	}

	/**
	 * Messages after saving an area.
	 *
	 * @param array $messages Messages by post type.
	 * @return array
	 */
	public static function messages( $messages ) {
		$saved                      = __( 'Widget area saved.', 'areaswap' );
		$messages[ AreaType::NAME ] = array(
			1  => $saved,
			4  => $saved,
			6  => $saved,
			7  => $saved,
			8  => $saved,
			9  => $saved,
			10 => __( 'Widget area draft saved.', 'areaswap' ),
		);
		return $messages;
	}

	/**
	 * Adds the boxes.
	 */
	public static function add_boxes() {
		add_meta_box( 'areaswap-replaces', __( 'Replaces', 'areaswap' ), array( self::class, 'box_replaces' ), AreaType::NAME, 'normal', 'high' );
		add_meta_box( 'areaswap-shows-on', __( 'Shows on', 'areaswap' ), array( self::class, 'box_shows_on' ), AreaType::NAME, 'normal', 'high' );
		add_meta_box( 'areaswap-priority', __( 'Priority', 'areaswap' ), array( self::class, 'box_priority' ), AreaType::NAME, 'side' );
		add_meta_box( 'areaswap-description', __( 'Description', 'areaswap' ), array( self::class, 'box_description' ), AreaType::NAME, 'normal' );
	}

	/**
	 * The "Replaces" box.
	 *
	 * @param \WP_Post $post Area.
	 */
	public static function box_replaces( $post ) {
		wp_nonce_field( 'areaswap_save_area', self::NONCE );

		$current = (string) get_post_meta( $post->ID, AreaType::META_REPLACES, true );
		$areas   = Registrar::theme_areas();

		if ( ! $areas && '' === $current ) {
			echo '<p>' . esc_html__( 'Your theme has no widget areas.', 'areaswap' ) . '</p>';
			return;
		}
		?>
		<p>
			<label for="areaswap-replaces-field"><?php esc_html_e( 'Theme widget area', 'areaswap' ); ?></label><br>
			<select id="areaswap-replaces-field" name="areaswap_replaces">
				<option value=""><?php esc_html_e( 'Choose a theme widget area', 'areaswap' ); ?></option>
				<?php foreach ( $areas as $id => $area ) : ?>
					<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $current, (string) $id ); ?>><?php echo esc_html( $area['name'] ); ?></option>
				<?php endforeach; ?>
				<?php if ( '' !== $current && ! isset( $areas[ $current ] ) ) : ?>
					<option value="<?php echo esc_attr( $current ); ?>" selected>
						<?php
						/* translators: %s: ID of a widget area the current theme does not have. */
						echo esc_html( sprintf( __( '%s (not in the current theme)', 'areaswap' ), $current ) );
						?>
					</option>
				<?php endif; ?>
			</select>
		</p>
		<p class="description"><?php esc_html_e( "On the pages you tick under Shows on, this area's widgets show instead of the theme area's widgets.", 'areaswap' ); ?></p>
		<?php if ( '' === $current && 'auto-draft' !== $post->post_status ) : ?>
			<p class="description"><strong><?php esc_html_e( 'This area does not replace any theme area yet, so it shows nowhere.', 'areaswap' ); ?></strong></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * The "Shows on" box.
	 *
	 * @param \WP_Post $post Area.
	 */
	public static function box_shows_on( $post ) {
		$selected = AreaType::conditions( $post->ID );
		$chosen   = array_flip( $selected );
		$groups   = Catalog::groups( $selected );
		?>
		<p>
			<label class="screen-reader-text" for="areaswap-filter"><?php esc_html_e( 'Filter the list', 'areaswap' ); ?></label>
			<input type="search" id="areaswap-filter" class="regular-text" placeholder="<?php esc_attr_e( 'Filter the list', 'areaswap' ); ?>">
		</p>
		<input type="hidden" name="areaswap_conditions_sent" value="1">
		<div class="areaswap-groups">
		<?php foreach ( $groups as $key => $group ) : ?>
			<?php
			$ticked = count( array_intersect_key( $group['items'], $chosen ) );
			$open   = $ticked > 0 || 'special' === $key;
			?>
			<details class="areaswap-group" data-group="<?php echo esc_attr( $key ); ?>" <?php echo $open ? 'open' : ''; ?>>
				<summary>
					<?php echo esc_html( $group['label'] ); ?>
					<?php if ( $ticked ) : ?>
						<span class="areaswap-count">(<?php echo esc_html( number_format_i18n( $ticked ) ); ?>)</span>
					<?php endif; ?>
				</summary>
				<?php if ( ! empty( $group['search'] ) ) : ?>
					<p class="areaswap-entry-search">
						<label class="screen-reader-text" for="areaswap-entry-search"><?php esc_html_e( 'Find a post, page or product', 'areaswap' ); ?></label>
						<input type="search" id="areaswap-entry-search" class="regular-text" placeholder="<?php esc_attr_e( 'Find a post, page or product', 'areaswap' ); ?>" autocomplete="off">
						<span class="areaswap-entry-results" aria-live="polite"></span>
					</p>
				<?php endif; ?>
				<?php if ( ! empty( $group['note'] ) ) : ?>
					<p class="description areaswap-note"><?php echo esc_html( $group['note'] ); ?></p>
				<?php endif; ?>
				<ul class="areaswap-items">
					<?php foreach ( $group['items'] as $token => $item ) : ?>
						<li style="<?php echo esc_attr( $item['depth'] ? 'margin-left:' . ( 18 * (int) $item['depth'] ) . 'px' : '' ); ?>">
							<label>
								<input type="checkbox" name="areaswap_conditions[]" value="<?php echo esc_attr( $token ); ?>" <?php checked( isset( $chosen[ $token ] ) ); ?>>
								<?php echo esc_html( $item['label'] ); ?>
							</label>
						</li>
					<?php endforeach; ?>
				</ul>
			</details>
		<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * The "Priority" box.
	 *
	 * @param \WP_Post $post Area.
	 */
	public static function box_priority( $post ) {
		?>
		<p>
			<label for="areaswap-priority-field"><?php esc_html_e( 'Priority', 'areaswap' ); ?></label>
			<input type="number" id="areaswap-priority-field" name="menu_order" value="<?php echo esc_attr( (string) (int) $post->menu_order ); ?>" step="1" class="small-text">
		</p>
		<p class="description"><?php esc_html_e( 'When two areas replace the same theme area on one page, the higher number wins. With equal numbers, the newest area wins.', 'areaswap' ); ?></p>
		<?php
	}

	/**
	 * The "Description" box. WordPress saves the field as the post excerpt.
	 *
	 * @param \WP_Post $post Area.
	 */
	public static function box_description( $post ) {
		?>
		<label class="screen-reader-text" for="excerpt"><?php esc_html_e( 'Description', 'areaswap' ); ?></label>
		<textarea rows="2" cols="40" name="excerpt" id="excerpt" class="large-text"><?php echo esc_textarea( $post->post_excerpt ); ?></textarea>
		<p class="description"><?php esc_html_e( "Shown under the area's name in Appearance > Widgets.", 'areaswap' ); ?></p>
		<?php
	}

	/**
	 * Saves the boxes.
	 *
	 * @param int $post_id Area ID.
	 */
	public static function save( $post_id ) {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), 'areaswap_save_area' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		if ( isset( $_POST['post_ID'] ) && (int) $_POST['post_ID'] !== (int) $post_id ) {
			return;
		}

		if ( isset( $_POST['areaswap_replaces'] ) ) {
			$replaces = sanitize_text_field( wp_unslash( $_POST['areaswap_replaces'] ) );
			update_post_meta( $post_id, AreaType::META_REPLACES, $replaces );
		}

		if ( isset( $_POST['areaswap_conditions_sent'] ) ) {
			$raw = isset( $_POST['areaswap_conditions'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['areaswap_conditions'] ) ) : array();
			update_post_meta( $post_id, AreaType::META_CONDITIONS, Conditions::clean( $raw ) );
		}

		if ( '' === (string) get_post_meta( $post_id, AreaType::META_SIDEBAR_ID, true ) ) {
			update_post_meta( $post_id, AreaType::META_SIDEBAR_ID, AreaType::default_sidebar_id( $post_id ) );
		}
	}

	/**
	 * Finds entries for the "Specific entries" list.
	 */
	public static function search_entries() {
		check_ajax_referer( 'areaswap_search', 'nonce' );
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_send_json_error( null, 403 );
		}

		$term = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
		if ( strlen( $term ) < 2 ) {
			wp_send_json_success( array() );
		}

		$query = new \WP_Query(
			array(
				's'                      => $term,
				'post_type'              => array_keys( Catalog::post_types() ),
				'post_status'            => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page'         => 20,
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		$found = array();
		foreach ( $query->posts as $found_post ) {
			$tokens = array( 'post-' . $found_post->ID );
			if ( is_post_type_hierarchical( $found_post->post_type ) ) {
				$tokens[] = 'postwc-' . $found_post->ID;
			}
			foreach ( $tokens as $token ) {
				$found[] = array(
					'token' => $token,
					'label' => Catalog::label( $token ),
				);
			}
		}
		wp_send_json_success( $found );
	}

	/**
	 * Loads the screen's script and styles on the area screens only.
	 *
	 * @param string $hook_suffix Admin page.
	 */
	public static function assets( $hook_suffix ) {
		$screen = get_current_screen();
		$ours   = $screen && ( AreaType::NAME === $screen->post_type || false !== strpos( (string) $hook_suffix, 'areaswap' ) );
		if ( $ours ) {
			self::enqueue();
		}
	}

	/**
	 * Loads the script and styles. Also used by the Tools > Import route.
	 */
	public static function enqueue() {
		wp_enqueue_style( 'areaswap-admin', plugins_url( 'assets/admin.css', AREASWAP_FILE ), array(), AREASWAP_VERSION );
		wp_enqueue_script( 'areaswap-admin', plugins_url( 'assets/admin.js', AREASWAP_FILE ), array(), AREASWAP_VERSION, true );
		wp_localize_script(
			'areaswap-admin',
			'areaswapAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'areaswap_search' ),
				'none'    => __( 'Nothing found.', 'areaswap' ),
				'added'   => __( 'Added to the list below. Save the area to keep it.', 'areaswap' ),
			)
		);
	}
}
