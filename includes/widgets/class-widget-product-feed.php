<?php
/**
 * Widget « Flux produits » : grille de produits type « Pour vous » avec
 * défilement infini, bouton « Voir plus » et filtres par noms de catégories.
 *
 * @package WooCategoriePlus
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

class WCP_Widget_Product_Feed extends WCP_Widget_Base {

	public function get_name() {
		return 'wcp-product-feed';
	}

	public function get_title() {
		return __( 'Flux produits (défilement infini)', 'woo-categorie-plus' );
	}

	public function get_icon() {
		return 'eicon-products-archive';
	}

	public function get_keywords() {
		return array( 'infinite', 'scroll', 'infini', 'produits', 'grille', 'pour vous', 'filtre' );
	}

	protected function register_controls() {
		$this->register_skin_controls();

		$this->start_controls_section( 'section_header', array( 'label' => __( 'En-tête & filtres', 'woo-categorie-plus' ) ) );
		$this->add_control(
			'heading',
			array(
				'label'   => __( 'Titre', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Pour vous', 'woo-categorie-plus' ),
			)
		);
		$this->add_control(
			'filter_cats',
			array(
				'label'       => __( 'Filtres par catégorie', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => WCP_Helpers::category_options(),
				'description' => __( 'Affiche le nom de ces catégories en pastilles cliquables qui filtrent le flux sans recharger la page.', 'woo-categorie-plus' ),
			)
		);
		$this->add_control(
			'filter_all',
			array(
				'label'     => __( 'Libellé « Tout »', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Tout', 'woo-categorie-plus' ),
				'condition' => array( 'filter_cats!' => array() ),
			)
		);
		$this->add_control(
			'sticky_filters',
			array(
				'label'        => __( 'Filtres collants au défilement', 'woo-categorie-plus' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'prefix_class' => 'wcp-sticky-',
				'condition'    => array( 'filter_cats!' => array() ),
			)
		);
		$this->end_controls_section();

		$this->register_query_controls(
			array(
				'limit'  => 20,
				'source' => 'recent',
			)
		);
		$this->register_layout_controls(
			array(
				'layout'  => 'grid',
				'desktop' => 5,
				'tablet'  => 3,
				'mobile'  => 2,
			)
		);
		$this->register_pagination_controls( 'infinite' );
		$this->register_card_controls(
			array(
				'title'    => 'yes',
				'flag'     => 'yes',
				'sub_mode' => 'tag',
				'cart'     => 'yes',
			)
		);

		$this->start_controls_section(
			'section_style_head',
			array(
				'label' => __( 'En-tête & filtres', 'woo-categorie-plus' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'heading_typo',
				'selector' => '{{WRAPPER}} .wcp-feedw__heading',
			)
		);
		$this->add_control(
			'heading_color',
			array(
				'label'     => __( 'Couleur du titre', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-feedw__heading' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'chip_active_bg',
			array(
				'label'     => __( 'Fond du filtre actif', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-bar' => '--wcp-bar-active-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'chip_active_color',
			array(
				'label'     => __( 'Texte du filtre actif', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-bar' => '--wcp-bar-active-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'sticky_bg',
			array(
				'label'     => __( 'Fond des filtres collants', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-feedw__filters' => '--wcp-sticky-bg: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->register_card_style_controls();
		$this->register_nav_style_controls();
	}

	protected function render() {
		$s      = $this->get_settings_for_display();
		$result = WCP_Helpers::query_page( $this->query_args( $s ), 1, $this->per_page( $s ) );
		$cats   = WCP_Helpers::parse_ids( isset( $s['filter_cats'] ) ? $s['filter_cats'] : array() );

		echo '<div class="wcp wcp-feedw">';

		if ( '' !== $s['heading'] || $cats ) {
			echo '<div class="wcp-feedw__top">';
			if ( '' !== $s['heading'] ) {
				echo '<h3 class="wcp-feedw__heading">' . esc_html( $s['heading'] ) . '</h3>';
			}
			if ( $cats ) {
				$options = WCP_Helpers::category_options();
				echo '<div class="wcp-feedw__filters wcp-bar wcp-bar--pills"><div class="wcp-bar__list" role="group" aria-label="' . esc_attr__( 'Filtrer par catégorie', 'woo-categorie-plus' ) . '">';
				if ( '' !== $s['filter_all'] ) {
					echo '<button type="button" class="wcp-bar__item is-active" data-cat="0" aria-pressed="true">' . esc_html( $s['filter_all'] ) . '</button>';
				}
				foreach ( $cats as $cid ) {
					if ( ! isset( $options[ $cid ] ) ) {
						continue;
					}
					echo '<button type="button" class="wcp-bar__item" data-cat="' . (int) $cid . '" aria-pressed="false">' . esc_html( trim( $options[ $cid ], '— ' ) ) . '</button>';
				}
				echo '</div></div>';
			}
			echo '</div>';
		}

		if ( ! $result['products'] ) {
			$this->editor_notice( __( 'Aucun produit trouvé pour ces critères.', 'woo-categorie-plus' ) );
		}
		$this->render_products(
			$s,
			$result,
			array(
				'cats'  => $cats,
				'eager' => 0,
			)
		);

		echo '</div>';
	}
}
