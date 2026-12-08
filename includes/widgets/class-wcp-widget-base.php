<?php
/**
 * Base commune des widgets : contrôles partagés (requête, mise en page,
 * pagination/défilement infini, cartes, période de promotion) et rendu.
 *
 * @package WooCategoriePlus
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Border;

abstract class WCP_Widget_Base extends \Elementor\Widget_Base {

	public function get_categories() {
		return array( 'woo-categorie-plus' );
	}

	public function get_style_depends() {
		return array( 'wcp-widgets' );
	}

	public function get_script_depends() {
		return array( 'wcp-widgets' );
	}

	/** Le rendu dépend de WooCommerce : pas de cache de rendu Elementor (prix, stock, périodes). */
	protected function is_dynamic_content(): bool {
		return true;
	}

	protected function is_editor() {
		$elementor = \Elementor\Plugin::$instance;
		return ( $elementor->editor && $elementor->editor->is_edit_mode() ) || ( $elementor->preview && $elementor->preview->is_preview_mode() );
	}

	protected function editor_notice( $message ) {
		if ( $this->is_editor() ) {
			echo '<div class="wcp-notice">' . esc_html( $message ) . '</div>';
		}
	}

	protected function arrow( $dir, $label ) {
		return sprintf(
			'<button type="button" class="wcp-arrow wcp-arrow--%1$s" aria-label="%2$s">%3$s</button>',
			esc_attr( $dir ),
			esc_attr( $label ),
			WCP_Helpers::icon( $dir )
		);
	}

	protected function yes( $s, $key ) {
		return isset( $s[ $key ] ) && 'yes' === $s[ $key ];
	}

	/** Teintes pastel « Atelier », attribuées en boucle aux vignettes et colonnes. */
	const TINTS = array( '#ffe3d3', '#ebe3ff', '#dcf3e6', '#dbeafe', '#fff0c2', '#ffdce7' );

	protected function tint( $index ) {
		return self::TINTS[ $index % count( self::TINTS ) ];
	}

	/* ==================================================================
	 * Style : ambiance (commune à tous les widgets)
	 * ================================================================== */

	protected function register_skin_controls() {
		$this->start_controls_section(
			'section_style_skin',
			array(
				'label' => __( 'Ambiance', 'woo-categorie-plus' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'skin',
			array(
				'label'        => __( 'Ambiance', 'woo-categorie-plus' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'atelier',
				'options'      => array(
					'atelier' => __( 'Atelier — éditorial, pastels, aurore', 'woo-categorie-plus' ),
					'nuit'    => __( 'Nuit — sombre et lumineux', 'woo-categorie-plus' ),
					'minimal' => __( 'Minimal — sobre et plat', 'woo-categorie-plus' ),
				),
				'prefix_class' => 'wcp-skin-',
			)
		);
		$this->add_control(
			'skin_accent',
			array(
				'label'     => __( 'Couleur d’accent', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp' => '--wcp-accent: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'skin_accent_2',
			array(
				'label'     => __( 'Couleur secondaire (#étiquettes)', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp' => '--wcp-accent-2: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'skin_aurora',
			array(
				'label'       => __( 'Dégradé des badges', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => array(
					''        => __( 'Aurore (corail → rose → violet)', 'woo-categorie-plus' ),
					'sunset'  => __( 'Coucher de soleil', 'woo-categorie-plus' ),
					'ocean'   => __( 'Océan', 'woo-categorie-plus' ),
					'forest'  => __( 'Jardin', 'woo-categorie-plus' ),
					'mono'    => __( 'Encre (noir)', 'woo-categorie-plus' ),
					'accent'  => __( 'Couleur d’accent unie', 'woo-categorie-plus' ),
				),
				'selectors_dictionary' => array(
					'sunset' => 'linear-gradient(115deg, #ffb347 0%, #ff6a3d 50%, #e83e8c 100%)',
					'ocean'  => 'linear-gradient(115deg, #22d3ee 0%, #3b82f6 50%, #6d28d9 100%)',
					'forest' => 'linear-gradient(115deg, #a3e635 0%, #10b981 50%, #0f766e 100%)',
					'mono'   => 'linear-gradient(115deg, #3a3633 0%, #1d1a17 100%)',
					'accent' => 'linear-gradient(115deg, var(--wcp-accent), var(--wcp-accent))',
				),
				'selectors'   => array( '{{WRAPPER}} .wcp' => '--wcp-aurora: {{VALUE}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'           => 'skin_display_font',
				'label'          => __( 'Police des titres', 'woo-categorie-plus' ),
				'selector'       => '{{WRAPPER}} .wcp-box__title, {{WRAPPER}} .wcp-flash__title, {{WRAPPER}} .wcp-colcat__title, {{WRAPPER}} .wcp-tabs__heading, {{WRAPPER}} .wcp-feedw__heading',
				'fields_options' => array(
					'typography' => array( 'label' => __( 'Police des titres', 'woo-categorie-plus' ) ),
				),
			)
		);
		$this->end_controls_section();
	}

	/* ==================================================================
	 * Contrôles : catégories (source auto / manuelle)
	 * ================================================================== */

	protected function register_category_source_control( $default = 'auto' ) {
		$this->add_control(
			'cat_source',
			array(
				'label'   => __( 'Catégories', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::SELECT,
				'default' => $default,
				'options' => array(
					'auto'   => __( 'Automatique', 'woo-categorie-plus' ),
					'manual' => __( 'Choix manuel (glisser-déposer)', 'woo-categorie-plus' ),
				),
			)
		);
	}

	protected function register_auto_category_controls( $limit = 12 ) {
		$cond    = array( 'cat_source' => 'auto' );
		$parents = array(
			'0'   => __( 'Catégories principales', 'woo-categorie-plus' ),
			'any' => __( 'Toutes les catégories', 'woo-categorie-plus' ),
		);
		foreach ( WCP_Helpers::category_options() as $id => $label ) {
			/* translators: %s: nom de catégorie */
			$parents[ (string) $id ] = sprintf( __( 'Sous-catégories de : %s', 'woo-categorie-plus' ), trim( $label, '— ' ) );
		}

		$this->add_control(
			'cat_parent',
			array(
				'label'     => __( 'Afficher', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => '0',
				'options'   => $parents,
				'condition' => $cond,
			)
		);
		$this->add_control(
			'cat_exclude',
			array(
				'label'       => __( 'Exclure', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => WCP_Helpers::category_options(),
				'condition'   => $cond,
			)
		);
		$this->add_control(
			'cat_hide_empty',
			array(
				'label'     => __( 'Masquer les catégories vides', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => $cond,
			)
		);
		$this->add_control(
			'cat_orderby',
			array(
				'label'     => __( 'Trier par', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'menu_order',
				'options'   => array(
					'menu_order' => __( 'Ordre WooCommerce', 'woo-categorie-plus' ),
					'name'       => __( 'Nom', 'woo-categorie-plus' ),
					'count'      => __( 'Nombre de produits', 'woo-categorie-plus' ),
					'term_id'    => __( 'Date de création', 'woo-categorie-plus' ),
				),
				'condition' => $cond,
			)
		);
		$this->add_control(
			'cat_order',
			array(
				'label'     => __( 'Ordre', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'ASC',
				'options'   => array(
					'ASC'  => __( 'Croissant', 'woo-categorie-plus' ),
					'DESC' => __( 'Décroissant', 'woo-categorie-plus' ),
				),
				'condition' => $cond,
			)
		);
		$this->add_control(
			'cat_limit',
			array(
				'label'     => __( 'Nombre max', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'max'       => 100,
				'default'   => $limit,
				'condition' => $cond,
			)
		);
	}

	/**
	 * Résout les catégories à afficher (manuelles, sinon automatiques).
	 *
	 * @return array[] Chaque élément : term (WP_Term|null), name, link (array URL Elementor), count, media, item.
	 */
	protected function resolve_categories( array $s ) {
		$out = array();

		if ( isset( $s['cat_source'] ) && 'manual' === $s['cat_source'] && ! empty( $s['cat_items'] ) ) {
			$ids = array_filter( array_map( 'absint', wp_list_pluck( $s['cat_items'], 'category' ) ) );
			if ( $ids ) {
				// Une seule requête pour toutes les catégories + leurs métas (images).
				get_terms(
					array(
						'taxonomy'   => 'product_cat',
						'include'    => $ids,
						'hide_empty' => false,
					)
				);
			}
			foreach ( $s['cat_items'] as $item ) {
				$tid  = isset( $item['category'] ) ? absint( $item['category'] ) : 0;
				$term = $tid ? get_term( $tid, 'product_cat' ) : null;
				if ( ! $term instanceof WP_Term ) {
					$term = null;
				}
				$name = ! empty( $item['label'] ) ? $item['label'] : ( $term ? $term->name : '' );
				if ( '' === $name ) {
					continue;
				}
				$out[] = array(
					'term'  => $term,
					'name'  => $name,
					'link'  => ! empty( $item['link']['url'] ) ? $item['link'] : array( 'url' => $this->term_url( $term ) ),
					'count' => $term ? (int) $term->count : 0,
					'media' => isset( $item['image'] ) ? $item['image'] : array(),
					'item'  => $item,
				);
			}
			if ( $out ) {
				return $out;
			}
		}

		$terms = WCP_Helpers::get_categories(
			array(
				'parent'     => isset( $s['cat_parent'] ) ? $s['cat_parent'] : '0',
				'exclude'    => isset( $s['cat_exclude'] ) ? $s['cat_exclude'] : array(),
				'hide_empty' => ! isset( $s['cat_hide_empty'] ) || 'yes' === $s['cat_hide_empty'],
				'orderby'    => isset( $s['cat_orderby'] ) ? $s['cat_orderby'] : 'menu_order',
				'order'      => isset( $s['cat_order'] ) ? $s['cat_order'] : 'ASC',
				'limit'      => isset( $s['cat_limit'] ) ? (int) $s['cat_limit'] : 12,
			)
		);
		foreach ( $terms as $t ) {
			$out[] = array(
				'term'  => $t,
				'name'  => $t->name,
				'link'  => array( 'url' => $this->term_url( $t ) ),
				'count' => (int) $t->count,
				'media' => array(),
				'item'  => array(),
			);
		}
		return $out;
	}

	protected function term_url( $term ) {
		if ( ! $term ) {
			return '#';
		}
		$url = get_term_link( $term );
		return is_wp_error( $url ) ? '#' : $url;
	}

	/** Attributs de lien Elementor pour un élément (gère target/nofollow). */
	protected function link_attrs( $key, array $link ) {
		$this->add_link_attributes( $key, $link );
		return $this->get_render_attribute_string( $key );
	}

	/* ==================================================================
	 * Contrôles : requête produits
	 * ================================================================== */

	protected function register_query_controls( array $o = array() ) {
		$o = wp_parse_args(
			$o,
			array(
				'label'           => __( 'Produits', 'woo-categorie-plus' ),
				'source'          => 'recent',
				'limit'           => 8,
				'orderby'         => 'date',
				'with_source'     => true,
				'with_categories' => true,
			)
		);

		$this->start_controls_section( 'section_query', array( 'label' => $o['label'] ) );

		if ( $o['with_source'] ) {
			$this->add_control(
				'q_source',
				array(
					'label'   => __( 'Source', 'woo-categorie-plus' ),
					'type'    => Controls_Manager::SELECT,
					'default' => $o['source'],
					'options' => array(
						'recent'       => __( 'Nouveautés', 'woo-categorie-plus' ),
						'sale'         => __( 'En promotion', 'woo-categorie-plus' ),
						'featured'     => __( 'Mis en avant', 'woo-categorie-plus' ),
						'best_selling' => __( 'Meilleures ventes', 'woo-categorie-plus' ),
						'top_rated'    => __( 'Mieux notés', 'woo-categorie-plus' ),
						'manual'       => __( 'Sélection manuelle', 'woo-categorie-plus' ),
					),
				)
			);
			$this->add_control(
				'q_ids',
				array(
					'label'       => __( 'IDs des produits', 'woo-categorie-plus' ),
					'type'        => Controls_Manager::TEXT,
					'placeholder' => '12, 45, 78',
					'description' => __( 'Séparés par des virgules, dans l’ordre d’affichage.', 'woo-categorie-plus' ),
					'condition'   => array( 'q_source' => 'manual' ),
					'label_block' => true,
				)
			);
		}

		if ( $o['with_categories'] ) {
			$this->add_control(
				'q_categories',
				array(
					'label'       => __( 'Limiter aux catégories', 'woo-categorie-plus' ),
					'type'        => Controls_Manager::SELECT2,
					'multiple'    => true,
					'label_block' => true,
					'options'     => WCP_Helpers::category_options(),
					'condition'   => $o['with_source'] ? array( 'q_source!' => 'manual' ) : array(),
				)
			);
		}

		$this->add_control(
			'q_exclude',
			array(
				'label'       => __( 'Exclure les IDs', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '3, 9',
				'label_block' => true,
			)
		);

		$this->add_control(
			'q_orderby',
			array(
				'label'   => __( 'Trier par', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::SELECT,
				'default' => $o['orderby'],
				'options' => array(
					'date'       => __( 'Date', 'woo-categorie-plus' ),
					'price'      => __( 'Prix', 'woo-categorie-plus' ),
					'popularity' => __( 'Popularité (ventes)', 'woo-categorie-plus' ),
					'rating'     => __( 'Note moyenne', 'woo-categorie-plus' ),
					'title'      => __( 'Nom', 'woo-categorie-plus' ),
					'menu_order' => __( 'Ordre personnalisé', 'woo-categorie-plus' ),
					'rand'       => __( 'Aléatoire', 'woo-categorie-plus' ),
				),
			)
		);
		$this->add_control(
			'q_order',
			array(
				'label'     => __( 'Ordre', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'DESC',
				'options'   => array(
					'DESC' => __( 'Décroissant', 'woo-categorie-plus' ),
					'ASC'  => __( 'Croissant', 'woo-categorie-plus' ),
				),
				'condition' => array( 'q_orderby' => array( 'date', 'price', 'title', 'menu_order' ) ),
			)
		);
		$this->add_control(
			'q_limit',
			array(
				'label'       => __( 'Nombre de produits', 'woo-categorie-plus' ),
				'description' => __( 'Avec le défilement infini : nombre chargé à chaque fois.', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 1,
				'max'         => 60,
				'default'     => $o['limit'],
			)
		);
		$this->add_control(
			'q_hide_oos',
			array(
				'label'   => __( 'Masquer les ruptures de stock', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => '',
			)
		);
		if ( $o['with_source'] ) {
			$this->add_control(
				'q_fallback',
				array(
					'label'       => __( 'Afficher les nouveautés si vide', 'woo-categorie-plus' ),
					'type'        => Controls_Manager::SWITCHER,
					'default'     => 'yes',
					'description' => __( 'Ex. : aucune promotion en cours → on affiche les derniers produits.', 'woo-categorie-plus' ),
				)
			);
		}

		$this->end_controls_section();
	}

	protected function query_args( array $s, array $override = array() ) {
		return WCP_Helpers::normalize_query_args(
			array_merge(
				array(
					'source'     => isset( $s['q_source'] ) ? $s['q_source'] : 'recent',
					'categories' => isset( $s['q_categories'] ) ? $s['q_categories'] : array(),
					'ids'        => isset( $s['q_ids'] ) ? $s['q_ids'] : '',
					'exclude'    => isset( $s['q_exclude'] ) ? $s['q_exclude'] : '',
					'orderby'    => isset( $s['q_orderby'] ) ? $s['q_orderby'] : 'date',
					'order'      => isset( $s['q_order'] ) ? $s['q_order'] : 'DESC',
					'hide_oos'   => $this->yes( $s, 'q_hide_oos' ),
					'fallback'   => $this->yes( $s, 'q_fallback' ),
					'seed'       => abs( crc32( $this->get_id() . gmdate( 'Ymd' ) ) ) % 100000,
				),
				$override
			)
		);
	}

	protected function per_page( array $s ) {
		return max( 1, min( 60, (int) ( isset( $s['q_limit'] ) ? $s['q_limit'] : 8 ) ) );
	}

	/* ==================================================================
	 * Contrôles : mise en page produits
	 * ================================================================== */

	protected function register_layout_controls( array $o = array() ) {
		$o = wp_parse_args(
			$o,
			array(
				'layout'  => 'grid',
				'desktop' => 4,
				'tablet'  => 3,
				'mobile'  => 2,
			)
		);

		$this->start_controls_section( 'section_layout', array( 'label' => __( 'Mise en page', 'woo-categorie-plus' ) ) );

		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Disposition', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::CHOOSE,
				'default' => $o['layout'],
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
				'max'            => 8,
				'step'           => 0.5,
				'default'        => $o['desktop'],
				'tablet_default' => $o['tablet'],
				'mobile_default' => $o['mobile'],
				'description'    => __( 'En carrousel, une valeur comme 2.5 laisse deviner la carte suivante.', 'woo-categorie-plus' ),
				'selectors'      => array( '{{WRAPPER}} .wcp-products' => '--wcp-cols: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'gap',
			array(
				'label'      => __( 'Espacement', 'woo-categorie-plus' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 48 ) ),
				'default'    => array(
					'size' => 12,
					'unit' => 'px',
				),
				'selectors'  => array( '{{WRAPPER}} .wcp-products' => '--wcp-gap: {{SIZE}}{{UNIT}};' ),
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

		$this->end_controls_section();
	}

	/* ==================================================================
	 * Contrôles : pagination / défilement infini
	 * ================================================================== */

	protected function register_pagination_controls( $default = 'none' ) {
		$this->start_controls_section( 'section_pagination', array( 'label' => __( 'Défilement infini', 'woo-categorie-plus' ) ) );

		$this->add_control(
			'pagination',
			array(
				'label'       => __( 'Chargement de plus de produits', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => $default,
				'options'     => array(
					'none'     => __( 'Désactivé', 'woo-categorie-plus' ),
					'infinite' => __( 'Défilement infini (automatique)', 'woo-categorie-plus' ),
					'button'   => __( 'Bouton « Voir plus »', 'woo-categorie-plus' ),
				),
				'description' => __( 'En carrousel, les produits suivants se chargent en arrivant au bout.', 'woo-categorie-plus' ),
			)
		);
		$this->add_control(
			'max_pages',
			array(
				'label'       => __( 'Nombre max de chargements', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0,
				'max'         => 200,
				'default'     => 0,
				'description' => __( '0 = illimité.', 'woo-categorie-plus' ),
				'condition'   => array( 'pagination!' => 'none' ),
			)
		);
		$this->add_control(
			'more_text',
			array(
				'label'     => __( 'Texte du bouton', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Voir plus', 'woo-categorie-plus' ),
				'condition' => array( 'pagination' => 'button' ),
			)
		);
		$this->add_control(
			'end_text',
			array(
				'label'     => __( 'Message de fin', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '',
				'condition' => array( 'pagination!' => 'none' ),
			)
		);

		$this->end_controls_section();
	}

	/* ==================================================================
	 * Contrôles : carte produit
	 * ================================================================== */

	protected function register_card_controls( array $d = array() ) {
		$d = wp_parse_args(
			$d,
			array(
				'ratio'    => '3 / 4',
				'title'    => '',
				'sub_mode' => 'discount',
				'sub_text' => '',
				'flag'     => '',
				'cart'     => '',
				'timer'    => '',
				'progress' => '',
			)
		);

		$this->start_controls_section( 'section_card', array( 'label' => __( 'Carte produit', 'woo-categorie-plus' ) ) );

		$this->add_control(
			'card_image_size',
			array(
				'label'   => __( 'Taille d’image', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'woocommerce_thumbnail',
				'options' => array(
					'woocommerce_thumbnail' => __( 'Vignette WooCommerce', 'woo-categorie-plus' ),
					'medium'                => __( 'Moyenne', 'woo-categorie-plus' ),
					'medium_large'          => __( 'Moyenne-grande', 'woo-categorie-plus' ),
					'woocommerce_single'    => __( 'Produit (grande)', 'woo-categorie-plus' ),
				),
			)
		);
		$this->add_control(
			'card_ratio',
			array(
				'label'     => __( 'Format de l’image', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => $d['ratio'],
				'options'   => array(
					'3 / 4' => '3:4 (mode)',
					'4 / 5' => '4:5',
					'2 / 3' => '2:3',
					'1 / 1' => '1:1',
					'4 / 3' => '4:3',
				),
				'selectors' => array( '{{WRAPPER}} .wcp-card__media' => 'aspect-ratio: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'card_hover_swap',
			array(
				'label'       => __( '2ᵉ image au survol', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => 'yes',
				'description' => __( 'Utilise la 1ʳᵉ image de la galerie produit.', 'woo-categorie-plus' ),
			)
		);
		$this->add_control(
			'card_show_title',
			array(
				'label'   => __( 'Nom du produit', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => $d['title'],
			)
		);
		$this->add_control(
			'card_title_lines',
			array(
				'label'     => __( 'Lignes du nom', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'max'       => 3,
				'default'   => 1,
				'selectors' => array( '{{WRAPPER}} .wcp-card__title' => '-webkit-line-clamp: {{VALUE}};' ),
				'condition' => array( 'card_show_title' => 'yes' ),
			)
		);

		$this->add_control( 'card_price_heading', array( 'label' => __( 'Prix', 'woo-categorie-plus' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control(
			'card_show_price',
			array(
				'label'   => __( 'Afficher le prix', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_control(
			'card_show_old_price',
			array(
				'label'     => __( 'Prix barré', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => '',
				'condition' => array( 'card_show_price' => 'yes' ),
			)
		);
		$this->add_control(
			'card_currency',
			array(
				'label'       => __( 'Symbole monétaire personnalisé', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'CA$, €, FCFA…',
				'description' => __( 'Vide = symbole WooCommerce.', 'woo-categorie-plus' ),
				'condition'   => array( 'card_show_price' => 'yes' ),
			)
		);

		$this->add_control( 'card_sub_heading', array( 'label' => __( 'Ligne sous le prix', 'woo-categorie-plus' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control(
			'card_sub_mode',
			array(
				'label'   => __( 'Contenu', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::SELECT,
				'default' => $d['sub_mode'],
				'options' => array(
					'none'     => __( 'Rien', 'woo-categorie-plus' ),
					'discount' => __( 'Pourcentage de réduction', 'woo-categorie-plus' ),
					'tag'      => __( '#Étiquette du produit', 'woo-categorie-plus' ),
					'category' => __( 'Nom de la catégorie', 'woo-categorie-plus' ),
					'stock'    => __( 'Stock faible', 'woo-categorie-plus' ),
					'text'     => __( 'Texte fixe', 'woo-categorie-plus' ),
				),
			)
		);
		$this->add_control(
			'card_sub_template',
			array(
				'label'       => __( 'Modèle', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '{percent}% DE RÉDUCTION',
				'description' => '{percent}',
				'condition'   => array( 'card_sub_mode' => 'discount' ),
			)
		);
		$this->add_control(
			'card_stock_template',
			array(
				'label'       => __( 'Modèle', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Plus que {qty} en stock', 'woo-categorie-plus' ),
				'description' => '{qty}',
				'condition'   => array( 'card_sub_mode' => 'stock' ),
			)
		);
		$this->add_control(
			'card_low_stock',
			array(
				'label'     => __( 'Seuil de stock faible', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::NUMBER,
				'default'   => 10,
				'condition' => array( 'card_sub_mode' => 'stock' ),
			)
		);
		$this->add_control(
			'card_sub_text',
			array(
				'label'       => __( 'Texte (ou texte de secours)', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => $d['sub_text'],
				'placeholder' => __( 'Vente Flash', 'woo-categorie-plus' ),
				'condition'   => array( 'card_sub_mode!' => 'none' ),
			)
		);

		$this->add_control( 'card_badges_heading', array( 'label' => __( 'Badges & extras', 'woo-categorie-plus' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control(
			'card_show_flag',
			array(
				'label'   => __( 'Badge de réduction sur l’image', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => $d['flag'],
			)
		);
		$this->add_control(
			'card_flag_template',
			array(
				'label'     => __( 'Texte du badge', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '-{percent}%',
				'condition' => array( 'card_show_flag' => 'yes' ),
			)
		);
		$this->add_control(
			'card_show_cart',
			array(
				'label'   => __( 'Bouton panier', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => $d['cart'],
			)
		);
		$this->add_control(
			'card_show_timer',
			array(
				'label'       => __( 'Compte à rebours de la promo produit', 'woo-categorie-plus' ),
				'type'        => Controls_Manager::SWITCHER,
				'default'     => $d['timer'],
				'description' => __( 'Utilise la date de fin de promotion définie dans le produit WooCommerce.', 'woo-categorie-plus' ),
			)
		);
		$this->add_control(
			'card_timer_label',
			array(
				'label'     => __( 'Libellé', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Fin dans', 'woo-categorie-plus' ),
				'condition' => array( 'card_show_timer' => 'yes' ),
			)
		);
		$this->add_control(
			'card_show_progress',
			array(
				'label'   => __( 'Barre « vendus »', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => $d['progress'],
			)
		);
		$this->add_control(
			'card_progress_template',
			array(
				'label'     => __( 'Texte', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( '{sold} vendus', 'woo-categorie-plus' ),
				'condition' => array( 'card_show_progress' => 'yes' ),
			)
		);

		$this->end_controls_section();
	}

	protected function register_card_style_controls() {
		$this->start_controls_section(
			'section_style_card',
			array(
				'label' => __( 'Cartes produits', 'woo-categorie-plus' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'card_media_bg',
			array(
				'label'     => __( 'Fond de l’image', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-card__media' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'card_media_radius',
			array(
				'label'      => __( 'Arrondi de l’image', 'woo-categorie-plus' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .wcp-card__media' => 'border-radius: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'card_bg',
			array(
				'label'     => __( 'Fond de la carte', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-card' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'card_padding',
			array(
				'label'      => __( 'Marge interne de la carte', 'woo-categorie-plus' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px' ),
				'selectors'  => array( '{{WRAPPER}} .wcp-card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ),
			)
		);
		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .wcp-card',
			)
		);
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .wcp-card',
			)
		);

		$this->add_control( 'card_style_title', array( 'label' => __( 'Nom', 'woo-categorie-plus' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'card_title_typo',
				'selector' => '{{WRAPPER}} .wcp-card__title',
			)
		);
		$this->add_control(
			'card_title_color',
			array(
				'label'     => __( 'Couleur', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-card__title' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control( 'card_style_price', array( 'label' => __( 'Prix', 'woo-categorie-plus' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control(
			'card_price_color',
			array(
				'label'     => __( 'Couleur du prix', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp' => '--wcp-price: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'card_price_size',
			array(
				'label'      => __( 'Taille du prix', 'woo-categorie-plus' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 12, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .wcp-price' => '--wcp-price-size: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'card_old_color',
			array(
				'label'     => __( 'Couleur du prix barré', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-price__old' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control( 'card_style_sub', array( 'label' => __( 'Ligne sous le prix', 'woo-categorie-plus' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'card_sub_typo',
				'selector' => '{{WRAPPER}} .wcp-card__sub',
			)
		);
		$this->add_control(
			'card_sub_discount_color',
			array(
				'label'     => __( 'Couleur réduction / texte', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-card__sub' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'card_sub_tag_color',
			array(
				'label'     => __( 'Couleur des #étiquettes', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-card__sub--tag' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control( 'card_style_flag', array( 'label' => __( 'Badge & panier', 'woo-categorie-plus' ), 'type' => Controls_Manager::HEADING, 'separator' => 'before' ) );
		$this->add_control(
			'card_flag_bg',
			array(
				'label'     => __( 'Fond du badge', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-card__flag' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'card_flag_color',
			array(
				'label'     => __( 'Texte du badge', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-card__flag' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'card_cart_bg',
			array(
				'label'     => __( 'Fond du bouton panier', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-card__cart' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'card_cart_color',
			array(
				'label'     => __( 'Icône du bouton panier', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-card__cart' => 'color: {{VALUE}};' ),
			)
		);

		$this->end_controls_section();
	}

	/** Style des flèches de carrousel et du bouton « Voir plus ». */
	protected function register_nav_style_controls() {
		$this->start_controls_section(
			'section_style_nav',
			array(
				'label' => __( 'Flèches & bouton', 'woo-categorie-plus' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'arrow_bg',
			array(
				'label'     => __( 'Fond des flèches', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-arrow' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'arrow_color',
			array(
				'label'     => __( 'Couleur des flèches', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-arrow' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_responsive_control(
			'arrow_size',
			array(
				'label'      => __( 'Taille des flèches', 'woo-categorie-plus' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 24, 'max' => 64 ) ),
				'selectors'  => array( '{{WRAPPER}} .wcp-arrow' => '--wcp-arrow: {{SIZE}}{{UNIT}};' ),
			)
		);
		$this->add_control(
			'more_bg',
			array(
				'label'     => __( 'Fond du bouton « Voir plus »', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'separator' => 'before',
				'selectors' => array( '{{WRAPPER}} .wcp-more' => 'background: {{VALUE}}; border-color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'more_color',
			array(
				'label'     => __( 'Texte du bouton « Voir plus »', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .wcp-more' => 'color: {{VALUE}};' ),
			)
		);
		$this->end_controls_section();
	}

	/* ==================================================================
	 * Contrôles : période de promotion
	 * ================================================================== */

	protected function register_period_controls( $allow_auto = false, $enabled = '' ) {
		$this->start_controls_section( 'section_period', array( 'label' => __( 'Période de promotion', 'woo-categorie-plus' ) ) );

		$this->add_control(
			'period_enable',
			array(
				'label'   => __( 'Activer une période', 'woo-categorie-plus' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => $enabled,
			)
		);

		$modes = array( 'manual' => __( 'Dates personnalisées', 'woo-categorie-plus' ) );
		if ( $allow_auto ) {
			$modes['auto'] = __( 'Auto : fin de promo WooCommerce la plus proche', 'woo-categorie-plus' );
		}
		$this->add_control(
			'period_mode',
			array(
				'label'     => __( 'Dates', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'manual',
				'options'   => $modes,
				'condition' => array( 'period_enable' => 'yes' ),
			)
		);
		$this->add_control(
			'period_start',
			array(
				'label'          => __( 'Début', 'woo-categorie-plus' ),
				'type'           => Controls_Manager::DATE_TIME,
				'picker_options' => array( 'enableTime' => true ),
				'condition'      => array(
					'period_enable' => 'yes',
					'period_mode'   => 'manual',
				),
			)
		);
		$this->add_control(
			'period_end',
			array(
				'label'          => __( 'Fin', 'woo-categorie-plus' ),
				'type'           => Controls_Manager::DATE_TIME,
				'picker_options' => array( 'enableTime' => true ),
				'default'        => wp_date( 'Y-m-d H:i', time() + 3 * DAY_IN_SECONDS ),
				'condition'      => array(
					'period_enable' => 'yes',
					'period_mode'   => 'manual',
				),
			)
		);
		$this->add_control(
			'period_show_countdown',
			array(
				'label'     => __( 'Compte à rebours', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => array( 'period_enable' => 'yes' ),
			)
		);
		$this->add_control(
			'period_show_days',
			array(
				'label'     => __( 'Afficher les jours', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::SWITCHER,
				'default'   => 'yes',
				'condition' => array(
					'period_enable'         => 'yes',
					'period_show_countdown' => 'yes',
				),
			)
		);
		$this->add_control(
			'period_label_active',
			array(
				'label'     => __( 'Libellé (en cours)', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Se termine dans', 'woo-categorie-plus' ),
				'condition' => array( 'period_enable' => 'yes' ),
			)
		);
		$this->add_control(
			'period_label_upcoming',
			array(
				'label'     => __( 'Libellé (à venir)', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Commence dans', 'woo-categorie-plus' ),
				'condition' => array( 'period_enable' => 'yes' ),
			)
		);
		$this->add_control(
			'period_outside',
			array(
				'label'     => __( 'Hors période', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::SELECT,
				'default'   => 'hide',
				'options'   => array(
					'hide'   => __( 'Masquer le widget', 'woo-categorie-plus' ),
					'teaser' => __( 'Teaser « Commence dans » puis message de fin', 'woo-categorie-plus' ),
					'show'   => __( 'Toujours afficher les produits', 'woo-categorie-plus' ),
				),
				'condition' => array( 'period_enable' => 'yes' ),
			)
		);
		$this->add_control(
			'period_ended_text',
			array(
				'label'     => __( 'Message de fin', 'woo-categorie-plus' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Cette promotion est terminée.', 'woo-categorie-plus' ),
				'condition' => array(
					'period_enable'  => 'yes',
					'period_outside' => 'teaser',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * État de la période de promotion.
	 *
	 * @return array{enabled: bool, state: string, target: int, label: string}
	 */
	protected function get_period( array $s, array $products = array() ) {
		$out = array(
			'enabled' => $this->yes( $s, 'period_enable' ),
			'state'   => 'active',
			'target'  => 0,
			'label'   => '',
		);
		if ( ! $out['enabled'] ) {
			return $out;
		}

		$now = time();
		if ( isset( $s['period_mode'] ) && 'auto' === $s['period_mode'] ) {
			$start = 0;
			$end   = 0;
			foreach ( $products as $p ) {
				$t = WCP_Helpers::sale_end_timestamp( $p );
				if ( $t && ( ! $end || $t < $end ) ) {
					$end = $t;
				}
			}
		} else {
			$start = WCP_Helpers::to_timestamp( isset( $s['period_start'] ) ? $s['period_start'] : '' );
			$end   = WCP_Helpers::to_timestamp( isset( $s['period_end'] ) ? $s['period_end'] : '' );
		}

		if ( $start && $now < $start ) {
			$out['state']  = 'upcoming';
			$out['target'] = $start;
			$out['label']  = isset( $s['period_label_upcoming'] ) ? $s['period_label_upcoming'] : '';
		} elseif ( $end && $now >= $end ) {
			$out['state'] = 'ended';
		} else {
			$out['target'] = $end;
			$out['label']  = isset( $s['period_label_active'] ) ? $s['period_label_active'] : '';
		}
		return $out;
	}

	/**
	 * Faut-il afficher le widget ? Gère « masquer hors période » (toujours visible dans l'éditeur).
	 */
	protected function period_allows_render( array $s, array $period ) {
		if ( ! $period['enabled'] || 'active' === $period['state'] ) {
			return true;
		}
		$outside = isset( $s['period_outside'] ) ? $s['period_outside'] : 'hide';
		if ( 'hide' === $outside && ! $this->is_editor() ) {
			return false;
		}
		return true;
	}

	/** Les produits doivent-ils être affichés selon la période ? */
	protected function period_shows_products( array $s, array $period ) {
		if ( ! $period['enabled'] || 'active' === $period['state'] ) {
			return true;
		}
		$outside = isset( $s['period_outside'] ) ? $s['period_outside'] : 'hide';
		return 'teaser' !== $outside || $this->is_editor();
	}

	protected function period_countdown( array $s, array $period, $class = '', $tiles = false ) {
		if ( ! $period['enabled'] || ! $period['target'] || ! $this->yes( $s, 'period_show_countdown' ) ) {
			return '';
		}
		$outside = isset( $s['period_outside'] ) ? $s['period_outside'] : 'hide';
		if ( 'upcoming' === $period['state'] ) {
			$on_end = 'reload';
		} else {
			$on_end = 'hide' === $outside ? 'hide-widget' : ( 'teaser' === $outside ? 'reload' : 'hide' );
		}
		$html = '<span class="wcp-period ' . esc_attr( $class ) . '">';
		if ( '' !== $period['label'] ) {
			$html .= '<span class="wcp-period__label">' . esc_html( $period['label'] ) . '</span>';
		}
		$html .= WCP_Helpers::countdown_html(
			$period['target'],
			array(
				'show_days'   => $this->yes( $s, 'period_show_days' ),
				'on_end'      => $on_end,
				'show_labels' => $tiles,
				'class'       => $tiles ? 'wcp-countdown--tiles' : '',
				'labels'      => $tiles
					? array(
						'd' => __( 'jours', 'woo-categorie-plus' ),
						'h' => __( 'heures', 'woo-categorie-plus' ),
						'm' => __( 'min', 'woo-categorie-plus' ),
						's' => __( 'sec', 'woo-categorie-plus' ),
					)
					: null,
			)
		);
		return $html . '</span>';
	}

	protected function period_editor_hint( array $s, array $period ) {
		if ( ! $period['enabled'] || 'active' === $period['state'] ) {
			return;
		}
		$this->editor_notice(
			'upcoming' === $period['state']
				? __( 'Période pas encore commencée : ce que vous voyez dépend du réglage « Hors période » (aperçu éditeur).', 'woo-categorie-plus' )
				: __( 'Période terminée : ce que vous voyez dépend du réglage « Hors période » (aperçu éditeur).', 'woo-categorie-plus' )
		);
	}

	/* ==================================================================
	 * Rendu : bloc de produits (grille/carrousel + défilement infini)
	 * ================================================================== */

	/**
	 * @param array $s      Réglages.
	 * @param array $result Résultat de WCP_Helpers::query_page().
	 * @param array $o      cats (int[] filtrables), lazy (bool : panneau chargé plus tard), eager (int).
	 */
	protected function render_products( array $s, array $result, array $o = array() ) {
		$o = wp_parse_args(
			$o,
			array(
				'cats'  => array(),
				'lazy'  => false,
				'eager' => 0,
				'class' => '',
			)
		);

		$carousel   = isset( $s['layout'] ) && 'carousel' === $s['layout'];
		$pagination = isset( $s['pagination'] ) ? $s['pagination'] : 'none';
		$card       = WCP_Helpers::card_options( $s );
		$per_page   = $this->per_page( $s );
		$feed_on    = 'none' !== $pagination || $o['lazy'] || $o['cats'];

		$attrs = '';
		if ( $feed_on ) {
			$attrs = WCP_Ajax::feed_attributes(
				$result['args'],
				$card,
				$per_page,
				'none' === $pagination ? 1 : (int) ( isset( $s['max_pages'] ) ? $s['max_pages'] : 0 ),
				$o['lazy'] ? 0 : 1,
				$o['lazy'] ? true : ( 'none' !== $pagination && $result['has_more'] ),
				$o['cats']
			);
		}

		printf(
			'<div class="wcp-feed %s" data-mode="%s" data-layout="%s"%s>',
			esc_attr( $o['class'] ),
			esc_attr( $pagination ),
			$carousel ? 'carousel' : 'grid',
			$attrs // Déjà échappé.
		);

		if ( $carousel ) {
			echo '<div class="wcp-scroller' . ( $this->yes( $s, 'show_arrows' ) ? ' has-arrows' : '' ) . '">';
			if ( $this->yes( $s, 'show_arrows' ) ) {
				echo $this->arrow( 'prev', __( 'Précédent', 'woo-categorie-plus' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
		}

		echo '<div class="wcp-products wcp-products--' . ( $carousel ? 'carousel wcp-scroller__viewport' : 'grid' ) . '">';
		$i = 0;
		foreach ( $result['products'] as $product ) {
			echo WCP_Helpers::render_card( $product, $card, $i < $o['eager'] ); // phpcs:ignore WordPress.Security.EscapeOutput
			++$i;
		}
		echo '</div>';

		if ( $carousel ) {
			if ( $this->yes( $s, 'show_arrows' ) ) {
				echo $this->arrow( 'next', __( 'Suivant', 'woo-categorie-plus' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</div>';
		}

		if ( $feed_on ) {
			echo '<template class="wcp-skeleton-tpl">' . WCP_Helpers::skeleton_template() . '</template>'; // phpcs:ignore WordPress.Security.EscapeOutput
			if ( ! $carousel && 'infinite' === $pagination ) {
				echo '<div class="wcp-feed__sentinel" aria-hidden="true"></div>';
			}
			if ( ! $carousel && 'button' === $pagination ) {
				printf(
					'<div class="wcp-feed__more"><button type="button" class="wcp-more"%s>%s</button></div>',
					( ! $o['lazy'] && ! $result['has_more'] ) ? ' hidden' : '',
					esc_html( isset( $s['more_text'] ) && '' !== $s['more_text'] ? $s['more_text'] : __( 'Voir plus', 'woo-categorie-plus' ) )
				);
			}
			$end_text = isset( $s['end_text'] ) ? $s['end_text'] : '';
			printf(
				'<div class="wcp-feed__status" aria-live="polite" data-end-text="%s"></div>',
				esc_attr( $end_text )
			);
		}

		echo '</div>';
	}
}
