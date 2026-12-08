<?php
/**
 * Widget « Barre de catégories » : noms de plusieurs catégories en pastilles
 * ou en liens soulignés, défilables horizontalement (style navigation de boutique).
 *
 * @package WooCategoriePlus
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;

class WCP_Widget_Category_Bar extends WCP_Widget_Base {

	public function get_name() {
		return 'wcp-category-bar';
	}

	public function get_title() {
		return __( 'Barre de catégories', 'woo-categorie-plus' );
	}

	public function get_icon() {
		return 'eicon-navigation-horizontal';
	}

	public function get_keywords() {
		return array( 'catégorie', 'menu', 'pastilles', 'chips', 'navigation', 'noms' );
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
				'label' => __( 'Nom affiché', 'woo-categorie-plus' ),
				'type'  => Controls_Manager::TEXT,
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
			'badge',
			array(
				'label'       => __( 'Badge', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'HOT',
			)
		);
		$r->add_control(
			'highlight',
			array(
				'label' => __( 'Mettre en évidence', 'woo-categorie-plus' ),
				'type'  => Controls_Manager::SWITCHER,
			)
		);

		$this->add_control(
			'cat_items',
			array(
				'label'       => __( 'Catégories', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'default'     => array( array(), array(), array() ),
				'title_field' => '{{{ label ? label : ( category ? "Catégorie #" + category : "Choisir une catégorie" ) }}}',
				'condition'   => array( 'cat_source' => 'manual' ),
			)
		);

		$this->register_auto_category_controls( 20 );

		$this->add_control(
			'all_label',
			array(
				'label'       => __( 'Lien « Tout » en premier', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => __( 'Tout', 'woo-categorie-plus' ),
				'separator'   => 'before',
				'description' => __( 'Vide = pas de lien « Tout ». Pointe vers la boutique.', 'woo-categorie-plus' ),
			)
		);
		$this->add_control(
			'style',
			array(
				'label'   => __( 'Style', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'pills',
				'options' => array(
					'pills'     => __( 'Pastilles', 'woo-categorie-plus' ),
					'outline'   => __( 'Contour', 'woo-categorie-plus' ),
					'underline' => __( 'Soulignées', 'woo-categorie-plus' ),
					'thumbs'    => __( 'Pastilles avec miniature', 'woo-categorie-plus' ),
				),
			)
		);
		$this->add_control(
			'wrap',
			array(
				'label'        => __( 'Retour à la ligne', 'woo-categorie-plus' ),
				'type'         => Controls_Manager::SWITCHER,
				'default'      => '',
				'description'  => __( 'Désactivé = défilement horizontal (idéal sur mobile).', 'woo-categorie-plus' ),
				'prefix_class' => 'wcp-bar-wrap-',
			)
		);
		$this->add_control(
			'align',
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
					'flex-end'   => array(
						'title' => __( 'Droite', 'woo-categorie-plus' ),
						'icon'  => 'eicon-h-align-right',
					),
				),
				'selectors' => array( '{{WRAPPER}} .wcp-bar__list' => 'justify-content: {{VALUE}};' ),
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
		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Style', 'woo-categorie-plus' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'typo',
				'selector' => '{{WRAPPER}} .wcp-bar__item',
			)
		);
		$this->add_control(
			'color',
			array(
				'label'     => __( 'Texte', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-bar' => '--wcp-bar-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'bg',
			array(
				'label'     => __( 'Fond', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-bar' => '--wcp-bar-bg: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'active_color',
			array(
				'label'     => __( 'Texte actif / en évidence', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-bar' => '--wcp-bar-active-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'active_bg',
			array(
				'label'     => __( 'Fond actif / en évidence', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-bar' => '--wcp-bar-active-bg: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Espacement', 'woo-categorie-plus' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .wcp-bar__list' => 'gap: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_responsive_control(
			'padding',
			array(
				'label'      => __( 'Marge interne', 'woo-categorie-plus' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px' ),
				'selectors'  => array( '{{WRAPPER}} .wcp-bar__item' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$items = $this->resolve_categories( $s );

		if ( ! $items ) {
			$this->editor_notice( __( 'Aucune catégorie à afficher.', 'woo-categorie-plus' ) );
			return;
		}

		// Catégorie courante (sur une page de catégorie ou un produit).
		$current = 0;
		if ( is_product_category() ) {
			$current = get_queried_object_id();
		}

		echo '<nav class="wcp wcp-bar wcp-bar--' . esc_attr( $s['style'] ) . '" aria-label="' . esc_attr__( 'Catégories', 'woo-categorie-plus' ) . '"><div class="wcp-bar__list">';

		if ( ! empty( $s['all_label'] ) ) {
			$shop = wc_get_page_permalink( 'shop' );
			$cls  = is_shop() ? ' is-active' : '';
			echo '<a class="wcp-bar__item' . esc_attr( $cls ) . '" href="' . esc_url( $shop ) . '">' . esc_html( $s['all_label'] ) . '</a>';
		}

		foreach ( $items as $i => $cat ) {
			$cls = '';
			if ( $cat['term'] && (int) $cat['term']->term_id === $current ) {
				$cls .= ' is-active';
			}
			if ( ! empty( $cat['item']['highlight'] ) && 'yes' === $cat['item']['highlight'] ) {
				$cls .= ' is-highlight';
			}
			$aria = strpos( $cls, 'is-active' ) !== false ? ' aria-current="page"' : '';
			echo '<a class="wcp-bar__item' . esc_attr( $cls ) . '" ' . $this->link_attrs( 'bar_link_' . $i, $cat['link'] ) . $aria . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
			if ( 'thumbs' === $s['style'] ) {
				echo '<span class="wcp-bar__thumb">' . WCP_Helpers::term_image_tag( $cat['term'] ? $cat['term']->term_id : 0, 'thumbnail', $cat['media'] ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '<span class="wcp-bar__name">' . esc_html( $cat['name'] ) . '</span>';
			if ( $this->yes( $s, 'show_count' ) && $cat['term'] ) {
				echo '<span class="wcp-bar__count">' . esc_html( number_format_i18n( $cat['count'] ) ) . '</span>';
			}
			if ( ! empty( $cat['item']['badge'] ) ) {
				echo '<span class="wcp-bar__badge">' . esc_html( $cat['item']['badge'] ) . '</span>';
			}
			echo '</a>';
		}

		echo '</div></nav>';
	}
}
