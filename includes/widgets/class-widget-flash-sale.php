<?php
/**
 * Widget « Vente Flash » : bandeau avec compte à rebours (dates personnalisées
 * ou fin de promo WooCommerce), produits en promotion avec badge de réduction,
 * prix barré et barre « vendus ».
 *
 * @package WooCategoriePlus
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Background;

class WCP_Widget_Flash_Sale extends WCP_Widget_Base {

	public function get_name() {
		return 'wcp-flash-sale';
	}

	public function get_title() {
		return __( 'Vente Flash', 'woo-categorie-plus' );
	}

	public function get_icon() {
		return 'eicon-countdown';
	}

	public function get_keywords() {
		return array( 'flash', 'promo', 'promotion', 'compte à rebours', 'countdown', 'soldes' );
	}

	protected function register_controls() {
		$this->register_skin_controls();

		$this->start_controls_section( 'section_header', array( 'label' => __( 'Bandeau', 'woo-categorie-plus' ) ) );
		$this->add_control(
			'title',
			array(
				'label'   => __( 'Titre', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Vente Flash', 'woo-categorie-plus' ),
			)
		);
		$this->add_control(
			'subtitle',
			array(
				'label'   => __( 'Sous-titre', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Jusqu’à -70% · quantités limitées', 'woo-categorie-plus' ),
			)
		);
		$this->add_control(
			'show_bolt',
			array(
				'label'   => __( 'Icône éclair', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_control(
			'link',
			array(
				'label'   => __( 'Lien « Voir tout »', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::URL,
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'link_text',
			array(
				'label'   => __( 'Texte du lien', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::TEXT,
				'default' => __( 'Voir tout', 'woo-categorie-plus' ),
			)
		);
		$this->add_control(
			'hide_empty',
			array(
				'label'       => __( 'Masquer si aucun produit', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => __( 'Le bloc disparaît pour les visiteurs quand aucun produit n’est en promotion (toujours visible dans l’éditeur).', 'woo-categorie-plus' ),
			)
		);
		$this->end_controls_section();

		$this->register_period_controls( true, 'yes' );
		$this->register_query_controls(
			array(
				'source' => 'sale',
				'limit'  => 10,
			)
		);
		$this->register_layout_controls(
			array(
				'layout'  => 'carousel',
				'desktop' => 5,
				'tablet'  => 3.5,
				'mobile'  => 2.3,
			)
		);
		$this->register_pagination_controls( 'infinite' );
		$this->register_card_controls(
			array(
				'flag'     => 'yes',
				'sub_mode' => 'none',
				'progress' => 'yes',
			)
		);

		/* --------- Style --------- */
		$this->start_controls_section(
			'section_style_banner',
			array(
				'label' => __( 'Bandeau', 'woo-categorie-plus' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Background::get_type(),
			array(
				'name'     => 'banner_bg',
				'types'    => array( 'classic', 'gradient' ),
				'selector' => '{{WRAPPER}} .wcp-flash__head',
			)
		);
		$this->add_control(
			'banner_color',
			array(
				'label'     => __( 'Texte', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-flash__head' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typo',
				'selector' => '{{WRAPPER}} .wcp-flash__title',
			)
		);
		$this->add_control(
			'cd_bg',
			array(
				'label'     => __( 'Fond du compte à rebours', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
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
		$this->add_control(
			'body_bg',
			array(
				'label'     => __( 'Fond de la zone produits', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .wcp-flash' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'bar_color',
			array(
				'label'     => __( 'Couleur de la barre « vendus »', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp' => '--wcp-bar-fill: {{VALUE}};' ),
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
		if ( ! $result['products'] && $this->yes( $s, 'hide_empty' ) && ! $this->is_editor() ) {
			return;
		}
		$this->period_editor_hint( $s, $period );

		echo '<section class="wcp wcp-flash" data-wcp-period>';
		echo '<div class="wcp-flash__head"><div class="wcp-flash__titles">';
		echo '<h3 class="wcp-flash__title">';
		if ( $this->yes( $s, 'show_bolt' ) ) {
			echo WCP_Helpers::icon( 'bolt' ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo esc_html( $s['title'] ) . '</h3>';
		if ( '' !== $s['subtitle'] ) {
			echo '<p class="wcp-flash__subtitle">' . esc_html( $s['subtitle'] ) . '</p>';
		}
		echo '</div>';
		echo $this->period_countdown( $s, $period, 'wcp-flash__period', 'minimal' !== ( isset( $s['skin'] ) ? $s['skin'] : '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		if ( ! empty( $s['link']['url'] ) ) {
			echo '<a class="wcp-flash__more" ' . $this->link_attrs( 'flash_more', $s['link'] ) . '>' . esc_html( $s['link_text'] ) . WCP_Helpers::icon( 'next' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div><div class="wcp-flash__body">';

		if ( ! $this->period_shows_products( $s, $period ) ) {
			if ( 'ended' === $period['state'] ) {
				echo '<p class="wcp-ended">' . esc_html( $s['period_ended_text'] ) . '</p>';
			}
		} elseif ( ! $result['products'] ) {
			$this->editor_notice( __( 'Aucun produit en promotion : définissez un prix promo sur vos produits.', 'woo-categorie-plus' ) );
		} else {
			$this->render_products( $s, $result );
		}

		echo '</div></section>';
	}
}
