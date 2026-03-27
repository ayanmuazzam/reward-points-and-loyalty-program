<?php
/**
 * Cart Redemption Model
 *
 * Handles points-to-redeem storage in WooCommerce session.
 *
 * @package FME_PAR
 * @subpackage Models
 */

namespace FME_PAR\Models;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CartRedemption {

	const CART_SESSION_KEY = 'fme_par_points_to_redeem';

	/**
	 * Singleton instance.
	 *
	 * @var CartRedemption|null
	 */
	private static $instance = null;

	/**
	 * Private constructor for singleton.
	 */
	private function __construct() {}

	/**
	 * Get the singleton instance.
	 *
	 * @return CartRedemption
	 */
	public static function boot() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Get points to redeem from cart session.
	 *
	 * @return int
	 */
	public function getPointsToRedeem() {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return 0;
		}
		return (int) WC()->session->get( self::CART_SESSION_KEY, 0 );
	}

	/**
	 * Set points to redeem in cart session.
	 *
	 * @param int $points Points to redeem.
	 * @return void
	 */
	public function setPointsToRedeem( $points ) {
		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->set( self::CART_SESSION_KEY, max( 0, (int) $points ) );
		}
	}

	/**
	 * Clear points redemption from session.
	 *
	 * @return void
	 */
	public function clearPointsRedemption() {
		$this->setPointsToRedeem( 0 );
	}
}
