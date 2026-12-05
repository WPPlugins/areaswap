<?php
/**
 * Puts each winning area's widgets into the theme widget area it replaces.
 *
 * @package AreaSwap
 */

namespace AreaSwap;

defined( 'ABSPATH' ) || exit;

/**
 * Front-end widget swap.
 */
final class Swapper {

	/**
	 * Winning area per theme widget area for this request, or null before it is worked out.
	 *
	 * @var array<string, string>|null
	 */
	private static $winners = null;

	/**
	 * Starts swapping on a front-end page view. Hooked to template_redirect,
	 * so the main query is known and admin, REST and AJAX requests never get here.
	 */
	public static function start() {
		if ( is_admin() || ! Rules::all() ) {
			return;
		}
		// Worked out here, from the main query, before a template can change it.
		self::$winners = self::winners( Rules::all(), Conditions::current(), Plugin::woosidebars_active(), self::language() );
		add_filter( 'sidebars_widgets', array( self::class, 'filter' ) );
	}

	/**
	 * The WPML language of the request, or an empty string.
	 *
	 * @return string
	 */
	private static function language() {
		$language = apply_filters( 'wpml_current_language', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's own filter.
		return is_string( $language ) ? $language : '';
	}

	/**
	 * Stops swapping and forgets this request's result.
	 */
	public static function stop() {
		remove_filter( 'sidebars_widgets', array( self::class, 'filter' ) );
		self::$winners = null;
	}

	/**
	 * Filters the widgets of every widget area.
	 *
	 * @param array $sidebars_widgets Widget IDs by widget area ID.
	 * @return array
	 */
	public static function filter( $sidebars_widgets ) {
		if ( ! is_array( $sidebars_widgets ) ) {
			return $sidebars_widgets;
		}
		if ( null === self::$winners ) {
			return $sidebars_widgets;
		}
		return self::apply( $sidebars_widgets, self::$winners );
	}

	/**
	 * Picks, for each theme widget area, the first rule that matches.
	 *
	 * Rules come sorted (priority, then newest). As in WooSidebars, the
	 * first matching rule claims the theme area even when it has no widgets.
	 *
	 * @param array    $rules              Sorted rules.
	 * @param string[] $current            Tokens of the current request.
	 * @param bool     $woosidebars_active Whether WooSidebars is running.
	 * @param string   $language           WPML language of the request, or empty.
	 * @return array<string, string> Area ID by theme widget area ID.
	 */
	public static function winners( array $rules, array $current, $woosidebars_active, $language = '' ) {
		$current = array_flip( $current );
		$winners = array();

		foreach ( $rules as $rule ) {
			$target = $rule['replaces'];
			if ( '' === $target || isset( $winners[ $target ] ) || $target === $rule['sidebar'] ) {
				continue;
			}
			// While WooSidebars runs, it keeps serving the areas it made.
			if ( $woosidebars_active && 0 === strpos( $rule['source'], 'woosidebars:' ) ) {
				continue;
			}
			// An area imported with a WPML language shows only in that language, as in WooSidebars.
			$rule_language = isset( $rule['language'] ) ? $rule['language'] : '';
			if ( '' !== $rule_language && '' !== $language && $rule_language !== $language ) {
				continue;
			}
			foreach ( $rule['conditions'] as $token ) {
				if ( isset( $current[ $token ] ) ) {
					$winners[ $target ] = $rule['sidebar'];
					break;
				}
			}
		}

		return $winners;
	}

	/**
	 * Moves the winning areas' widgets into the theme widget areas.
	 *
	 * @param array                 $sidebars_widgets Widget IDs by widget area ID.
	 * @param array<string, string> $winners          Area ID by theme widget area ID.
	 * @return array
	 */
	public static function apply( array $sidebars_widgets, array $winners ) {
		foreach ( $winners as $target => $area ) {
			if ( ! isset( $sidebars_widgets[ $area ] ) ) {
				continue;
			}
			$widgets = $sidebars_widgets[ $area ];
			unset( $sidebars_widgets[ $area ] );
			$sidebars_widgets[ $target ] = $widgets;
		}
		return $sidebars_widgets;
	}
}
