<?php
/**
 * Widget « Grille de catégories » : vignettes rondes/arrondies + nom,
 * en grille ou en carrousel paginé sur plusieurs lignes.
 *
 * @package WooCategoriePlus
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Border;
use Elementor\Repeater;

class WCP_Widget_Category_Grid extends WCP_Widget_Base {

	public function get_name() {
		return 'wcp-category-grid';
	}

	public function get_title() {
		return __( 'Grille de catégories', 'woo-categorie-plus' );
	}

	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	public function get_keywords() {
		return array( 'catégorie', 'category', 'woocommerce', 'cercle', 'grille', 'carrousel' );
	}

	protected function register_controls() {
		$this->register_skin_controls();

		/* --------- Contenu : catégories --------- */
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
				'label'       => __( 'Nom affiché', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Nom de la catégorie', 'woo-categorie-plus' ),
			)
		);
		$r->add_control(
			'image',
			array(
				'label'       => __( 'Image personnalisée', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::MEDIA,
				'description' => __( 'Vide = image de la catégorie. Astuce : un PNG détouré rend très bien.', 'woo-categorie-plus' ),
			)
		);
		$r->add_control(
			'link',
			array(
				'label'       => __( 'Lien personnalisé', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => __( 'Vide = page de la catégorie', 'woo-categorie-plus' ),
			)
		);
		$r->add_control(
			'badge',
			array(
				'label'       => __( 'Badge', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => __( 'Nouveau, -30%…', 'woo-categorie-plus' ),
			)
		);
		$r->add_control(
			'badge_color',
			array(
				'label'     => __( 'Couleur du badge', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}} .wcp-cat__badge' => 'background-color: {{VALUE}};' ),
			)
		);
		$r->add_control(
			'bg_color',
			array(
				'label'     => __( 'Fond de la vignette', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} {{CURRENT_ITEM}} .wcp-cat__media' => '--wcp-tint: {{VALUE}}; background-color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			'cat_items',
			array(
				'label'       => __( 'Catégories (glisser pour réordonner)', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => array( array(), array(), array(), array() ),
				'title_field' => '{{{ label ? label : ( category ? "Catégorie #" + category : "Choisir une catégorie" ) }}}',
				'condition'   => array( 'cat_source' => 'manual' ),
			)
		);

		$this->register_auto_category_controls( 16 );

		$this->end_controls_section();

		/* --------- Contenu : mise en page --------- */
		$this->start_controls_section( 'section_cat_layout', array( 'label' => __( 'Mise en page', 'woo-categorie-plus' ) ) );

		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Disposition', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::CHOOSE,
				'default' => 'carousel',
				'toggle'  => false,
				'options' => array(
					'grid'     => array(
						'title' => __( 'Grille', 'woo-categorie-plus' ),
						'icon'  => 'eicon-gallery-grid',
					),
					'carousel' => array(
						'title' => __( 'Carrousel', 'woo-categorie-plus' ),
						'icon'  => 'eicon-slider-push',
					),
				),
			)
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Colonnes', 'woo-categorie-plus' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 12,
				'default'        => 8,
				'tablet_default' => 5,
				'mobile_default' => 4,
				'selectors'      => array( '{{WRAPPER}} .wcp-catgrid' => '--wcp-cols: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'rows',
			array(
				'label'     => __( 'Lignes par page', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'max'       => 4,
				'default'   => 2,
				'condition' => array( 'layout' => 'carousel' ),
			)
		);
		$this->add_control(
			'show_arrows',
			array(
				'label'     => __( 'Flèches', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => array( 'layout' => 'carousel' ),
			)
		);
		$this->add_control(
			'show_dots',
			array(
				'label'     => __( 'Points de pagination', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => '',
				'condition' => array( 'layout' => 'carousel' ),
			)
		);
		$this->add_control(
			'shape',
			array(
				'label'     => __( 'Forme de la vignette', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'squircle',
				'separator' => 'before',
				'options'   => array(
					'circle'   => __( 'Cercle', 'woo-categorie-plus' ),
					'squircle' => __( 'Carré très arrondi', 'woo-categorie-plus' ),
					'rounded'  => __( 'Carré arrondi', 'woo-categorie-plus' ),
					'square'   => __( 'Carré', 'woo-categorie-plus' ),
					'portrait' => __( 'Portrait (carte)', 'woo-categorie-plus' ),
					'blob'     => __( 'Galet organique', 'woo-categorie-plus' ),
				),
			)
		);
		$this->add_control(
			'tints',
			array(
				'label'       => __( 'Teintes pastel', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => __( 'Un fond pastel différent pour chaque vignette.', 'woo-categorie-plus' ),
			)
		);
		$this->add_control(
			'fit',
			array(
				'label'   => __( 'Cadrage', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'cover',
				'options' => array(
					'cover'   => __( 'Remplir', 'woo-categorie-plus' ),
					'contain' => __( 'Contenir (PNG détouré)', 'woo-categorie-plus' ),
				),
			)
		);
		$this->add_control(
			'image_size',
			array(
				'label'   => __( 'Taille d’image', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'woocommerce_thumbnail',
				'options' => array(
					'thumbnail'             => __( 'Miniature', 'woo-categorie-plus' ),
					'woocommerce_thumbnail' => __( 'Vignette WooCommerce', 'woo-categorie-plus' ),
					'medium'                => __( 'Moyenne', 'woo-categorie-plus' ),
					'medium_large'          => __( 'Moyenne-grande', 'woo-categorie-plus' ),
				),
			)
		);
		$this->add_control(
			'hover',
			array(
				'label'   => __( 'Effet au survol', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'lift',
				'options' => array(
					'lift' => __( 'Soulever', 'woo-categorie-plus' ),
					'zoom' => __( 'Zoom image', 'woo-categorie-plus' ),
					'ring' => __( 'Anneau coloré', 'woo-categorie-plus' ),
					'none' => __( 'Aucun', 'woo-categorie-plus' ),
				),
			)
		);
		$this->add_control(
			'show_count',
			array(
				'label'   => __( 'Nombre de produits', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => '',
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
			'align',
			array(
				'label'     => __( 'Alignement du texte', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'center',
				'options'   => array(
					'left'   => array(
						'title' => __( 'Gauche', 'woo-categorie-plus' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => __( 'Centre', 'woo-categorie-plus' ),
						'icon'  => 'eicon-text-align-center',
					),
				),
				'prefix_class' => 'wcp-align-',
			)
		);

		$this->end_controls_section();

		/* --------- Style : vignettes --------- */
		$this->start_controls_section(
			'section_style_media',
			array(
				'label' => __( 'Vignettes', 'woo-categorie-plus' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'media_size',
			array(
				'label'      => __( 'Taille', 'woo-categorie-plus' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', '%' ),
				'range'      => array(
					'px' => array( 'min' => 40, 'max' => 260 ),
					'%'  => array( 'min' => 30, 'max' => 100 ),
				),
				'default'    => array(
					'size' => 104,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .wcp-catgrid' => '--wcp-cat-size: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'media_bg',
			array(
				'label'     => __( 'Fond', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'description' => __( 'Utilisé si les teintes pastel sont désactivées.', 'woo-categorie-plus' ),
				'selectors' => array( '{{WRAPPER}} .wcp-catgrid' => '--wcp-cat-bg: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'media_padding',
			array(
				'label'      => __( 'Marge interne de l’image', 'woo-categorie-plus' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors'  => array( '{{WRAPPER}} .wcp-cat__media img' => 'padding: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'ring_color',
			array(
				'label'     => __( 'Couleur de l’anneau / accent', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-catgrid' => '--wcp-accent: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'media_border',
				'selector' => '{{WRAPPER}} .wcp-cat__media',
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'media_shadow',
				'selector' => '{{WRAPPER}} .wcp-cat__media',
			)
		);
		$this->add_responsive_control(
			'col_gap',
			array(
				'label'      => __( 'Espace entre colonnes', 'woo-categorie-plus' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .wcp-catgrid' => '--wcp-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'row_gap',
			array(
				'label'      => __( 'Espace entre lignes', 'woo-categorie-plus' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
				'selectors'  => array( '{{WRAPPER}} .wcp-catgrid' => '--wcp-row-gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();

		/* --------- Style : textes --------- */
		$this->start_controls_section(
			'section_style_label',
			array(
				'label' => __( 'Noms & badges', 'woo-categorie-plus' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'label_typo',
				'selector' => '{{WRAPPER}} .wcp-cat__label',
			)
		);
		$this->add_control(
			'label_color',
			array(
				'label'     => __( 'Couleur', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-cat__label' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'label_hover_color',
			array(
				'label'     => __( 'Couleur au survol', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-cat:hover .wcp-cat__label' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'label_spacing',
			array(
				'label'      => __( 'Espace image / nom', 'woo-categorie-plus' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 30 ) ),
				'selectors'  => array( '{{WRAPPER}} .wcp-cat__label' => 'margin-top: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'count_color',
			array(
				'label'     => __( 'Couleur du nombre', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-cat__count' => 'color: {{VALUE}};' ),
				'condition' => array( 'show_count' => 'yes' ),
			)
		);
		$this->add_control(
			'badge_bg',
			array(
				'label'     => __( 'Fond des badges', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .wcp-cat__badge' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'badge_text',
			array(
				'label'     => __( 'Texte des badges', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-cat__badge' => 'color: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->register_nav_style_controls();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = $this->resolve_categories( $s );

		if ( ! $items ) {
			$this->editor_notice( __( 'Aucune catégorie à afficher : choisissez des catégories ou vérifiez qu’elles contiennent des produits.', 'woo-categorie-plus' ) );
			return;
		}

		$carousel = 'carousel' === $s['layout'];
		$classes  = array(
			'wcp',
			'wcp-catgrid',
			'wcp-catgrid--' . ( $carousel ? 'carousel' : 'grid' ),
			'wcp-shape-' . sanitize_html_class( $s['shape'] ),
			'wcp-fit-' . sanitize_html_class( $s['fit'] ),
			'wcp-hover-' . sanitize_html_class( $s['hover'] ),
			$this->yes( $s, 'tints' ) ? 'wcp-tints' : '',
		);

		printf(
			'<div class="%s" data-rows="%d">',
			esc_attr( implode( ' ', $classes ) ),
			$carousel ? max( 1, (int) $s['rows'] ) : 0
		);

		if ( $carousel && $this->yes( $s, 'show_arrows' ) ) {
			echo $this->arrow( 'prev', __( 'Précédent', 'woo-categorie-plus' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}

		echo '<div class="wcp-catgrid__viewport"><div class="wcp-catgrid__track">';

		foreach ( $items as $i => $cat ) {
			$item_id = ! empty( $cat['item']['_id'] ) ? ' elementor-repeater-item-' . $cat['item']['_id'] : '';
			$img     = WCP_Helpers::term_image_tag(
				$cat['term'] ? $cat['term']->term_id : 0,
				$s['image_size'],
				$cat['media'],
				array(
					'alt'     => '',
					'loading' => $i < 8 ? 'eager' : 'lazy',
				)
			);

			echo '<a class="wcp-cat' . esc_attr( $item_id ) . '" style="--wcp-tint:' . esc_attr( $this->tint( $i ) ) . '" ' . $this->link_attrs( 'cat_link_' . $i, $cat['link'] ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<span class="wcp-cat__media">' . $img; // phpcs:ignore WordPress.Security.EscapeOutput
			if ( ! empty( $cat['item']['badge'] ) ) {
				echo '<span class="wcp-cat__badge">' . esc_html( $cat['item']['badge'] ) . '</span>';
			}
			echo '</span>';
			echo '<span class="wcp-cat__label">' . esc_html( $cat['name'] ) . '</span>';
			if ( $this->yes( $s, 'show_count' ) && $cat['term'] ) {
				echo '<span class="wcp-cat__count">' . esc_html( number_format_i18n( $cat['count'] ) . ' ' . $s['count_suffix'] ) . '</span>';
			}
			echo '</a>';
		}

		echo '</div></div>';

		if ( $carousel && $this->yes( $s, 'show_arrows' ) ) {
			echo $this->arrow( 'next', __( 'Suivant', 'woo-categorie-plus' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( $carousel && $this->yes( $s, 'show_dots' ) ) {
			echo '<div class="wcp-dots" role="tablist"></div>';
		}

		echo '</div>';
	}
}
