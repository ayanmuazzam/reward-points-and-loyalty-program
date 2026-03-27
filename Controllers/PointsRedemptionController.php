<?php
namespace FME_PAR\Controllers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use FME_PAR\Models\UserPoints;
use FME_PAR\Services\PointsService;
use FME_PAR\Models\CartRedemption;

/**
 * Class PointsRedemptionController
 *
 * Handles points redemption functionality on the frontend.
 *
 * @package FME_PAR
 * @subpackage Controllers
 */
class PointsRedemptionController {
	/**
	 * Singleton instance
	 *
	 * @var PointsRedemptionController|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance
	 *
	 * @return PointsRedemptionController
	 */
	public static function init() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 */
	public function __construct() {}

	/**
	 * AJAX: Apply points to cart
	 *
	 * @param array $request
	 */
	public function ajaxApplyPoints( $request ) {
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Please log in to redeem points.', 'reward-points-and-loyalty-program' ) ) );
		}
		if ( ! isset( $request['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $request['nonce'] ) ), 'fme_par_frontend_actions' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'reward-points-and-loyalty-program' ) ) );
		}
		$points = isset( $request['points'] ) ? (int) $request['points'] : 0;
		if ( $points <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid number of points.', 'reward-points-and-loyalty-program' ) ) );
		}
		$points_model   = UserPoints::boot();
		$points_service = PointsService::boot();
		$balance        = $points_model->getPointsBalance();
		if ( $points > $balance ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient points balance.', 'reward-points-and-loyalty-program' ) ) );
		}
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			wp_send_json_error( array( 'message' => __( 'Cart not available.', 'reward-points-and-loyalty-program' ) ) );
		}
		$cart_subtotal = (float) WC()->cart->get_subtotal();
		if ( ! $points_service->cartMeetsMinForRedemption( $cart_subtotal ) ) {
			wp_send_json_error( array( 'message' => __( 'Minimum cart total not met.', 'reward-points-and-loyalty-program' ) ) );
		}
		$max_discount = $points_service->getMaxDiscountForCart( $cart_subtotal );
		$max_points   = $points_service->discountValueToPoints( $max_discount );
		$max_points   = min( $max_points, $balance );
		if ( $points > $max_points ) {
			$points = $max_points;
		}
		CartRedemption::boot()->setPointsToRedeem( $points );
		$discount = $points_service->pointsToDiscountValue( $points );
		$message_html = wp_kses_post(
			sprintf(
				/* translators: %1$s: points value, %2$s: discount value */
				__( '%1$s points applied. Discount: %2$s', 'reward-points-and-loyalty-program' ),
				number_format_i18n( $points ),
				wc_price( $discount )
			)
		);
		wp_send_json_success( array(
			'message'  => $message_html,
			'points'   => $points,
			'discount' => $discount,
		) );
	}

	/**
	 * AJAX: Remove points from cart
	 *
	 * @param array $request
	 */
	public function ajaxRemovePoints( $request ) {
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Please log in.', 'reward-points-and-loyalty-program' ) ) );
		}
		if ( ! isset( $request['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $request['nonce'] ) ), 'fme_par_frontend_actions' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'reward-points-and-loyalty-program' ) ) );
		}
		CartRedemption::boot()->clearPointsRedemption();
		wp_send_json_success( array( 'message' => __( 'Points removed.', 'reward-points-and-loyalty-program' ) ) );
	}
}
