<?php
/**
 * Widget « Boîte produits » : encadré avec titre (icône + lien), quelques
 * produits avec prix stylisés et ligne de réduction / #étiquette,
 * période de promotion optionnelle et défilement infini.
 *
 * @package WooCategoriePlus
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Border;
use Elementor\Icons_Manager;

class WCP_Widget_Product_Box extends WCP_Widget_Base {

	public function get_name() {
		return 'wcp-product-box';
	}

	public function get_title() {
		return __( 'Boîte produits', 'woo-categorie-plus' );
	}

	public function get_icon() {
		return 'eicon-products';
	}

	public function get_keywords() {
		return array( 'produits', 'prix', 'promo', 'tendances', 'boîte', 'woocommerce' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'section_header', array( 'label' => __( 'En-tête', 'woo-categorie-plus' ) ) );
		$this->add_control(
			'title',
			array(
				'label'   => __( 'Titre', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Prix Mini', 'woo-categorie-plus' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'title_icon',
			array(
				'label'   => __( 'Icône', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::ICONS,
				'default' => array(
					'value'   => 'fas fa-arrow-down',
					'library' => 'fa-solid',
				),
			)
		);
		$this->add_control(
			'title_italic',
			array(
				'label'   => __( 'Titre en italique', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_control(
			'link',
			array(
				'label'       => __( 'Lien « voir tout »', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://',
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'link_text',
			array(
				'label'       => __( 'Texte du lien', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'description' => __( 'Vide = simple flèche.', 'woo-categorie-plus' ),
			)
		);
		$this->end_controls_section();

		$this->register_query_controls(
			array(
				'source' => 'sale',
				'limit'  => 3,
			)
		);
		$this->register_layout_controls(
			array(
				'layout'  => 'grid',
				'desktop' => 3,
				'tablet'  => 3,
				'mobile'  => 2,
			)
		);
		$this->register_pagination_controls( 'none' );
		$this->register_card_controls(
			array(
				'sub_mode' => 'discount',
				'sub_text' => __( 'Vente Flash', 'woo-categorie-plus' ),
			)
		);
		$this->register_period_controls( true );

		/* --------- Style : boîte --------- */
		$this->start_controls_section(
			'section_style_box',
			array(
				'label' => __( 'Boîte', 'woo-categorie-plus' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'box_bg',
			array(
				'label'     => __( 'Fond', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array( '{{WRAPPER}} .wcp-box' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'box_padding',
			array(
				'label'      => __( 'Marge interne', 'woo-categorie-plus' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px' ),
				'selectors'  => array( '{{WRAPPER}} .wcp-box' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'box_radius',
			array(
				'label'      => __( 'Arrondi', 'woo-categorie-plus' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .wcp-box' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'box_border',
				'selector' => '{{WRAPPER}} .wcp-box',
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'box_shadow',
				'selector' => '{{WRAPPER}} .wcp-box',
			)
		);
		$this->end_controls_section();

		/* --------- Style : en-tête --------- */
		$this->start_controls_section(
			'section_style_header',
			array(
				'label' => __( 'En-tête', 'woo-categorie-plus' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typo',
				'selector' => '{{WRAPPER}} .wcp-box__title',
			)
		);
		$this->add_control(
			'title_color',
			array(
				'label'     => __( 'Couleur du titre', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-box__title' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Couleur de l’icône', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'default'   => '#fa6338',
				'selectors' => array(
					'{{WRAPPER}} .wcp-box__icon'     => 'color: {{VALUE}};',
					'{{WRAPPER}} .wcp-box__icon svg' => 'fill: {{VALUE}};',
				),
			)
		);
		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Taille de l’icône', 'woo-categorie-plus' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 8, 'max' => 48 ) ),
				'selectors'  => array( '{{WRAPPER}} .wcp-box__icon' => 'font-size: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'more_link_color',
			array(
				'label'     => __( 'Couleur du lien', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-box__more' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'cd_bg',
			array(
				'label'     => __( 'Fond du compte à rebours', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .wcp' => '--wcp-cd-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'cd_color',
			array(
				'label'     => __( 'Chiffres du compte à rebours', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp' => '--wcp-cd-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();

		$this->register_card_style_controls();
		$this->register_nav_style_controls();
	}

	protected function render() {
		$s      = $this->get_settings_for_display();
		$result = WCP_Helpers::query_page( $this->query_args( $s ), 1, $this->per_page( $s ) );
		$period = $this->get_period( $s, $result['products'] );

		if ( ! $this->period_allows_render( $s, $period ) ) {
			return;
		}

		$this->period_editor_hint( $s, $period );

		echo '<div class="wcp wcp-box" data-wcp-period>';

		// En-tête.
		$has_link = ! empty( $s['link']['url'] );
		echo '<div class="wcp-box__head">';
		echo $has_link ? '<a class="wcp-box__title' . ( $this->yes( $s, 'title_italic' ) ? ' is-italic' : '' ) . '" ' . $this->link_attrs( 'box_title', $s['link'] ) . '>' : '<span class="wcp-box__title' . ( $this->yes( $s, 'title_italic' ) ? ' is-italic' : '' ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput
		if ( ! empty( $s['title_icon']['value'] ) ) {
			echo '<span class="wcp-box__icon">';
			Icons_Manager::render_icon( $s['title_icon'], array( 'aria-hidden' => 'true' ) );
			echo '</span>';
		}
		echo '<span class="wcp-box__text">' . esc_html( $s['title'] ) . '</span>';
		echo $has_link ? '</a>' : '</span>';

		echo $this->period_countdown( $s, $period, 'wcp-box__period' ); // phpcs:ignore WordPress.Security.EscapeOutput

		if ( $has_link ) {
			echo '<a class="wcp-box__more" ' . $this->link_attrs( 'box_more', $s['link'] ) . ' aria-label="' . esc_attr__( 'Voir tout', 'woo-categorie-plus' ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput
			if ( '' !== $s['link_text'] ) {
				echo '<span>' . esc_html( $s['link_text'] ) . '</span>';
			}
			echo WCP_Helpers::icon( 'next' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div>';

		if ( ! $this->period_shows_products( $s, $period ) ) {
			if ( 'ended' === $period['state'] ) {
				echo '<p class="wcp-ended">' . esc_html( $s['period_ended_text'] ) . '</p>';
			}
		} elseif ( ! $result['products'] ) {
			$this->editor_notice( __( 'Aucun produit trouvé pour ces critères.', 'woo-categorie-plus' ) );
		} else {
			$this->render_products( $s, $result, array( 'eager' => 0 ) );
		}

		echo '</div>';
	}
}
