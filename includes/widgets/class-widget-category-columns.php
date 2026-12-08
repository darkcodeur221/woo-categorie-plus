<?php
/**
 * Widget « Colonnes de catégories » : présentation moderne des catégories
 * en colonnes (carte, image plein cadre ou mosaïque de produits), avec
 * sous-catégories, aperçu de produits avec prix et badges.
 *
 * @package WooCategoriePlus
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;

class WCP_Widget_Category_Columns extends WCP_Widget_Base {

	public function get_name() {
		return 'wcp-category-columns';
	}

	public function get_title() {
		return __( 'Colonnes de catégories', 'woo-categorie-plus' );
	}

	public function get_icon() {
		return 'eicon-column';
	}

	public function get_keywords() {
		return array( 'catégorie', 'colonnes', 'mosaïque', 'cartes', 'collection' );
	}

	protected function register_controls() {
		$this->register_skin_controls();

		$this->start_controls_section( 'section_categories', array( 'label' => __( 'Catégories', 'woo-categorie-plus' ) ) );

		$this->register_category_source_control( 'auto' );

		$r = new Repeater();
		$r->add_control(
			'category',
			array(
				'label'       => __( 'Catégorie', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::SELECT2,
				'options'     => WCP_Helpers::category_options(),
				'label_block' => true,
			)
		);
		$r->add_control(
			'label',
			array(
				'label' => __( 'Titre', 'woo-categorie-plus' ),
				'type'  => Controls_Manager::TEXT,
			)
		);
		$r->add_control(
			'subtitle',
			array(
				'label'       => __( 'Sur-titre', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Nouvelle collection', 'woo-categorie-plus' ),
			)
		);
		$r->add_control(
			'badge',
			array(
				'label'       => __( 'Badge', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Jusqu’à -50%', 'woo-categorie-plus' ),
			)
		);
		$r->add_control(
			'image',
			array(
				'label' => __( 'Image personnalisée', 'woo-categorie-plus' ),
				'type'  => Controls_Manager::MEDIA,
			)
		);
		$r->add_control(
			'link',
			array(
				'label' => __( 'Lien personnalisé', 'woo-categorie-plus' ),
				'type'  => Controls_Manager::URL,
			)
		);
		$r->add_control(
			'accent',
			array(
				'label'     => __( 'Couleur d’accent', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => '--wcp-accent: {{VALUE}};' ),
			)
		);
		$r->add_control(
			'bg',
			array(
				'label'     => __( 'Fond de la colonne', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}}' => '--wcp-col-bg: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'cat_items',
			array(
				'label'       => __( 'Colonnes', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => array( array(), array(), array(), array() ),
				'title_field' => '{{{ label ? label : ( category ? "Catégorie #" + category : "Choisir une catégorie" ) }}}',
				'condition'   => array( 'cat_source' => 'manual' ),
			)
		);

		$this->register_auto_category_controls( 4 );
		$this->end_controls_section();

		$this->start_controls_section( 'section_cols_layout', array( 'label' => __( 'Présentation', 'woo-categorie-plus' ) ) );

		$this->add_control(
			'style',
			array(
				'label'   => __( 'Style', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'card',
				'options' => array(
					'card'    => __( 'Carte (image + infos)', 'woo-categorie-plus' ),
					'overlay' => __( 'Image plein cadre', 'woo-categorie-plus' ),
					'mosaic'  => __( 'Mosaïque de produits', 'woo-categorie-plus' ),
				),
			)
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Colonnes', 'woo-categorie-plus' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 6,
				'default'        => 4,
				'tablet_default' => 2,
				'mobile_default' => 1,
				'selectors'      => array( '{{WRAPPER}} .wcp-colcats' => '--wcp-cols: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'mobile_scroll',
			array(
				'label'        => __( 'Défilement horizontal sur mobile', 'woo-categorie-plus' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => 'yes',
				'prefix_class' => 'wcp-mscroll-',
			)
		);
		$this->add_control(
			'image_ratio',
			array(
				'label'     => __( 'Format de l’image', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '4 / 5',
				'options'   => array(
					'1 / 1' => '1:1',
					'4 / 5' => '4:5',
					'3 / 4' => '3:4',
					'2 / 3' => '2:3',
					'16 / 9' => '16:9',
				),
				'selectors' => array( '{{WRAPPER}} .wcp-colcat__media' => 'aspect-ratio: {{VALUE}};' ),
				'condition' => array( 'style' => 'card' ),
			)
		);
		$this->add_responsive_control(
			'overlay_height',
			array(
				'label'      => __( 'Hauteur', 'woo-categorie-plus' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'vh' ),
				'range'      => array(
					'px' => array( 'min' => 200, 'max' => 900 ),
					'vh' => array( 'min' => 20, 'max' => 100 ),
				),
				'default'    => array(
					'size' => 460,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .wcp-colcats--overlay .wcp-colcat' => 'min-height: {{SIZE}}{{UNIT}};' ),
				'condition'  => array( 'style' => 'overlay' ),
			)
		);
		$this->add_control(
			'show_count',
			array(
				'label'   => __( 'Nombre de produits', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_control(
			'count_suffix',
			array(
				'label'     => __( 'Suffixe', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'articles', 'woo-categorie-plus' ),
				'condition' => array( 'show_count' => 'yes' ),
			)
		);
		$this->add_control(
			'show_subcats',
			array(
				'label'   => __( 'Sous-catégories (pastilles)', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_control(
			'subcats_limit',
			array(
				'label'     => __( 'Nombre de sous-catégories', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 4,
				'min'       => 1,
				'max'       => 20,
				'condition' => array( 'show_subcats' => 'yes' ),
			)
		);
		$this->add_control(
			'show_products',
			array(
				'label'     => __( 'Aperçu de produits avec prix', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'separator' => 'before',
			)
		);
		$this->add_control(
			'products_count',
			array(
				'label'       => __( 'Nombre de produits', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 3,
				'min'         => 1,
				'max'         => 8,
				'description' => __( 'Mosaïque : 4 conseillé.', 'woo-categorie-plus' ),
				'condition'   => array( 'show_products' => 'yes' ),
			)
		);
		$this->add_control(
			'products_source',
			array(
				'label'     => __( 'Produits affichés', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'best_selling',
				'options'   => array(
					'recent'       => __( 'Nouveautés', 'woo-categorie-plus' ),
					'best_selling' => __( 'Meilleures ventes', 'woo-categorie-plus' ),
					'sale'         => __( 'En promotion', 'woo-categorie-plus' ),
					'featured'     => __( 'Mis en avant', 'woo-categorie-plus' ),
				),
				'condition' => array( 'show_products' => 'yes' ),
			)
		);
		$this->add_control(
			'currency',
			array(
				'label'       => __( 'Symbole monétaire personnalisé', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'CA$',
				'condition'   => array( 'show_products' => 'yes' ),
			)
		);
		$this->add_control(
			'button_text',
			array(
				'label'     => __( 'Texte du bouton', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Découvrir', 'woo-categorie-plus' ),
				'separator' => 'before',
			)
		);
		$this->end_controls_section();

		/* --------- Style --------- */
		$this->start_controls_section(
			'section_style_col',
			array(
				'label' => __( 'Colonnes', 'woo-categorie-plus' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'col_bg',
			array(
				'label'     => __( 'Fond', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-colcats' => '--wcp-col-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'accent_color',
			array(
				'label'     => __( 'Couleur d’accent', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-colcats' => '--wcp-accent: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'col_radius',
			array(
				'label'      => __( 'Arrondi', 'woo-categorie-plus' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .wcp-colcats' => '--wcp-col-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'col_gap',
			array(
				'label'      => __( 'Espacement', 'woo-categorie-plus' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .wcp-colcats' => '--wcp-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'col_shadow',
				'selector' => '{{WRAPPER}} .wcp-colcat',
			)
		);
		$this->add_control(
			'overlay_color',
			array(
				'label'     => __( 'Couleur du dégradé', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-colcats' => '--wcp-overlay: {{VALUE}};' ),
				'condition' => array( 'style' => 'overlay' ),
			)
		);
		$this->add_control( 'h_title', array( 'label' => __( 'Titre', 'woo-categorie-plus' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typo',
				'selector' => '{{WRAPPER}} .wcp-colcat__title',
			)
		);
		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Couleur', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-colcat__title, {{WRAPPER}} .wcp-colcat__title a' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'sub_typo',
				'label'    => __( 'Sur-titre', 'woo-categorie-plus' ),
				'selector' => '{{WRAPPER}} .wcp-colcat__sub',
			)
		);
		$this->add_control( 'h_btn', array( 'label' => __( 'Bouton & pastilles', 'woo-categorie-plus' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control(
			'btn_bg',
			array(
				'label'     => __( 'Fond du bouton', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-colcat__btn' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'btn_color',
			array(
				'label'     => __( 'Texte du bouton', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-colcat__btn' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'chip_bg',
			array(
				'label'     => __( 'Fond des pastilles', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-chip' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'chip_color',
			array(
				'label'     => __( 'Texte des pastilles', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-chip' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'price_color',
			array(
				'label'     => __( 'Couleur des prix', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp' => '--wcp-price: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	private function mini_products( $term, $s ) {
		if ( ! $term || ! $this->yes( $s, 'show_products' ) ) {
			return '';
		}
		$result = WCP_Helpers::query_page(
			array(
				'source'     => $s['products_source'],
				'categories' => array( $term->term_id ),
				'fallback'   => true,
			),
			1,
			max( 1, (int) $s['products_count'] )
		);
		if ( ! $result['products'] ) {
			return '';
		}
		$size = 'mosaic' === $s['style'] ? 'woocommerce_thumbnail' : 'thumbnail';
		$html = '<div class="wcp-colcat__minis">';
		foreach ( $result['products'] as $p ) {
			$img_id = $p->get_image_id();
			$img    = $img_id
				? wp_get_attachment_image(
					$img_id,
					$size,
					false,
					array(
						'loading'  => 'lazy',
						'decoding' => 'async',
						'alt'      => $p->get_name(),
					)
				)
				: wc_placeholder_img( $size );
			$html  .= '<a class="wcp-mini" href="' . esc_url( $p->get_permalink() ) . '"><span class="wcp-mini__img">' . $img . '</span><span class="wcp-mini__price">' . WCP_Helpers::price_html( $p, false, $s['currency'] ) . '</span></a>';
		}
		return $html . '</div>';
	}

	private function subcats( $term, $s ) {
		if ( ! $term || ! $this->yes( $s, 'show_subcats' ) ) {
			return '';
		}
		$children = get_terms(
			array(
				'taxonomy'               => 'product_cat',
				'parent'                 => $term->term_id,
				'number'                 => max( 1, (int) $s['subcats_limit'] ),
				'hide_empty'             => true,
				'update_term_meta_cache' => false,
			)
		);
		if ( is_wp_error( $children ) || ! $children ) {
			return '';
		}
		$html = '<div class="wcp-colcat__chips">';
		foreach ( $children as $child ) {
			$html .= '<a class="wcp-chip" href="' . esc_url( $this->term_url( $child ) ) . '">' . esc_html( $child->name ) . '</a>';
		}
		return $html . '</div>';
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = $this->resolve_categories( $s );

		if ( ! $items ) {
			$this->editor_notice( __( 'Aucune catégorie à afficher.', 'woo-categorie-plus' ) );
			return;
		}

		$style = in_array( $s['style'], array( 'card', 'overlay', 'mosaic' ), true ) ? $s['style'] : 'card';
		echo '<div class="wcp wcp-colcats wcp-colcats--' . esc_attr( $style ) . '">';

		foreach ( $items as $i => $cat ) {
			$item_cls = ! empty( $cat['item']['_id'] ) ? ' elementor-repeater-item-' . $cat['item']['_id'] : '';
			$href     = $this->link_attrs( 'col_link_' . $i, $cat['link'] );
			$sub      = ! empty( $cat['item']['subtitle'] ) ? $cat['item']['subtitle'] : '';
			$badge    = ! empty( $cat['item']['badge'] ) ? '<span class="wcp-colcat__badge">' . esc_html( $cat['item']['badge'] ) . '</span>' : '';
			$count    = ( $this->yes( $s, 'show_count' ) && $cat['term'] ) ? '<span class="wcp-colcat__count">' . esc_html( number_format_i18n( $cat['count'] ) . ' ' . $s['count_suffix'] ) . '</span>' : '';
			$btn      = '' !== $s['button_text'] ? '<a class="wcp-colcat__btn" ' . $href . '>' . esc_html( $s['button_text'] ) . WCP_Helpers::icon( 'arrow' ) . '</a>' : '';
			$img      = WCP_Helpers::term_image_tag(
				$cat['term'] ? $cat['term']->term_id : 0,
				'overlay' === $style ? 'large' : 'woocommerce_single',
				$cat['media'],
				array( 'loading' => $i < 4 ? 'eager' : 'lazy' )
			);

			echo '<article class="wcp-colcat' . esc_attr( $item_cls ) . '" style="--wcp-tint:' . esc_attr( $this->tint( $i ) ) . '">';

			if ( 'mosaic' === $style ) {
				echo '<header class="wcp-colcat__head"><div>';
				if ( $sub ) {
					echo '<span class="wcp-colcat__sub">' . esc_html( $sub ) . '</span>';
				}
				echo '<h3 class="wcp-colcat__title"><a ' . $href . '>' . esc_html( $cat['name'] ) . '</a></h3>' . $count; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '</div>' . $badge . '</header>'; // phpcs:ignore WordPress.Security.EscapeOutput
				$minis = $this->mini_products( $cat['term'], $s );
				echo $minis ? $minis : '<a class="wcp-colcat__media" ' . $href . '>' . $img . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo $this->subcats( $cat['term'], $s ) . $btn; // phpcs:ignore WordPress.Security.EscapeOutput
			} elseif ( 'overlay' === $style ) {
				echo '<a class="wcp-colcat__media" ' . $href . ' tabindex="-1" aria-hidden="true">' . $img . '</a>' . $badge; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<div class="wcp-colcat__body">';
				if ( $sub ) {
					echo '<span class="wcp-colcat__sub">' . esc_html( $sub ) . '</span>';
				}
				echo '<h3 class="wcp-colcat__title"><a ' . $href . '>' . esc_html( $cat['name'] ) . '</a></h3>' . $count; // phpcs:ignore WordPress.Security.EscapeOutput
				echo $this->subcats( $cat['term'], $s ) . $btn . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			} else {
				echo '<a class="wcp-colcat__media" ' . $href . ' tabindex="-1" aria-hidden="true">' . $img . '</a>' . $badge; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<div class="wcp-colcat__body">';
				if ( $sub ) {
					echo '<span class="wcp-colcat__sub">' . esc_html( $sub ) . '</span>';
				}
				echo '<h3 class="wcp-colcat__title"><a ' . $href . '>' . esc_html( $cat['name'] ) . '</a></h3>' . $count; // phpcs:ignore WordPress.Security.EscapeOutput
				echo $this->subcats( $cat['term'], $s ) . $this->mini_products( $cat['term'], $s ) . $btn . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}

			echo '</article>';
		}

		echo '</div>';
	}
}
