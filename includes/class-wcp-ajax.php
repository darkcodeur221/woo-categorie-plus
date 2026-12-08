<?php
/**
 * Défilement infini / « Voir plus » : endpoint AJAX léger.
 *
 * On utilise l'endpoint wc-ajax de WooCommerce (bien plus rapide qu'admin-ajax :
 * pas de chargement de l'administration) en GET.
 * La configuration du widget est envoyée signée (HMAC) : impossible de la
 * modifier côté navigateur pour lancer une autre requête.
 *
 * @package WooCategoriePlus
 */

defined( 'ABSPATH' ) || exit;

class WCP_Ajax {

	const ACTION = 'wcp_products';

	public static function init() {
		add_action( 'wc_ajax_' . self::ACTION, array( __CLASS__, 'handle' ) );
	}

	private static function sign( $payload ) {
		return hash_hmac( 'sha256', $payload, wp_salt( 'nonce' ) . '|wcp' );
	}

	/**
	 * Construit les attributs data-* d'un flux paginé.
	 *
	 * @param array $query     Arguments de requête normalisés (résultat de query_page()['args']).
	 * @param array $card      Options de carte.
	 * @param int   $per_page  Produits par chargement.
	 * @param int   $max_pages Pages max (0 = illimité).
	 * @param int   $page      Page déjà affichée.
	 * @param bool  $has_more  Reste-t-il des produits ?
	 * @param int[] $cats      Catégories autorisées pour le filtrage (onglets/puces).
	 */
	public static function feed_attributes( array $query, array $card, $per_page, $max_pages, $page, $has_more, array $cats = array() ) {
		$payload = base64_encode( // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
			wp_json_encode(
				array(
					'a' => $query,
					'c' => $card,
					'n' => (int) $per_page,
					'm' => (int) $max_pages,
					'k' => array_values( array_map( 'absint', $cats ) ),
				)
			)
		);
		return sprintf(
			' data-wcp-feed="%s" data-sig="%s" data-page="%d" data-more="%d"',
			esc_attr( $payload ),
			esc_attr( self::sign( $payload ) ),
			(int) $page,
			$has_more ? 1 : 0
		);
	}

	public static function handle() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- requête publique en lecture seule, protégée par signature HMAC.
		$payload = isset( $_GET['q'] ) ? preg_replace( '/[^A-Za-z0-9+\/=]/', '', wp_unslash( $_GET['q'] ) ) : '';
		$sig     = isset( $_GET['sig'] ) ? preg_replace( '/[^a-f0-9]/', '', wp_unslash( $_GET['sig'] ) ) : '';
		$page    = isset( $_GET['page'] ) ? absint( $_GET['page'] ) : 1;
		$cat     = isset( $_GET['cat'] ) ? absint( $_GET['cat'] ) : 0;
		// phpcs:enable

		if ( '' === $payload || ! hash_equals( self::sign( $payload ), $sig ) ) {
			wp_send_json_error( array( 'message' => 'invalid' ), 403 );
		}

		$data = json_decode( base64_decode( $payload ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		if ( ! is_array( $data ) || empty( $data['a'] ) || empty( $data['c'] ) ) {
			wp_send_json_error( array( 'message' => 'invalid' ), 400 );
		}

		$page      = max( 1, min( 200, $page ) );
		$max_pages = (int) $data['m'];
		if ( $max_pages && $page > $max_pages ) {
			wp_send_json_success(
				array(
					'html'     => '',
					'has_more' => false,
					'page'     => $page,
				)
			);
		}

		$args = $data['a'];
		if ( $cat ) {
			if ( ! in_array( $cat, (array) $data['k'], true ) ) {
				wp_send_json_error( array( 'message' => 'invalid' ), 403 );
			}
			$args['categories'] = array( $cat );
		}

		$result = WCP_Helpers::query_page( $args, $page, (int) $data['n'] );

		$html = '';
		foreach ( $result['products'] as $product ) {
			$html .= WCP_Helpers::render_card( $product, $data['c'] );
		}

		wp_send_json_success(
			array(
				'html'     => $html,
				'has_more' => $result['has_more'] && ( ! $max_pages || $page < $max_pages ),
				'page'     => $page,
			)
		);
	}
}
