<?php
/**
 * Works out which condition tokens describe the current front-end request.
 *
 * The tokens are the ones WooSidebars stored, so imported areas match the
 * same pages they matched before.
 *
 * @package AreaSwap
 */

namespace AreaSwap;

defined( 'ABSPATH' ) || exit;

/**
 * Condition tokens.
 */
final class Conditions {

	/**
	 * Tokens that describe the current request.
	 *
	 * @return string[]
	 */
	public static function current() {
		$tokens = array();

		if ( is_front_page() && ! is_home() ) {
			$tokens[] = 'static_front_page';
		}
		if ( ! is_front_page() && is_home() ) {
			$tokens[] = 'inner_posts_page';
		}
		if ( is_front_page() ) {
			$tokens[] = 'front_page';
		}
		if ( is_home() ) {
			$tokens[] = 'home';
		}

		if ( is_singular() ) {
			$tokens = array_merge( $tokens, self::singular_tokens( get_queried_object() ) );
		}

		if ( is_search() ) {
			$tokens[] = 'search';
		}
		if ( is_archive() ) {
			$tokens[] = 'archive';
		}
		if ( is_author() ) {
			$tokens[] = 'author';
		}
		if ( is_date() ) {
			$tokens[] = 'date';
		}
		if ( is_404() ) {
			$tokens[] = '404';
		}

		// WooSidebars' "taxonomies" token: any archive that is neither a post
		// type archive nor a category or tag archive. Kept as it was.
		if ( ( is_tax() || is_archive() ) && ! is_post_type_archive() && ! is_category() && ! is_tag() ) {
			$tokens[] = 'taxonomies';
		}

		if ( ( is_tax() || is_category() || is_tag() ) && ! is_post_type_archive() ) {
			$term = get_queried_object();
			if ( $term instanceof \WP_Term ) {
				$tokens[] = 'archive-' . $term->taxonomy;
				$tokens[] = 'term-' . $term->term_id;
			}
		}

		if ( is_post_type_archive() ) {
			$post_type = get_query_var( 'post_type' );
			if ( is_array( $post_type ) ) {
				$post_type = reset( $post_type );
			}
			if ( is_string( $post_type ) && '' !== $post_type ) {
				$tokens[] = 'post-type-archive-' . $post_type;
			}
		}

		$tokens = array_merge( $tokens, self::woocommerce_tokens() );

		/**
		 * Filters the condition tokens of the current request.
		 *
		 * @param string[] $tokens Tokens such as "front_page", "post-12" or "in-term-7".
		 */
		$tokens = apply_filters( 'areaswap_current_conditions', $tokens );

		return array_values( array_unique( array_map( 'strval', (array) $tokens ) ) );
	}

	/**
	 * Tokens for a single entry: its type, itself, its parents, its terms and its template.
	 *
	 * @param mixed $post The queried post.
	 * @return string[]
	 */
	private static function singular_tokens( $post ) {
		if ( ! $post instanceof \WP_Post ) {
			return array( 'singular' );
		}

		$tokens = array( 'singular' );
		if ( is_single() ) {
			$tokens[] = 'single';
		}
		$tokens[] = 'post-type-' . $post->post_type;
		$tokens[] = $post->post_type;
		$tokens[] = 'post-' . $post->ID;
		$tokens[] = 'postwc-' . $post->ID;

		foreach ( get_post_ancestors( $post ) as $ancestor ) {
			$tokens[] = 'postwc-' . (int) $ancestor;
		}

		foreach ( get_object_taxonomies( $post->post_type ) as $taxonomy ) {
			$terms = get_the_terms( $post, $taxonomy );
			if ( ! is_array( $terms ) ) {
				continue;
			}
			foreach ( $terms as $term ) {
				$tokens[] = 'in-term-' . $term->term_id;
				if ( 'post_tag' === $taxonomy ) {
					$tokens[] = 'has-term-' . $term->term_id;
				}
			}
		}

		$template = get_page_template_slug( $post );
		if ( is_string( $template ) && '' !== $template && 'default' !== $template ) {
			$tokens[] = 'page-template-' . str_replace( '.php', '', $template );
		}

		return $tokens;
	}

	/**
	 * WooCommerce tokens.
	 *
	 * WooSidebars only checked these on product pages, the shop and product
	 * archives, so its cart, checkout and account rules never applied. Here
	 * they do.
	 *
	 * @return string[]
	 */
	private static function woocommerce_tokens() {
		if ( ! function_exists( 'is_shop' ) ) {
			return array();
		}

		$tokens = array();
		if ( is_shop() ) {
			$tokens[] = 'wc-shop_page';
		}
		if ( function_exists( 'is_product_category' ) && is_product_category() ) {
			$tokens[] = 'wc-product_category';
		}
		if ( function_exists( 'is_product_tag' ) && is_product_tag() ) {
			$tokens[] = 'wc-product_tag';
		}
		if ( function_exists( 'is_product' ) && is_product() ) {
			$tokens[] = 'wc-product';
		}
		if ( function_exists( 'is_cart' ) && is_cart() ) {
			$tokens[] = 'wc-cart';
		}
		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			$tokens[] = 'wc-checkout';
		}
		if ( function_exists( 'is_account_page' ) && is_account_page() ) {
			$tokens[] = 'wc-account';
		}
		return $tokens;
	}

	/**
	 * Keeps only well-formed tokens, once each, in their order.
	 *
	 * @param mixed $tokens Raw tokens.
	 * @return string[]
	 */
	public static function clean( $tokens ) {
		$clean = array();
		$seen  = array();
		foreach ( (array) $tokens as $token ) {
			if ( ! is_string( $token ) && ! is_int( $token ) ) {
				continue;
			}
			// Kept as strings: a key such as "404" would turn into a number.
			$token = trim( (string) $token );
			if ( '' === $token || strlen( $token ) > 200 || ! preg_match( '/^[\p{L}\p{N}_\-\/\. ]+$/u', $token ) || isset( $seen[ $token ] ) ) {
				continue;
			}
			$seen[ $token ] = true;
			$clean[]        = $token;
		}
		return $clean;
	}
}
