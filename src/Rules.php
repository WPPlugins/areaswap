<?php
/**
 * The saved, ready-to-use list of published areas and their rules.
 *
 * Kept in one autoloaded option, so a page view never queries the areas.
 *
 * @package AreaSwap
 */

namespace AreaSwap;

defined( 'ABSPATH' ) || exit;

/**
 * Compiled rules.
 */
final class Rules {

	const OPTION = 'areaswap_rules';

	/**
	 * While true, rebuild() waits (an import rebuilds once at its end).
	 *
	 * @var bool
	 */
	public static $paused = false;

	/**
	 * Published areas, the one that wins first: higher priority, then newer.
	 *
	 * @return array<int, array{post_id:int, sidebar:string, name:string, description:string, replaces:string, conditions:string[], priority:int, date:string, source:string, language:string}>
	 */
	public static function all() {
		$rules = get_option( self::OPTION, null );
		if ( ! is_array( $rules ) ) {
			$rules = self::rebuild();
		}
		return $rules;
	}

	/**
	 * Rebuilds the saved rules from the published areas.
	 *
	 * @return array The rules, sorted.
	 */
	public static function rebuild() {
		if ( self::$paused ) {
			return self::all_saved();
		}
		$posts = get_posts(
			array(
				'post_type'   => AreaType::NAME,
				'post_status' => 'publish',
				'numberposts' => -1,
				'orderby'     => array(
					'menu_order' => 'DESC',
					'date'       => 'DESC',
					'ID'         => 'DESC',
				),
			)
		);

		$rules = array();
		foreach ( $posts as $post ) {
			$rules[] = array(
				'post_id'     => (int) $post->ID,
				'sidebar'     => AreaType::sidebar_id( $post->ID ),
				'name'        => $post->post_title,
				'description' => $post->post_excerpt,
				'replaces'    => (string) get_post_meta( $post->ID, AreaType::META_REPLACES, true ),
				'conditions'  => AreaType::conditions( $post->ID ),
				'priority'    => (int) $post->menu_order,
				// Local date, as WooSidebars ordered by it.
				'date'        => $post->post_date,
				'source'      => (string) get_post_meta( $post->ID, AreaType::META_SOURCE, true ),
				'language'    => (string) get_post_meta( $post->ID, AreaType::META_LANGUAGE, true ),
			);
		}

		usort( $rules, array( self::class, 'compare' ) );

		update_option( self::OPTION, $rules, true );

		return $rules;
	}

	/**
	 * The saved rules as they are, without rebuilding.
	 *
	 * @return array
	 */
	private static function all_saved() {
		$rules = get_option( self::OPTION, array() );
		return is_array( $rules ) ? $rules : array();
	}

	/**
	 * Orders rules: higher priority first, then the newest, then the higher ID.
	 *
	 * Equal priority falls back to WooSidebars' own rule (newest wins), so
	 * an imported site keeps showing the same widgets.
	 *
	 * @param array $a Rule.
	 * @param array $b Rule.
	 * @return int
	 */
	public static function compare( $a, $b ) {
		if ( $a['priority'] !== $b['priority'] ) {
			return $b['priority'] <=> $a['priority'];
		}
		if ( $a['date'] !== $b['date'] ) {
			return strcmp( $b['date'], $a['date'] );
		}
		return $b['post_id'] <=> $a['post_id'];
	}
}
