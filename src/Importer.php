<?php
/**
 * Moves WooSidebars widget areas over: scan, import, undo.
 *
 * WooSidebars' own posts and meta are only read, never changed.
 *
 * @package AreaSwap
 */

namespace AreaSwap;

defined( 'ABSPATH' ) || exit;

/**
 * WooSidebars importer.
 */
final class Importer {

	/** WooSidebars' post type. */
	const SOURCE_TYPE = 'sidebar';

	/** Prefix of the source marker on imported areas. */
	const SOURCE_PREFIX = 'woosidebars:';

	/** Option with the last import's counts. */
	const LOG_OPTION = 'areaswap_import_log';

	/** Option that marks an import in progress. */
	const LOCK_OPTION = 'areaswap_import_lock';

	/** Transient with how many WooSidebars areas are not imported yet. */
	const READY_TRANSIENT = 'areaswap_ready_count';

	/** Conditions WooSidebars stored but never applied (it checked them only on shop pages). */
	const NEWLY_APPLIED = array( 'wc-cart', 'wc-checkout', 'wc-account' );

	/**
	 * Reads every WooSidebars area and says what an import would do. Writes nothing.
	 *
	 * @return array{areas: array<int, array>, ready: int, imported: int, widgets: int}
	 */
	public static function scan() {
		$imported = self::imported_map();
		$widgets  = get_option( 'sidebars_widgets', array() );
		$widgets  = is_array( $widgets ) ? $widgets : array();
		$theme    = self::theme_area_ids();

		$result = array(
			'areas'    => array(),
			'ready'    => 0,
			'imported' => 0,
			'widgets'  => 0,
		);

		foreach ( self::source_posts() as $post ) {
			$replaces   = (string) get_post_meta( $post->ID, '_sidebar_to_replace', true );
			$raw        = array_map( 'strval', (array) get_post_meta( $post->ID, '_condition', false ) );
			$conditions = Conditions::clean( $raw );
			$count      = isset( $widgets[ $post->post_name ] ) && is_array( $widgets[ $post->post_name ] ) ? count( $widgets[ $post->post_name ] ) : 0;

			if ( isset( $imported[ $post->ID ] ) ) {
				$status = 'imported';
				++$result['imported'];
			} else {
				$status = 'ready';
				++$result['ready'];
			}
			$result['widgets'] += $count;

			$result['areas'][] = array(
				'source_id'        => (int) $post->ID,
				'name'             => $post->post_title,
				'sidebar'          => $post->post_name,
				'status'           => $status,
				'post_status'      => $post->post_status,
				'replaces'         => $replaces,
				'replaces_missing' => '' !== $replaces && ! isset( $theme[ $replaces ] ),
				'conditions'       => $conditions,
				'unreadable'       => array_values( array_diff( array_map( 'trim', $raw ), $conditions ) ),
				'newly_applied'    => array_values( array_intersect( self::NEWLY_APPLIED, $conditions ) ),
				'widgets'          => $count,
				'imported_id'      => isset( $imported[ $post->ID ] ) ? $imported[ $post->ID ] : 0,
			);
		}

		return $result;
	}

	/**
	 * Imports every WooSidebars area not imported yet.
	 *
	 * @return array{imported: int, skipped: int, locked: bool}
	 */
	public static function import() {
		$counts = array(
			'imported' => 0,
			'skipped'  => 0,
			'locked'   => false,
		);

		// One import at a time: a double click or a second tab must not make copies twice.
		if ( ! add_option( self::LOCK_OPTION, time(), '', false ) ) {
			if ( time() - (int) get_option( self::LOCK_OPTION ) < 5 * MINUTE_IN_SECONDS ) {
				$counts['locked'] = true;
				return $counts;
			}
			update_option( self::LOCK_OPTION, time(), false );
		}

		Rules::$paused = true;
		try {
			$imported = self::imported_map();
			$ids      = array();

			foreach ( self::source_posts() as $post ) {
				if ( isset( $imported[ $post->ID ] ) ) {
					++$counts['skipped'];
					continue;
				}

				// A scheduled WooSidebars area whose time has passed was never
				// shown by WooSidebars: it stays hidden here too, as a draft.
				$status = $post->post_status;
				if ( 'future' === $status && strtotime( $post->post_date_gmt . ' UTC' ) <= time() ) {
					$status = 'draft';
				}

				$meta = array(
					AreaType::META_REPLACES   => (string) get_post_meta( $post->ID, '_sidebar_to_replace', true ),
					AreaType::META_CONDITIONS => Conditions::clean( get_post_meta( $post->ID, '_condition', false ) ),
					AreaType::META_SOURCE     => self::SOURCE_PREFIX . $post->ID,
				);
				// Same widget area ID as before, so its widgets stay in place. A
				// draft WooSidebars area has no ID yet and gets one of ours below.
				if ( '' !== $post->post_name ) {
					$meta[ AreaType::META_SIDEBAR_ID ] = $post->post_name;
				}
				// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's own filter.
				$language = apply_filters(
					'wpml_element_language_code',
					null,
					array(
						'element_id'   => (int) $post->ID,
						'element_type' => 'post_sidebar',
					)
				);
				// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
				if ( is_string( $language ) && '' !== $language ) {
					$meta[ AreaType::META_LANGUAGE ] = $language;
				}

				$new_id = wp_insert_post(
					array(
						'post_type'     => AreaType::NAME,
						'post_title'    => $post->post_title,
						'post_excerpt'  => $post->post_excerpt,
						'post_status'   => $status,
						'post_date'     => $post->post_date,
						'post_date_gmt' => $post->post_date_gmt,
						'post_author'   => $post->post_author,
						'menu_order'    => 0,
						'meta_input'    => $meta,
					),
					true
				);
				if ( is_wp_error( $new_id ) || ! $new_id ) {
					++$counts['skipped'];
					continue;
				}
				if ( ! isset( $meta[ AreaType::META_SIDEBAR_ID ] ) ) {
					update_post_meta( $new_id, AreaType::META_SIDEBAR_ID, AreaType::default_sidebar_id( $new_id ) );
				}
				$ids[] = AreaType::sidebar_id( $new_id );
				++$counts['imported'];
			}
		} finally {
			Rules::$paused = false;
			delete_option( self::LOCK_OPTION );
		}

		Rules::rebuild();
		// Widgets an earlier undo moved to Inactive Widgets go back to their areas.
		WidgetParking::restore( $ids );
		delete_transient( self::READY_TRANSIENT );
		update_option(
			self::LOG_OPTION,
			array(
				'time'     => time(),
				'imported' => $counts['imported'],
				'skipped'  => $counts['skipped'],
			),
			false
		);

		return $counts;
	}

	/**
	 * Deletes every area the import made. WooSidebars' data is untouched.
	 *
	 * When WooSidebars is not active, nothing registers those widget areas
	 * any more, so their widgets are moved to Inactive Widgets first.
	 *
	 * @return int How many areas were removed.
	 */
	public static function undo() {
		$areas = self::imported_posts();
		if ( ! Plugin::woosidebars_active() ) {
			WidgetParking::park( array_map( array( AreaType::class, 'sidebar_id' ), $areas ) );
		}

		$removed       = 0;
		Rules::$paused = true;
		try {
			foreach ( $areas as $area_id ) {
				if ( wp_delete_post( $area_id, true ) ) {
					++$removed;
				}
			}
		} finally {
			Rules::$paused = false;
		}
		Rules::rebuild();
		delete_transient( self::READY_TRANSIENT );
		delete_option( self::LOG_OPTION );
		return $removed;
	}

	/**
	 * Whether any WooSidebars area exists, imported or not.
	 *
	 * @return bool
	 */
	public static function has_source() {
		return (bool) self::source_posts( 1 );
	}

	/**
	 * How many WooSidebars areas are not imported yet. Cached for an hour,
	 * cleared by every import and undo.
	 *
	 * @return int
	 */
	public static function ready_count() {
		$count = get_transient( self::READY_TRANSIENT );
		if ( false === $count ) {
			$count = self::has_source() ? self::scan()['ready'] : 0;
			set_transient( self::READY_TRANSIENT, $count, HOUR_IN_SECONDS );
		}
		return (int) $count;
	}

	/**
	 * Areas made by the import, by WooSidebars post ID.
	 *
	 * @return array<int, int> Area ID by source ID.
	 */
	public static function imported_map() {
		$map = array();
		foreach ( self::imported_posts() as $area_id ) {
			$source = (string) get_post_meta( $area_id, AreaType::META_SOURCE, true );
			$map[ (int) substr( $source, strlen( self::SOURCE_PREFIX ) ) ] = $area_id;
		}
		return $map;
	}

	/**
	 * IDs of every area the import made, trashed ones included, so a new
	 * import never duplicates them and undo removes them all.
	 *
	 * @return int[]
	 */
	private static function imported_posts() {
		$areas = get_posts(
			array(
				'post_type'   => AreaType::NAME,
				'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ),
				'numberposts' => -1,
				'meta_key'    => AreaType::META_SOURCE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin only, few rows.
			)
		);

		$ids = array();
		foreach ( $areas as $area ) {
			if ( 0 === strpos( (string) get_post_meta( $area->ID, AreaType::META_SOURCE, true ), self::SOURCE_PREFIX ) ) {
				$ids[] = (int) $area->ID;
			}
		}
		return $ids;
	}

	/**
	 * WooSidebars areas: posts of its type that carry its meta. The post type
	 * name is generic, so posts without WooSidebars meta are left out.
	 *
	 * @param int $limit How many at most, -1 for all.
	 * @return \WP_Post[] Newest first, as WooSidebars ordered them.
	 */
	private static function source_posts( $limit = -1 ) {
		$posts = get_posts(
			array(
				'post_type'   => self::SOURCE_TYPE,
				'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'numberposts' => $limit,
				'orderby'     => 'date',
				'order'       => 'DESC',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- admin only, at most a few hundred rows.
				'meta_query'  => array(
					'relation' => 'OR',
					array(
						'key'     => '_sidebar_to_replace',
						'compare' => 'EXISTS',
					),
					array(
						'key'     => '_condition',
						'compare' => 'EXISTS',
					),
				),
			)
		);
		return is_array( $posts ) ? $posts : array();
	}

	/**
	 * IDs of the widget areas registered now, other than this plugin's own.
	 *
	 * @return array<string, true>
	 */
	private static function theme_area_ids() {
		return array_fill_keys( array_map( 'strval', array_keys( Registrar::theme_areas() ) ), true );
	}
}
