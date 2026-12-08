<?php
/**
 * Plugin Name:       Woo Catégorie Plus
 * Plugin URI:        https://github.com/darkcodeur221/woo-categorie-plus
 * Description:       Widgets Elementor modernes pour WooCommerce : grilles et barres de catégories, colonnes de catégories, boîtes produits, ventes flash avec période de promotion et compte à rebours, onglets de catégories et flux produits avec défilement infini.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            darkcodeur221
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       woo-categorie-plus
 * Domain Path:       /languages
 * Requires Plugins:  woocommerce, elementor
 * WC requires at least: 6.0
 * WC tested up to:   9.5
 * Elementor tested up to: 3.27
 *
 * @package WooCategoriePlus
 */

defined( 'ABSPATH' ) || exit;

define( 'WCP_VERSION', '1.0.0' );
define( 'WCP_FILE', __FILE__ );
define( 'WCP_PATH', plugin_dir_path( __FILE__ ) );
define( 'WCP_URL', plugin_dir_url( __FILE__ ) );

require_once WCP_PATH . 'includes/class-wcp-plugin.php';

add_action( 'plugins_loaded', array( 'WCP_Plugin', 'instance' ), 20 );

// Compatibilité HPOS (High-Performance Order Storage) de WooCommerce.
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);
