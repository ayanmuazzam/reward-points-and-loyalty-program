<?php
/**
 * Loyalty Tiers Controller
 *
 * Wires up the Loyalty Tiers feature:
 * - Tracks order spend for the "Total Spent" tier basis.
 * - Provides a central place to later add hooks for displaying tier badges, etc.
 *
 * @package FME_PAR
 * @subpackage Controllers
 * @since 1.0.0
 */

namespace FME_PAR\Controllers;

use FME_PAR\Models\LoyaltyTiers;
use FME_PAR\Services\PointsService;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LoyaltyTiersController {

	/**
	 * Singleton instance.
	 *
	 * @var LoyaltyTiersController|null
	 */
	private static $instance = null;

	/**
	 * Loyalty Tiers Model instance.
	 * 
	 * @var LoyaltyTiers
	 */
	private $loyaltyModel;

	private function __construct() {
		$this->loyaltyModel = LoyaltyTiers::boot();
		$this->registerHooks();
	}

	/**
	 * Initialise singleton.
	 *
	 * @return LoyaltyTiersController
	 */
	public static function init() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register WordPress / WooCommerce hooks.
	 *
	 * @return void
	 */
	private function registerHooks() {
		// Track total spent for tier basis = "spent".
		add_action( 'woocommerce_order_status_completed', array( $this, 'onOrderCompletedOrProcessing' ), 5, 2 );
		add_action( 'woocommerce_order_status_processing', array( $this, 'onOrderCompletedOrProcessing' ), 5, 2 );
	}

	/**
	 * When an order is completed/processing, record spend for loyalty tiers.
	 *
	 * @param int       $order_id
	 * @param \WC_Order $order
	 * @return void
	 */
	public function onOrderCompletedOrProcessing( $order_id, $order = null ) {
		if ( ! $this->loyaltyModel->isEnabled() ) {
			return;
		}

		if ( ! $order ) {
			$order = wc_get_order( $order_id );
		}
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$user_id = (int) $order->get_user_id();
		if ( $user_id <= 0 ) {
			return;
		}

		// Only track when tier basis uses "spent".
		if ( 'spent' !== $this->loyaltyModel->getTierBasis() ) {
			return;
		}

		// Use the same logic as general earning settings for consistency.
		$points_service = PointsService::boot();
		$amount         = (float) $points_service->getOrderAmountForPoints( $order );
		if ( $amount <= 0 ) {
			return;
		}

		$this->loyaltyModel->addToTotalSpent( $user_id, $amount );
	}
}
