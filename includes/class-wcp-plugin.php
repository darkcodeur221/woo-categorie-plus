<?php
/**
 * Classe principale : vérifie les dépendances, enregistre les assets,
 * la catégorie Elementor, les widgets et l'endpoint AJAX.
 *
 * @package WooCategoriePlus
 */

defined( 'ABSPATH' ) || exit;

final class WCP_Plugin {

	/** @var WCP_Plugin|null */
	private static $instance = null;

	/** Widgets fournis : fichier => classe. */
	const WIDGETS = array(
		'class-widget-category-grid.php'    => 'WCP_Widget_Category_Grid',
		'class-widget-category-bar.php'     => 'WCP_Widget_Category_Bar',
		'class-widget-category-columns.php' => 'WCP_Widget_Category_Columns',
		'class-widget-product-box.php'      => 'WCP_Widget_Product_Box',
		'class-widget-flash-sale.php'       => 'WCP_Widget_Flash_Sale',
		'class-widget-category-tabs.php'    => 'WCP_Widget_Category_Tabs',
		'class-widget-product-feed.php'     => 'WCP_Widget_Product_Feed',
	);

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		load_plugin_textdomain( 'woo-categorie-plus', false, dirname( plugin_basename( WCP_FILE ) ) . '/languages' );

		if ( ! class_exists( 'WooCommerce' ) || ! did_action( 'elementor/loaded' ) ) {
			add_action( 'admin_notices', array( $this, 'missing_dependencies_notice' ) );
			return;
		}

		require_once WCP_PATH . 'includes/class-wcp-helpers.php';
		require_once WCP_PATH . 'includes/class-wcp-ajax.php';

		WCP_Ajax::init();

		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );
		add_action( 'elementor/frontend/after_register_scripts', array( $this, 'register_assets' ) );
		add_action( 'elementor/frontend/after_register_styles', array( $this, 'register_assets' ) );
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );

		// La liste des catégories (mise en cache) est invalidée dès qu'une catégorie change.
		foreach ( array( 'created_product_cat', 'edited_product_cat', 'delete_product_cat' ) as $hook ) {
			add_action( $hook, array( 'WCP_Helpers', 'flush_term_cache' ) );
		}
	}

	public function missing_dependencies_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>';
		echo esc_html__( 'Woo Catégorie Plus nécessite WooCommerce et Elementor actifs pour fonctionner.', 'woo-categorie-plus' );
		echo '</p></div>';
	}

	/**
	 * Les assets sont seulement « enregistrés » ici : Elementor ne les charge
	 * que sur les pages qui utilisent réellement un widget du plugin.
	 */
	public function register_assets() {
		if ( wp_script_is( 'wcp-widgets', 'registered' ) ) {
			return;
		}

		wp_register_style( 'wcp-widgets', WCP_URL . 'assets/css/wcp.css', array(), WCP_VERSION );

		$script_args = version_compare( get_bloginfo( 'version' ), '6.3', '>=' )
			? array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
			: true;
		wp_register_script( 'wcp-widgets', WCP_URL . 'assets/js/wcp.js', array(), WCP_VERSION, $script_args );

		wp_localize_script(
			'wcp-widgets',
			'wcpData',
			array(
				'ajaxUrl' => WC_AJAX::get_endpoint( 'wcp_products' ),
				'i18n'    => array(
					'error' => __( 'Impossible de charger plus de produits.', 'woo-categorie-plus' ),
					'retry' => __( 'Réessayer', 'woo-categorie-plus' ),
				),
			)
		);
	}

	public function register_category( $elements_manager ) {
		$elements_manager->add_category(
			'woo-categorie-plus',
			array(
				'title' => __( 'Woo Catégorie Plus', 'woo-categorie-plus' ),
				'icon'  => 'eicon-woocommerce',
			)
		);
	}

	public function register_widgets( $widgets_manager ) {
		require_once WCP_PATH . 'includes/widgets/class-wcp-widget-base.php';
		foreach ( self::WIDGETS as $file => $class ) {
			require_once WCP_PATH . 'includes/widgets/' . $file;
			$widgets_manager->register( new $class() );
		}
	}
}
