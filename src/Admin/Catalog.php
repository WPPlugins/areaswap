<?php
/**
 * The list of conditions an owner can tick, and readable labels for tokens.
 *
 * @package AreaSwap
 */

namespace AreaSwap\Admin;

use AreaSwap\AreaType;

defined( 'ABSPATH' ) || exit;

/**
 * Condition catalog.
 */
final class Catalog {

	/**
	 * Groups of conditions for the "Shows on" box.
	 *
	 * Each group: label and items (token => label, depth). Tokens already
	 * saved on the area are always listed, so saving never drops a rule.
	 *
	 * @param string[] $selected Tokens saved on the area.
	 * @return array<string, array{label:string, items:array<string, array{label:string, depth:int}>}>
	 */
	public static function groups( array $selected = array() ) {
		$limit  = (int) apply_filters( 'areaswap_list_limit', 500 );
		$groups = array();

		$groups['special'] = array(
			'label' => __( 'Special pages', 'areaswap' ),
			'items' => self::items(
				array(
					'front_page' => __( 'Front page', 'areaswap' ),
					'home'       => __( 'Posts page', 'areaswap' ),
					'search'     => __( 'Search results', 'areaswap' ),
					'404'        => __( '404 page', 'areaswap' ),
				)
			),
		);

		// Flat query, so the limit never drops child pages; the tree is rebuilt below.
		$pages    = get_pages(
			array(
				'post_status'  => 'publish,draft,pending,private,future',
				'number'       => $limit,
				'hierarchical' => 0,
				'sort_column'  => 'menu_order,post_title',
			)
		);
		$page_set = array();
		$children = array();
		foreach ( self::page_tree( $pages ) as $entry ) {
			$page  = $entry['page'];
			$title = self::title( $page );

			$page_set[ 'post-' . $page->ID ]   = array(
				'label' => $title,
				'depth' => $entry['depth'],
			);
			$children[ 'postwc-' . $page->ID ] = array(
				'label' => $title,
				'depth' => $entry['depth'],
			);
		}
		if ( $page_set ) {
			$note = count( $pages ) >= $limit ? self::limit_note( $limit ) : '';

			$groups['pages']    = array(
				'label' => __( 'Pages', 'areaswap' ),
				'items' => $page_set,
				'note'  => $note,
			);
			$groups['children'] = array(
				'label' => __( 'Pages and their child pages', 'areaswap' ),
				'items' => $children,
				'note'  => $note,
			);
		}

		$entries = array();
		foreach ( $selected as $token ) {
			if ( preg_match( '/^post-(\d+)$/', $token, $m ) && 'page' !== get_post_type( (int) $m[1] ) ) {
				$entries[ $token ] = array(
					'label' => self::label( $token ),
					'depth' => 0,
				);
			}
		}
		$groups['entries'] = array(
			'label'  => __( 'Specific entries', 'areaswap' ),
			'items'  => $entries,
			'search' => true,
		);

		$types    = array( 'page' => self::label( 'page' ) );
		$archives = array(
			'archive' => __( 'All archives', 'areaswap' ),
			'author'  => __( 'Author archives', 'areaswap' ),
			'date'    => __( 'Date archives', 'areaswap' ),
		);
		foreach ( self::post_types() as $type ) {
			if ( 'page' === $type->name ) {
				continue;
			}
			/* translators: %s: plural name of a content type, for example "Products". */
			$types[ 'post-type-' . $type->name ] = sprintf( __( 'All %s', 'areaswap' ), $type->labels->name );
			if ( $type->has_archive ) {
				/* translators: %s: plural name of a content type, for example "Products". */
				$archives[ 'post-type-archive-' . $type->name ] = sprintf( __( 'Archive: %s', 'areaswap' ), $type->labels->name );
			}
		}
		$groups['types'] = array(
			'label' => __( 'Content types', 'areaswap' ),
			'items' => self::items( $types ),
		);

		foreach ( self::taxonomies() as $taxonomy ) {
			/* translators: %s: plural name of a taxonomy, for example "Categories". */
			$archives[ 'archive-' . $taxonomy->name ] = sprintf( __( 'All archives: %s', 'areaswap' ), $taxonomy->labels->name );
		}
		$groups['archives'] = array(
			'label' => __( 'Archives', 'areaswap' ),
			'items' => self::items( $archives ),
		);

		foreach ( self::taxonomies() as $taxonomy ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy->name,
					'hide_empty' => false,
					'number'     => $limit,
					'orderby'    => 'name',
				)
			);
			$by_id = array();
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				$by_id[ $term->term_id ] = $term;
			}
			$term_note = count( $by_id ) >= $limit ? self::limit_note( $limit ) : '';
			$terms     = $by_id;
			foreach ( $selected as $token ) {
				if ( preg_match( '/^(?:in-term|has-term|term)-(\d+)$/', $token, $m ) ) {
					$term = get_term( (int) $m[1] );
					if ( $term instanceof \WP_Term && $term->taxonomy === $taxonomy->name ) {
						$terms[ $term->term_id ] = $term;
					}
				}
			}
			$items = array();
			foreach ( $terms as $term ) {
				$entry_token = ( 'post_tag' === $taxonomy->name ? 'has-term-' : 'in-term-' ) . $term->term_id;

				$items[ $entry_token ]             = array(
					'label' => self::label( $entry_token ),
					'depth' => 0,
				);
				$items[ 'term-' . $term->term_id ] = array(
					'label' => self::label( 'term-' . $term->term_id ),
					'depth' => 0,
				);
			}
			if ( $items ) {
				$groups[ 'taxonomy-' . $taxonomy->name ] = array(
					'label' => $taxonomy->labels->name,
					'items' => $items,
					'note'  => $term_note,
				);
			}
		}

		$templates = array();
		foreach ( get_page_templates() as $name => $file ) {
			/* translators: %s: page template name. */
			$templates[ 'page-template-' . str_replace( '.php', '', $file ) ] = sprintf( __( '“%s” template', 'areaswap' ), $name );
		}
		if ( $templates ) {
			$groups['templates'] = array(
				'label' => __( 'Page templates', 'areaswap' ),
				'items' => self::items( $templates ),
			);
		}

		if ( function_exists( 'WC' ) ) {
			$groups['woocommerce'] = array(
				'label' => __( 'WooCommerce', 'areaswap' ),
				'items' => self::items( self::woocommerce_labels() ),
			);
		}

		$listed = array();
		foreach ( $groups as $group ) {
			$listed += $group['items'];
		}
		$other = array();
		foreach ( $selected as $token ) {
			if ( ! isset( $listed[ $token ] ) ) {
				$other[ $token ] = array(
					'label' => self::label( $token ),
					'depth' => 0,
				);
			}
		}
		if ( $other ) {
			$groups['other'] = array(
				'label' => __( 'Other rules', 'areaswap' ),
				'items' => $other,
			);
		}

		return $groups;
	}

	/**
	 * A readable label for one token.
	 *
	 * @param string $token Condition token.
	 * @return string
	 */
	public static function label( $token ) {
		$fixed = array(
			'front_page'        => __( 'Front page', 'areaswap' ),
			'static_front_page' => __( 'Front page, when it is a page', 'areaswap' ),
			'home'              => __( 'Posts page', 'areaswap' ),
			'inner_posts_page'  => __( 'Posts page, when it is not the front page', 'areaswap' ),
			'search'            => __( 'Search results', 'areaswap' ),
			'404'               => __( '404 page', 'areaswap' ),
			'archive'           => __( 'All archives', 'areaswap' ),
			'author'            => __( 'Author archives', 'areaswap' ),
			'date'              => __( 'Date archives', 'areaswap' ),
			'singular'          => __( 'All single entries', 'areaswap' ),
			'single'            => __( 'All single entries except pages', 'areaswap' ),
			'taxonomies'        => __( 'Archives of other taxonomies', 'areaswap' ),
		) + self::woocommerce_labels();

		if ( isset( $fixed[ $token ] ) ) {
			return $fixed[ $token ];
		}

		// Products by their own plural name, as every other content type.
		if ( 'wc-product' === $token ) {
			if ( ! post_type_exists( 'product' ) ) {
				return __( 'All products', 'areaswap' );
			}
			$token = 'product';
		}

		if ( preg_match( '/^post-(\d+)$/', $token, $m ) ) {
			$post = get_post( (int) $m[1] );
			if ( ! $post ) {
				/* translators: %d: ID of a deleted entry. */
				return sprintf( __( 'Deleted entry #%d', 'areaswap' ), (int) $m[1] );
			}
			$type = get_post_type_object( $post->post_type );
			/* translators: 1: entry title, 2: content type, for example "Page". */
			return sprintf( __( '“%1$s” (%2$s)', 'areaswap' ), self::title( $post ), $type ? $type->labels->singular_name : $post->post_type );
		}

		if ( preg_match( '/^postwc-(\d+)$/', $token, $m ) ) {
			$post = get_post( (int) $m[1] );
			if ( ! $post ) {
				/* translators: %d: ID of a deleted page. */
				return sprintf( __( 'Deleted page #%d and its child pages', 'areaswap' ), (int) $m[1] );
			}
			/* translators: %s: page title. */
			return sprintf( __( '“%s” and its child pages', 'areaswap' ), self::title( $post ) );
		}

		if ( preg_match( '/^post-type-archive-(.+)$/', $token, $m ) ) {
			$type = get_post_type_object( $m[1] );
			/* translators: %s: plural name of a content type, for example "Products". */
			return sprintf( __( 'Archive: %s', 'areaswap' ), $type ? $type->labels->name : $m[1] );
		}

		if ( preg_match( '/^post-type-(.+)$/', $token, $m ) ) {
			$type = get_post_type_object( $m[1] );
			/* translators: %s: plural name of a content type, for example "Products". */
			return sprintf( __( 'All %s', 'areaswap' ), $type ? $type->labels->name : $m[1] );
		}

		if ( preg_match( '/^archive-(.+)$/', $token, $m ) ) {
			$taxonomy = get_taxonomy( $m[1] );
			/* translators: %s: plural name of a taxonomy, for example "Categories". */
			return sprintf( __( 'All archives: %s', 'areaswap' ), $taxonomy ? $taxonomy->labels->name : $m[1] );
		}

		if ( preg_match( '/^(in-term|has-term|term)-(\d+)$/', $token, $m ) ) {
			return self::term_label( $m[1], (int) $m[2] );
		}

		if ( preg_match( '/^page-template-(.+)$/', $token, $m ) ) {
			$names = array_flip( get_page_templates() );
			$file  = $m[1] . '.php';
			/* translators: %s: page template name. */
			return sprintf( __( '“%s” template', 'areaswap' ), isset( $names[ $file ] ) ? $names[ $file ] : $m[1] );
		}

		$type = get_post_type_object( $token );
		if ( $type ) {
			/* translators: %s: plural name of a content type, for example "Products". */
			return sprintf( __( 'All %s', 'areaswap' ), $type->labels->name );
		}

		return $token;
	}

	/**
	 * Labels for the term tokens.
	 *
	 * @param string $kind    in-term, has-term or term.
	 * @param int    $term_id Term ID.
	 * @return string
	 */
	private static function term_label( $kind, $term_id ) {
		$term = get_term( $term_id );
		if ( ! $term instanceof \WP_Term ) {
			/* translators: %d: ID of a deleted category or tag. */
			return sprintf( __( 'Deleted category or tag #%d', 'areaswap' ), $term_id );
		}
		$name = $term->name;

		if ( 'term' === $kind ) {
			/* translators: %s: category or tag name. */
			return sprintf( __( '“%s” archive', 'areaswap' ), $name );
		}

		switch ( $term->taxonomy ) {
			case 'category':
				/* translators: %s: category name. */
				return sprintf( __( 'Posts in “%s”', 'areaswap' ), $name );
			case 'post_tag':
				/* translators: %s: tag name. */
				return sprintf( __( 'Posts tagged “%s”', 'areaswap' ), $name );
			case 'product_cat':
				/* translators: %s: product category name. */
				return sprintf( __( 'Products in “%s”', 'areaswap' ), $name );
			case 'product_tag':
				/* translators: %s: product tag name. */
				return sprintf( __( 'Products tagged “%s”', 'areaswap' ), $name );
		}
		/* translators: %s: term name. */
		return sprintf( __( 'Entries in “%s”', 'areaswap' ), $name );
	}

	/**
	 * WooCommerce conditions shown in the box.
	 *
	 * @return array<string, string>
	 */
	private static function woocommerce_labels() {
		return array(
			'wc-shop_page'        => __( 'Shop page', 'areaswap' ),
			'wc-product_category' => __( 'Product category pages', 'areaswap' ),
			'wc-product_tag'      => __( 'Product tag pages', 'areaswap' ),
			'wc-cart'             => __( 'Cart page', 'areaswap' ),
			'wc-checkout'         => __( 'Checkout page', 'areaswap' ),
			'wc-account'          => __( 'Account pages', 'areaswap' ),
		);
	}

	/**
	 * Public content types an area can follow.
	 *
	 * @return \WP_Post_Type[]
	 */
	public static function post_types() {
		$types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $types['attachment'], $types[ AreaType::NAME ] );
		return $types;
	}

	/**
	 * Public taxonomies an area can follow.
	 *
	 * @return \WP_Taxonomy[]
	 */
	private static function taxonomies() {
		$taxonomies = get_taxonomies( array( 'public' => true ), 'objects' );
		unset( $taxonomies['post_format'] );
		return $taxonomies;
	}

	/**
	 * A title, or a stand-in for an untitled entry, with its status when not published.
	 *
	 * @param \WP_Post $post Post.
	 * @return string
	 */
	private static function title( $post ) {
		$title = '' !== $post->post_title ? $post->post_title : __( '(no title)', 'areaswap' );
		if ( 'publish' !== $post->post_status ) {
			$status = get_post_status_object( $post->post_status );
			if ( $status ) {
				$title .= ' (' . $status->label . ')';
			}
		}
		return $title;
	}

	/**
	 * Pages in tree order with their depth. A page whose parent is not in
	 * the list starts a branch of its own.
	 *
	 * @param \WP_Post[] $pages Pages.
	 * @return array<int, array{page:\WP_Post, depth:int}>
	 */
	private static function page_tree( array $pages ) {
		$by_id = array();
		foreach ( $pages as $page ) {
			$by_id[ $page->ID ] = $page;
		}
		$kids  = array();
		$roots = array();
		foreach ( $pages as $page ) {
			if ( $page->post_parent && isset( $by_id[ $page->post_parent ] ) && $page->post_parent !== $page->ID ) {
				$kids[ $page->post_parent ][] = $page;
			} else {
				$roots[] = $page;
			}
		}

		$tree  = array();
		$stack = array();
		foreach ( array_reverse( $roots ) as $root ) {
			$stack[] = array( $root, 0 );
		}
		$seen = array();
		while ( $stack ) {
			list( $page, $depth ) = array_pop( $stack );
			if ( isset( $seen[ $page->ID ] ) ) {
				continue;
			}
			$seen[ $page->ID ] = true;
			$tree[]            = array(
				'page'  => $page,
				'depth' => $depth,
			);
			if ( isset( $kids[ $page->ID ] ) ) {
				foreach ( array_reverse( $kids[ $page->ID ] ) as $kid ) {
					$stack[] = array( $kid, $depth + 1 );
				}
			}
		}
		// Pages caught in a parent loop.
		foreach ( $pages as $page ) {
			if ( ! isset( $seen[ $page->ID ] ) ) {
				$tree[] = array(
					'page'  => $page,
					'depth' => 0,
				);
			}
		}
		return $tree;
	}

	/**
	 * Note under a list that was cut at the limit.
	 *
	 * @param int $limit The limit.
	 * @return string
	 */
	private static function limit_note( $limit ) {
		/* translators: %d: how many items the list shows. */
		return sprintf( __( 'Showing the first %d. To find another, search under Specific entries.', 'areaswap' ), $limit );
	}

	/**
	 * Plain token-to-label items.
	 *
	 * @param array<string, string> $labels Labels by token.
	 * @return array<string, array{label:string, depth:int}>
	 */
	private static function items( array $labels ) {
		$items = array();
		foreach ( $labels as $token => $label ) {
			$items[ $token ] = array(
				'label' => $label,
				'depth' => 0,
			);
		}
		return $items;
	}
}
