<?php
/**
 * Fonctions partagées : requêtes produits (avec cache), catégories,
 * prix, cartes produits, compte à rebours, icônes.
 *
 * @package WooCategoriePlus
 */

defined( 'ABSPATH' ) || exit;

class WCP_Helpers {

	const TERM_CACHE_KEY = 'wcp_cat_options';

	/* ------------------------------------------------------------------
	 * Catégories
	 * ------------------------------------------------------------------ */

	/**
	 * Liste hiérarchique des catégories produits pour les sélecteurs Elementor.
	 * Mise en cache (transient) et invalidée à chaque modification de catégorie.
	 *
	 * @return array term_id => libellé indenté
	 */
	public static function category_options() {
		static $memo = null;
		if ( null !== $memo ) {
			return $memo;
		}
		$cached = get_transient( self::TERM_CACHE_KEY );
		if ( is_array( $cached ) ) {
			$memo = $cached;
			return $memo;
		}

		$memo  = array();
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);
		if ( is_wp_error( $terms ) ) {
			return $memo;
		}

		$by_parent = array();
		foreach ( $terms as $t ) {
			$by_parent[ $t->parent ][] = $t;
		}
		$walk = function ( $parent, $depth ) use ( &$walk, &$by_parent, &$memo ) {
			if ( empty( $by_parent[ $parent ] ) ) {
				return;
			}
			foreach ( $by_parent[ $parent ] as $t ) {
				$memo[ $t->term_id ] = str_repeat( '— ', $depth ) . $t->name;
				$walk( $t->term_id, $depth + 1 );
			}
		};
		$walk( 0, 0 );

		set_transient( self::TERM_CACHE_KEY, $memo, DAY_IN_SECONDS );
		return $memo;
	}

	public static function flush_term_cache() {
		delete_transient( self::TERM_CACHE_KEY );
	}

	/**
	 * Récupère des catégories selon des critères (mode automatique).
	 *
	 * @return WP_Term[]
	 */
	public static function get_categories( array $args ) {
		$a = wp_parse_args(
			$args,
			array(
				'parent'        => '0',
				'include'       => array(),
				'exclude'       => array(),
				'hide_empty'    => true,
				'hide_uncat'    => true,
				'orderby'       => 'menu_order',
				'order'         => 'ASC',
				'limit'         => 16,
			)
		);

		$q = array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => (bool) $a['hide_empty'],
			'number'     => max( 1, (int) $a['limit'] ),
			'order'      => 'DESC' === strtoupper( $a['order'] ) ? 'DESC' : 'ASC',
		);

		$include = array_filter( array_map( 'absint', (array) $a['include'] ) );
		if ( $include ) {
			$q['include'] = $include;
			$q['orderby'] = 'include';
		} else {
			if ( 'any' !== (string) $a['parent'] && '' !== (string) $a['parent'] ) {
				$q['parent'] = absint( $a['parent'] );
			}
			switch ( $a['orderby'] ) {
				case 'menu_order': // Ordre glisser-déposer de WooCommerce (géré par WooCommerce).
				case 'count':
				case 'name':
				case 'slug':
				case 'term_id':
					$q['orderby'] = $a['orderby'];
					break;
				default:
					$q['orderby'] = 'name';
			}
		}

		$exclude = array_filter( array_map( 'absint', (array) $a['exclude'] ) );
		if ( $a['hide_uncat'] ) {
			$exclude[] = (int) get_option( 'default_product_cat', 0 );
		}
		$exclude = array_filter( $exclude );
		if ( $exclude && empty( $q['include'] ) ) {
			$q['exclude'] = $exclude;
		}

		$terms = get_terms( $q );
		if ( is_wp_error( $terms ) ) {
			return array();
		}
		if ( $exclude && ! empty( $q['include'] ) ) {
			$terms = array_values(
				array_filter(
					$terms,
					function ( $t ) use ( $exclude ) {
						return ! in_array( (int) $t->term_id, $exclude, true );
					}
				)
			);
		}
		return $terms;
	}

	/** URL de l'image d'une catégorie (ou placeholder WooCommerce). */
	public static function term_image_url( $term_id, $size = 'woocommerce_thumbnail' ) {
		$thumb_id = (int) get_term_meta( $term_id, 'thumbnail_id', true );
		if ( $thumb_id ) {
			$url = wp_get_attachment_image_url( $thumb_id, $size );
			if ( $url ) {
				return $url;
			}
		}
		return wc_placeholder_img_src( $size );
	}

	/** Balise <img> optimisée (srcset, lazy) d'une catégorie ou d'un média personnalisé. */
	public static function term_image_tag( $term_id, $size, $custom_media = array(), $attrs = array() ) {
		$attrs = wp_parse_args(
			$attrs,
			array(
				'loading'  => 'lazy',
				'decoding' => 'async',
				'alt'      => '',
			)
		);
		$media_id = ! empty( $custom_media['id'] ) ? (int) $custom_media['id'] : 0;
		if ( ! $media_id && ! empty( $custom_media['url'] ) ) {
			return sprintf( '<img src="%s" alt="%s" loading="%s" decoding="async">', esc_url( $custom_media['url'] ), esc_attr( $attrs['alt'] ), esc_attr( $attrs['loading'] ) );
		}
		if ( ! $media_id && $term_id ) {
			$media_id = (int) get_term_meta( $term_id, 'thumbnail_id', true );
		}
		if ( $media_id ) {
			$img = wp_get_attachment_image( $media_id, $size, false, $attrs );
			if ( $img ) {
				return $img;
			}
		}
		return sprintf( '<img src="%s" alt="%s" loading="%s" decoding="async">', esc_url( wc_placeholder_img_src( $size ) ), esc_attr( $attrs['alt'] ), esc_attr( $attrs['loading'] ) );
	}

	/* ------------------------------------------------------------------
	 * Requêtes produits
	 * ------------------------------------------------------------------ */

	public static function parse_ids( $value ) {
		if ( is_array( $value ) ) {
			return array_values( array_filter( array_map( 'absint', $value ) ) );
		}
		return array_values( array_filter( array_map( 'absint', preg_split( '/[\s,;]+/', (string) $value ) ) ) );
	}

	/** Normalise les arguments de requête (utilisé aussi pour la signature AJAX). */
	public static function normalize_query_args( array $args ) {
		$a = wp_parse_args(
			$args,
			array(
				'source'     => 'recent',
				'categories' => array(),
				'ids'        => '',
				'exclude'    => '',
				'orderby'    => 'date',
				'order'      => 'DESC',
				'hide_oos'   => false,
				'fallback'   => false,
				'seed'       => 0,
			)
		);
		return array(
			'source'     => sanitize_key( $a['source'] ),
			'categories' => self::parse_ids( $a['categories'] ),
			'ids'        => self::parse_ids( $a['ids'] ),
			'exclude'    => self::parse_ids( $a['exclude'] ),
			'orderby'    => sanitize_key( $a['orderby'] ),
			'order'      => 'ASC' === strtoupper( (string) $a['order'] ) ? 'ASC' : 'DESC',
			'hide_oos'   => (bool) $a['hide_oos'],
			'fallback'   => (bool) $a['fallback'],
			'seed'       => absint( $a['seed'] ),
		);
	}

	/**
	 * Retourne des IDs de produits. Requête légère (fields=ids, no_found_rows)
	 * mise en cache via un transient invalidé automatiquement par WooCommerce
	 * à chaque modification de produit.
	 *
	 * @param array $args   Arguments normalisés.
	 * @param int   $limit  Nombre de produits.
	 * @param int   $offset Décalage.
	 * @return int[]
	 */
	public static function query_product_ids( array $args, $limit = 8, $offset = 0 ) {
		$a     = self::normalize_query_args( $args );
		$limit = max( 1, min( 100, (int) $limit ) );

		$q = array(
			'post_type'              => 'product',
			'post_status'            => 'publish',
			'posts_per_page'         => $limit,
			'offset'                 => max( 0, (int) $offset ),
			'fields'                 => 'ids',
			'ignore_sticky_posts'    => true,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				'relation' => 'AND',
				array(
					'taxonomy' => 'product_visibility',
					'field'    => 'name',
					'terms'    => array( 'exclude-from-catalog' ),
					'operator' => 'NOT IN',
				),
			),
		);

		if ( $a['hide_oos'] || 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
			$q['tax_query'][] = array(
				'taxonomy' => 'product_visibility',
				'field'    => 'name',
				'terms'    => array( 'outofstock' ),
				'operator' => 'NOT IN',
			);
		}

		if ( $a['categories'] && 'manual' !== $a['source'] ) {
			$q['tax_query'][] = array(
				'taxonomy'         => 'product_cat',
				'field'            => 'term_id',
				'terms'            => $a['categories'],
				'include_children' => true,
			);
		}

		$post_in = null;
		$orderby = $a['orderby'];

		switch ( $a['source'] ) {
			case 'manual':
				$post_in = $a['ids'];
				if ( 'date' === $orderby ) {
					$orderby = 'post__in';
				}
				break;
			case 'sale':
				$post_in = wc_get_product_ids_on_sale();
				break;
			case 'featured':
				$post_in = wc_get_featured_product_ids();
				break;
			case 'best_selling':
				$orderby = 'popularity';
				break;
			case 'top_rated':
				$orderby = 'rating';
				break;
		}

		if ( null !== $post_in ) {
			$post_in = array_values( array_diff( array_map( 'absint', $post_in ), $a['exclude'] ) );
			if ( empty( $post_in ) ) {
				return array();
			}
			$q['post__in'] = $post_in;
		} elseif ( $a['exclude'] ) {
			$q['post__not_in'] = $a['exclude'];
		}

		$q['order'] = $a['order'];
		switch ( $orderby ) {
			case 'price':
				$q['meta_key'] = '_price'; // phpcs:ignore WordPress.DB.SlowDBQuery
				$q['orderby']  = 'meta_value_num';
				break;
			case 'popularity':
				$q['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery
				$q['orderby']  = array(
					'meta_value_num' => 'DESC',
					'ID'             => 'DESC',
				);
				break;
			case 'rating':
				$q['meta_key'] = '_wc_average_rating'; // phpcs:ignore WordPress.DB.SlowDBQuery
				$q['orderby']  = array(
					'meta_value_num' => 'DESC',
					'ID'             => 'DESC',
				);
				break;
			case 'rand':
				// Graine fixe : la pagination reste cohérente (pas de doublons).
				$q['orderby'] = 'RAND(' . ( $a['seed'] ? $a['seed'] : 1 ) . ')';
				break;
			case 'title':
			case 'menu_order':
			case 'post__in':
				$q['orderby'] = $orderby;
				break;
			default:
				$q['orderby'] = array(
					'date' => $a['order'],
					'ID'   => $a['order'],
				);
		}

		$q = apply_filters( 'wcp_product_query_args', $q, $a );

		$key = 'wcp_q_' . md5( wp_json_encode( $q ) . WC_Cache_Helper::get_transient_version( 'product' ) );
		$ids = get_transient( $key );
		if ( is_array( $ids ) ) {
			return $ids;
		}

		$query = new WP_Query( $q );
		$ids   = array_map( 'absint', $query->posts );
		set_transient( $key, $ids, 6 * HOUR_IN_SECONDS );

		return $ids;
	}

	/**
	 * Récupère une « page » de produits. Utilise la technique limit+1
	 * pour savoir s'il reste des produits sans COUNT(*) coûteux.
	 *
	 * @return array{products: WC_Product[], has_more: bool, args: array}
	 */
	public static function query_page( array $args, $page = 1, $per_page = 8 ) {
		$args     = self::normalize_query_args( $args );
		$page     = max( 1, (int) $page );
		$per_page = max( 1, min( 60, (int) $per_page ) );

		// Repli sur les nouveautés si la source choisie est vide.
		if ( $args['fallback'] && 'recent' !== $args['source'] && ! self::query_product_ids( $args, 1, 0 ) ) {
			$args['source'] = 'recent';
			if ( 'post__in' === $args['orderby'] ) {
				$args['orderby'] = 'date';
			}
		}

		$ids      = self::query_product_ids( $args, $per_page + 1, ( $page - 1 ) * $per_page );
		$has_more = count( $ids ) > $per_page;
		$ids      = array_slice( $ids, 0, $per_page );

		return array(
			'products' => self::ids_to_products( $ids ),
			'has_more' => $has_more,
			'args'     => $args,
		);
	}

	/** Convertit des IDs en objets produits en préchargeant posts, métas et termes en une seule passe. */
	public static function ids_to_products( array $ids ) {
		if ( ! $ids ) {
			return array();
		}
		if ( function_exists( '_prime_post_caches' ) ) {
			_prime_post_caches( $ids, true, true );
		}
		$products = array();
		foreach ( $ids as $id ) {
			$p = wc_get_product( $id );
			if ( $p && $p->is_visible() ) {
				$products[] = $p;
			}
		}
		return $products;
	}

	/* ------------------------------------------------------------------
	 * Prix & promotions
	 * ------------------------------------------------------------------ */

	/** Sépare un montant en partie entière et décimales selon les réglages WooCommerce. */
	public static function price_parts( $amount ) {
		$decimals  = wc_get_price_decimals();
		$dec_sep   = wc_get_price_decimal_separator();
		$formatted = number_format( (float) $amount, $decimals, $dec_sep, wc_get_price_thousand_separator() );
		if ( $decimals > 0 ) {
			$pos = strrpos( $formatted, $dec_sep );
			return array( substr( $formatted, 0, $pos ), substr( $formatted, $pos ) );
		}
		return array( $formatted, '' );
	}

	public static function currency_symbol( $override = '' ) {
		if ( '' !== (string) $override ) {
			return $override;
		}
		return html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );
	}

	/** Prix affiché et prix normal (compatible produits variables, taxes incluses selon réglages). */
	public static function product_prices( $product ) {
		if ( $product->is_type( 'variable' ) ) {
			$now = $product->get_variation_price( 'min', true );
			$reg = $product->get_variation_regular_price( 'min', true );
		} else {
			$raw = $product->get_price();
			if ( '' === $raw ) {
				return array( '', '' );
			}
			$now     = wc_get_price_to_display( $product );
			$regular = $product->get_regular_price();
			$reg     = '' !== $regular ? wc_get_price_to_display( $product, array( 'price' => $regular ) ) : $now;
		}
		return array( $now, $reg );
	}

	/** Prix au style « vitrine » : symbole + grand entier + petites décimales. */
	public static function price_html( $product, $show_old = true, $currency = '' ) {
		list( $now, $reg ) = self::product_prices( $product );
		if ( '' === $now || null === $now ) {
			return '<span class="wcp-price">' . wp_kses_post( $product->get_price_html() ) . '</span>';
		}

		$symbol = self::currency_symbol( $currency );
		$pos    = get_option( 'woocommerce_currency_pos', 'left' );
		$space  = in_array( $pos, array( 'left_space', 'right_space' ), true ) ? ' ' : '';
		$left   = 0 === strpos( $pos, 'left' );

		list( $int, $dec ) = self::price_parts( $now );
		$cur = '<span class="wcp-price__cur">' . esc_html( $symbol ) . '</span>';
		$num = '<span class="wcp-price__int">' . esc_html( $int ) . '</span><span class="wcp-price__dec">' . esc_html( $dec ) . '</span>';

		$html = '<span class="wcp-price"><span class="wcp-price__now">' . ( $left ? $cur . $space . $num : $num . $space . $cur ) . '</span>';
		if ( $show_old && (float) $reg > (float) $now ) {
			$old   = implode( '', self::price_parts( $reg ) );
			$html .= '<del class="wcp-price__old">' . esc_html( $left ? $symbol . $space . $old : $old . $space . $symbol ) . '</del>';
		}
		return $html . '</span>';
	}

	/** Pourcentage de réduction (max des variations pour un produit variable). */
	public static function discount_percent( $product ) {
		if ( ! $product->is_on_sale() ) {
			return 0;
		}
		if ( $product->is_type( 'variable' ) ) {
			$prices = $product->get_variation_prices();
			$max    = 0;
			foreach ( $prices['regular_price'] as $id => $regular ) {
				$sale = isset( $prices['sale_price'][ $id ] ) ? (float) $prices['sale_price'][ $id ] : (float) $regular;
				if ( (float) $regular > 0 && $sale < (float) $regular ) {
					$max = max( $max, ( (float) $regular - $sale ) / (float) $regular * 100 );
				}
			}
			return (int) round( $max );
		}
		$regular = (float) $product->get_regular_price();
		$price   = (float) $product->get_price();
		if ( $regular <= 0 || $price >= $regular ) {
			return 0;
		}
		return (int) round( ( $regular - $price ) / $regular * 100 );
	}

	/** Date de fin de promotion WooCommerce (timestamp) ou 0. */
	public static function sale_end_timestamp( $product ) {
		$now = time();
		if ( $product->is_type( 'variable' ) ) {
			$min = 0;
			foreach ( array_slice( $product->get_visible_children(), 0, 30 ) as $child_id ) {
				$child = wc_get_product( $child_id );
				if ( ! $child || ! $child->is_on_sale() ) {
					continue;
				}
				$date = $child->get_date_on_sale_to();
				if ( $date && $date->getTimestamp() > $now && ( ! $min || $date->getTimestamp() < $min ) ) {
					$min = $date->getTimestamp();
				}
			}
			return $min;
		}
		if ( ! $product->is_on_sale() ) {
			return 0;
		}
		$date = $product->get_date_on_sale_to();
		return ( $date && $date->getTimestamp() > $now ) ? $date->getTimestamp() : 0;
	}

	/** Convertit une date Elementor (fuseau du site) en timestamp. */
	public static function to_timestamp( $value ) {
		if ( empty( $value ) ) {
			return 0;
		}
		try {
			$date = new DateTime( $value, wp_timezone() );
			return $date->getTimestamp();
		} catch ( Exception $e ) {
			return 0;
		}
	}

	/* ------------------------------------------------------------------
	 * Compte à rebours
	 * ------------------------------------------------------------------ */

	/**
	 * @param int   $target Timestamp cible.
	 * @param array $args   show_days, labels, on_end (hide|text|reload|none), ended_text, class.
	 */
	public static function countdown_html( $target, array $args = array() ) {
		$a = wp_parse_args(
			$args,
			array(
				'show_days'   => true,
				'show_labels' => false,
				'on_end'      => 'hide',
				'ended_text'  => '',
				'class'       => '',
				'labels'      => array(
					'd' => _x( 'j', 'jours (abrégé)', 'woo-categorie-plus' ),
					'h' => _x( 'h', 'heures (abrégé)', 'woo-categorie-plus' ),
					'm' => _x( 'm', 'minutes (abrégé)', 'woo-categorie-plus' ),
					's' => _x( 's', 'secondes (abrégé)', 'woo-categorie-plus' ),
				),
			)
		);

		$diff = max( 0, (int) $target - time() );
		$d    = (int) floor( $diff / DAY_IN_SECONDS );
		$h    = $a['show_days'] ? (int) floor( ( $diff % DAY_IN_SECONDS ) / HOUR_IN_SECONDS ) : (int) floor( $diff / HOUR_IN_SECONDS );
		$m    = (int) floor( ( $diff % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS );
		$s    = $diff % MINUTE_IN_SECONDS;

		$units = array();
		if ( $a['show_days'] ) {
			$units['d'] = $d;
		}
		$units['h'] = $h;
		$units['m'] = $m;
		$units['s'] = $s;

		$html = sprintf(
			'<span class="wcp-countdown %s" data-end="%d" data-on-end="%s" data-ended-text="%s" role="timer">',
			esc_attr( $a['class'] ),
			(int) $target,
			esc_attr( $a['on_end'] ),
			esc_attr( $a['ended_text'] )
		);
		foreach ( $units as $u => $val ) {
			$hidden = ( 'd' === $u && 0 === $val ) ? ' is-hidden' : '';
			$html  .= sprintf(
				'<span class="wcp-countdown__unit%s" data-u="%s"><span class="wcp-countdown__num">%s</span>%s</span>',
				$hidden,
				$u,
				esc_html( str_pad( (string) $val, 2, '0', STR_PAD_LEFT ) ),
				$a['show_labels'] ? '<span class="wcp-countdown__lbl">' . esc_html( $a['labels'][ $u ] ) . '</span>' : ''
			);
		}
		return $html . '</span>';
	}

	/* ------------------------------------------------------------------
	 * Cartes produits
	 * ------------------------------------------------------------------ */

	/** Options de carte, à partir des réglages Elementor (clés préfixées card_). */
	public static function card_options( array $s ) {
		$yes = function ( $key, $default = 'yes' ) use ( $s ) {
			return 'yes' === ( isset( $s[ $key ] ) ? $s[ $key ] : $default );
		};
		return array(
			'size'     => ! empty( $s['card_image_size'] ) ? sanitize_key( $s['card_image_size'] ) : 'woocommerce_thumbnail',
			'title'    => $yes( 'card_show_title', '' ),
			'price'    => $yes( 'card_show_price' ),
			'old'      => $yes( 'card_show_old_price' ),
			'cur'      => isset( $s['card_currency'] ) ? (string) $s['card_currency'] : '',
			'sub'      => isset( $s['card_sub_mode'] ) ? sanitize_key( $s['card_sub_mode'] ) : 'discount',
			'subtpl'   => isset( $s['card_sub_template'] ) ? (string) $s['card_sub_template'] : '{percent}% DE RÉDUCTION',
			'subtxt'   => isset( $s['card_sub_text'] ) ? (string) $s['card_sub_text'] : '',
			'flag'     => $yes( 'card_show_flag', '' ),
			'flagtpl'  => isset( $s['card_flag_template'] ) ? (string) $s['card_flag_template'] : '-{percent}%',
			'swap'     => $yes( 'card_hover_swap' ),
			'cart'     => $yes( 'card_show_cart', '' ),
			'timer'    => $yes( 'card_show_timer', '' ),
			'timerlbl' => isset( $s['card_timer_label'] ) ? (string) $s['card_timer_label'] : 'Fin dans',
			'progress' => $yes( 'card_show_progress', '' ),
			'progtpl'  => isset( $s['card_progress_template'] ) ? (string) $s['card_progress_template'] : '{sold} vendus',
			'stocktpl' => isset( $s['card_stock_template'] ) ? (string) $s['card_stock_template'] : 'Plus que {qty} en stock',
			'lowstock' => isset( $s['card_low_stock'] ) ? absint( $s['card_low_stock'] ) : 10,
		);
	}

	/** Ligne sous le prix (réduction, texte, étiquette, catégorie, stock). */
	public static function card_subline( $product, array $o, $pct ) {
		$fallback = '' !== $o['subtxt'] ? array( 'text', $o['subtxt'] ) : null;
		switch ( $o['sub'] ) {
			case 'discount':
				return $pct > 0 ? array( 'discount', str_replace( '{percent}', $pct, $o['subtpl'] ) ) : $fallback;
			case 'text':
				return $fallback;
			case 'tag':
				$tags = get_the_terms( $product->get_id(), 'product_tag' );
				return ( $tags && ! is_wp_error( $tags ) ) ? array( 'tag', '#' . $tags[0]->name ) : $fallback;
			case 'category':
				$cats = get_the_terms( $product->get_id(), 'product_cat' );
				return ( $cats && ! is_wp_error( $cats ) ) ? array( 'cat', $cats[0]->name ) : $fallback;
			case 'stock':
				$qty = $product->managing_stock() ? (int) $product->get_stock_quantity() : 0;
				return ( $qty > 0 && $qty <= $o['lowstock'] ) ? array( 'stock', str_replace( '{qty}', $qty, $o['stocktpl'] ) ) : $fallback;
		}
		return null;
	}

	public static function cart_button( $product ) {
		static $enqueued = false;
		if ( ! $enqueued && wp_script_is( 'wc-add-to-cart', 'registered' ) ) {
			wp_enqueue_script( 'wc-add-to-cart' );
			$enqueued = true;
		}
		$ajax    = $product->is_purchasable() && $product->is_in_stock() && $product->supports( 'ajax_add_to_cart' );
		$classes = 'wcp-card__cart product_type_' . $product->get_type() . ( $ajax ? ' add_to_cart_button ajax_add_to_cart' : '' );
		return sprintf(
			'<a href="%s" data-quantity="1" data-product_id="%d" data-product_sku="%s" class="%s" aria-label="%s" rel="nofollow">%s</a>',
			esc_url( $product->add_to_cart_url() ),
			$product->get_id(),
			esc_attr( $product->get_sku() ),
			esc_attr( $classes ),
			esc_attr( wp_strip_all_tags( $product->add_to_cart_description() ) ),
			self::icon( 'cart' )
		);
	}

	/**
	 * Rendu d'une carte produit.
	 *
	 * @param WC_Product $product Produit.
	 * @param array      $o       Options (voir card_options).
	 * @param bool       $eager   Image prioritaire (au-dessus de la ligne de flottaison).
	 */
	public static function render_card( $product, array $o, $eager = false ) {
		$name    = $product->get_name();
		$link    = $product->get_permalink();
		$pct     = self::discount_percent( $product );
		$img_att = array(
			'class'    => 'wcp-card__img',
			'loading'  => $eager ? 'eager' : 'lazy',
			'decoding' => 'async',
			'alt'      => $name,
		);
		if ( $eager ) {
			$img_att['fetchpriority'] = 'high';
		}
		$img_id = $product->get_image_id();
		$img    = $img_id ? wp_get_attachment_image( $img_id, $o['size'], false, $img_att ) : wc_placeholder_img( $o['size'], $img_att );

		$alt = '';
		if ( $o['swap'] ) {
			$gallery = $product->get_gallery_image_ids();
			if ( $gallery ) {
				$alt = wp_get_attachment_image(
					$gallery[0],
					$o['size'],
					false,
					array(
						'class'       => 'wcp-card__img wcp-card__img--alt',
						'loading'     => 'lazy',
						'decoding'    => 'async',
						'alt'         => '',
						'aria-hidden' => 'true',
					)
				);
			}
		}

		$html  = '<div class="wcp-card' . ( $alt ? ' has-alt' : '' ) . ( $pct > 0 ? ' is-sale' : '' ) . ( $product->is_in_stock() ? '' : ' is-oos' ) . '">';
		$html .= '<div class="wcp-card__mediawrap"><a class="wcp-card__media" href="' . esc_url( $link ) . '" aria-label="' . esc_attr( $name ) . '">' . $img . $alt;
		if ( $o['flag'] && $pct > 0 ) {
			$html .= '<span class="wcp-card__flag">' . esc_html( str_replace( '{percent}', $pct, $o['flagtpl'] ) ) . '</span>';
		}
		$html .= '</a>';
		if ( $o['cart'] ) {
			$html .= self::cart_button( $product );
		}
		$html .= '</div><div class="wcp-card__body">';

		if ( $o['title'] ) {
			$html .= '<a class="wcp-card__title" href="' . esc_url( $link ) . '">' . esc_html( $name ) . '</a>';
		}
		if ( $o['price'] ) {
			$html .= '<div class="wcp-card__price">' . self::price_html( $product, $o['old'], $o['cur'] ) . '</div>';
		}
		$sub = self::card_subline( $product, $o, $pct );
		if ( $sub ) {
			$html .= '<div class="wcp-card__sub wcp-card__sub--' . esc_attr( $sub[0] ) . '">' . esc_html( $sub[1] ) . '</div>';
		}
		if ( $o['timer'] ) {
			$end = self::sale_end_timestamp( $product );
			if ( $end ) {
				$html .= '<div class="wcp-card__timer"><span>' . esc_html( $o['timerlbl'] ) . '</span>' . self::countdown_html(
					$end,
					array(
						'on_end' => 'hide-parent',
						'class'  => 'wcp-countdown--mini',
					)
				) . '</div>';
			}
		}
		if ( $o['progress'] ) {
			$html .= self::progress_html( $product, $o['progtpl'] );
		}
		$html .= '</div></div>';

		return apply_filters( 'wcp_product_card_html', $html, $product, $o );
	}

	/** Barre « X vendus » basée sur les ventes et le stock géré. */
	public static function progress_html( $product, $template ) {
		$sold = (int) $product->get_total_sales();
		if ( $product->managing_stock() ) {
			$stock = max( 0, (int) $product->get_stock_quantity() );
			$total = $sold + $stock;
			$pct   = $total > 0 ? (int) round( $sold / $total * 100 ) : 0;
		} else {
			if ( $sold <= 0 ) {
				return '';
			}
			$pct = min( 95, 20 + $sold ); // Estimation visuelle sans gestion de stock.
		}
		return sprintf(
			'<div class="wcp-card__progress"><span class="wcp-card__bar"><i style="width:%d%%"></i></span><span class="wcp-card__sold">%s</span></div>',
			max( 4, min( 100, $pct ) ),
			esc_html( str_replace( '{sold}', number_format_i18n( $sold ), $template ) )
		);
	}

	/** Cartes squelettes pendant le chargement (évite les sauts de mise en page). */
	public static function skeleton_template() {
		return '<div class="wcp-card wcp-card--skeleton" aria-hidden="true"><div class="wcp-card__mediawrap"><span class="wcp-card__media"></span></div><div class="wcp-card__body"><span class="wcp-skel wcp-skel--price"></span><span class="wcp-skel wcp-skel--line"></span></div></div>';
	}

	/* ------------------------------------------------------------------
	 * Icônes SVG inline (aucune police d'icônes à charger)
	 * ------------------------------------------------------------------ */

	public static function icon( $name ) {
		$icons = array(
			'prev'  => '<path d="M15 18l-6-6 6-6"/>',
			'next'  => '<path d="M9 18l6-6-6-6"/>',
			'cart'  => '<path d="M6 6h15l-1.5 9h-12z"/><path d="M6 6L5 3H2"/><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/>',
			'bolt'  => '<path d="M13 2L4 14h7l-1 8 9-12h-7z" fill="currentColor" stroke="none"/>',
			'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		);
		if ( ! isset( $icons[ $name ] ) ) {
			return '';
		}
		return '<svg class="wcp-icon wcp-icon--' . $name . '" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $icons[ $name ] . '</svg>';
	}
}
