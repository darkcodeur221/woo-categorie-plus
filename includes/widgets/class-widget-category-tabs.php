<?php
/**
 * Widget « Onglets de catégories » : les noms de plusieurs catégories en
 * onglets ; chaque onglet affiche ses produits. Les onglets non visibles
 * sont chargés à la demande (AJAX) pour une page plus légère.
 *
 * @package WooCategoriePlus
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

class WCP_Widget_Category_Tabs extends WCP_Widget_Base {

	public function get_name() {
		return 'wcp-category-tabs';
	}

	public function get_title() {
		return __( 'Onglets de catégories', 'woo-categorie-plus' );
	}

	public function get_icon() {
		return 'eicon-tabs';
	}

	public function get_keywords() {
		return array( 'onglets', 'tabs', 'catégories', 'produits', 'filtre' );
	}

	protected function register_controls() {
		$this->register_skin_controls();

		$this->start_controls_section( 'section_categories', array( 'label' => __( 'Onglets', 'woo-categorie-plus' ) ) );

		$this->add_control(
			'heading',
			array(
				'label'   => __( 'Titre de section', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Tendances par catégorie', 'woo-categorie-plus' ),
			)
		);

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
				'label' => __( 'Nom de l’onglet', 'woo-categorie-plus' ),
				'type'  => Controls_Manager::TEXT,
			)
		);
		$this->add_control(
			'cat_items',
			array(
				'label'       => __( 'Onglets', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => array( array(), array(), array() ),
				'title_field' => '{{{ label ? label : ( category ? "Catégorie #" + category : "Choisir une catégorie" ) }}}',
				'condition'   => array( 'cat_source' => 'manual' ),
			)
		);
		$this->register_auto_category_controls( 6 );

		$this->add_control(
			'all_tab',
			array(
				'label'       => __( 'Onglet « Tout »', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Tout', 'woo-categorie-plus' ),
				'description' => __( 'Vide = pas d’onglet « Tout ».', 'woo-categorie-plus' ),
				'separator'   => 'before',
			)
		);
		$this->add_control(
			'tabs_style',
			array(
				'label'   => __( 'Style des onglets', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'pills',
				'options' => array(
					'pills'     => __( 'Pastilles', 'woo-categorie-plus' ),
					'underline' => __( 'Soulignés', 'woo-categorie-plus' ),
				),
			)
		);
		$this->add_control(
			'tabs_align',
			array(
				'label'     => __( 'Alignement', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::CHOOSE,
				'default'   => 'flex-start',
				'options'   => array(
					'flex-start' => array(
						'title' => __( 'Gauche', 'woo-categorie-plus' ),
						'icon'  => 'eicon-h-align-left',
					),
					'center'     => array(
						'title' => __( 'Centre', 'woo-categorie-plus' ),
						'icon'  => 'eicon-h-align-center',
					),
				),
				'selectors' => array( '{{WRAPPER}} .wcp-tabs__nav' => 'justify-content: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'view_all_text',
			array(
				'label'       => __( 'Lien « Voir la catégorie »', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Voir toute la catégorie', 'woo-categorie-plus' ),
				'description' => __( 'Vide = pas de lien.', 'woo-categorie-plus' ),
			)
		);
		$this->add_control(
			'lazy_tabs',
			array(
				'label'       => __( 'Charger les onglets à la demande', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => __( 'Optimisation : seul le 1er onglet est rendu au chargement de la page.', 'woo-categorie-plus' ),
			)
		);
		$this->end_controls_section();

		$this->register_query_controls(
			array(
				'label'           => __( 'Produits de chaque onglet', 'woo-categorie-plus' ),
				'limit'           => 8,
				'with_categories' => false,
			)
		);
		$this->register_layout_controls();
		$this->register_pagination_controls( 'button' );
		$this->register_card_controls(
			array(
				'title'    => 'yes',
				'sub_mode' => 'tag',
			)
		);

		$this->start_controls_section(
			'section_style_tabs',
			array(
				'label' => __( 'Onglets', 'woo-categorie-plus' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'heading_color',
			array(
				'label'     => __( 'Couleur du titre', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-tabs__heading' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'heading_typo',
				'label'    => __( 'Titre', 'woo-categorie-plus' ),
				'selector' => '{{WRAPPER}} .wcp-tabs__heading',
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'tab_typo',
				'label'    => __( 'Onglets', 'woo-categorie-plus' ),
				'selector' => '{{WRAPPER}} .wcp-tab',
			)
		);
		$this->add_control(
			'tab_color',
			array(
				'label'     => __( 'Texte', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-tabs' => '--wcp-bar-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'tab_bg',
			array(
				'label'     => __( 'Fond', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-tabs' => '--wcp-bar-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'tab_active_color',
			array(
				'label'     => __( 'Texte actif', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-tabs' => '--wcp-bar-active-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'tab_active_bg',
			array(
				'label'     => __( 'Fond actif / soulignement', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-tabs' => '--wcp-bar-active-bg: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->register_card_style_controls();
		$this->register_nav_style_controls();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$cats = array_values(
			array_filter(
				$this->resolve_categories( $s ),
				function ( $c ) {
					return null !== $c['term'];
				}
			)
		);

		if ( ! $cats ) {
			$this->editor_notice( __( 'Aucune catégorie à afficher.', 'woo-categorie-plus' ) );
			return;
		}

		$tabs = array();
		if ( '' !== $s['all_tab'] ) {
			$tabs[] = array(
				'label' => $s['all_tab'],
				'ids'   => wp_list_pluck( wp_list_pluck( $cats, 'term' ), 'term_id' ),
				'url'   => wc_get_page_permalink( 'shop' ),
			);
		}
		foreach ( $cats as $c ) {
			$tabs[] = array(
				'label' => $c['name'],
				'ids'   => array( $c['term']->term_id ),
				'url'   => $c['link']['url'],
			);
		}

		$uid  = 'wcp-tabs-' . $this->get_id();
		$lazy = $this->yes( $s, 'lazy_tabs' ) && ! $this->is_editor();

		echo '<div class="wcp wcp-tabs wcp-tabs--' . esc_attr( $s['tabs_style'] ) . '">';
		echo '<div class="wcp-tabs__top">';
		if ( '' !== $s['heading'] ) {
			echo '<h3 class="wcp-tabs__heading">' . esc_html( $s['heading'] ) . '</h3>';
		}
		echo '<div class="wcp-tabs__nav" role="tablist">';
		foreach ( $tabs as $i => $tab ) {
			printf(
				'<button type="button" class="wcp-tab%1$s" role="tab" id="%2$s-t%3$d" aria-controls="%2$s-p%3$d" aria-selected="%4$s" tabindex="%5$d">%6$s</button>',
				0 === $i ? ' is-active' : '',
				esc_attr( $uid ),
				(int) $i,
				0 === $i ? 'true' : 'false',
				0 === $i ? 0 : -1,
				esc_html( $tab['label'] )
			);
		}
		echo '<span class="wcp-tabs__ink" aria-hidden="true"></span></div></div>';

		foreach ( $tabs as $i => $tab ) {
			printf(
				'<div class="wcp-tabs__panel%1$s" role="tabpanel" id="%2$s-p%3$d" aria-labelledby="%2$s-t%3$d"%4$s>',
				0 === $i ? ' is-active' : '',
				esc_attr( $uid ),
				(int) $i,
				0 === $i ? '' : ' hidden'
			);

			$args = $this->query_args( $s, array( 'categories' => $tab['ids'] ) );
			if ( $lazy && $i > 0 ) {
				$this->render_products(
					$s,
					array(
						'products' => array(),
						'has_more' => true,
						'args'     => $args,
					),
					array( 'lazy' => true )
				);
			} else {
				$result = WCP_Helpers::query_page( $args, 1, $this->per_page( $s ) );
				if ( $result['products'] ) {
					$this->render_products( $s, $result );
				} else {
					echo '<p class="wcp-empty">' . esc_html__( 'Aucun produit dans cette catégorie pour le moment.', 'woo-categorie-plus' ) . '</p>';
				}
			}

			if ( '' !== $s['view_all_text'] && ! empty( $tab['url'] ) && '#' !== $tab['url'] ) {
				echo '<div class="wcp-tabs__all"><a href="' . esc_url( $tab['url'] ) . '">' . esc_html( $s['view_all_text'] ) . WCP_Helpers::icon( 'arrow' ) . '</a></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</div>';
		}

		echo '</div>';
	}
}
