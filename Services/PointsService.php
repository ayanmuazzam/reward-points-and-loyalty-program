<?php
/**
 * Points Service
 *
 * Applies general settings for points earning and redemption calculations.
 * Uses the general tab configuration from Configs.
 *
 * @package FME_PAR
 * @subpackage Services
 * @since 1.0.0
 */

namespace FME_PAR\Services;

use FME_PAR\Core\Woo\WooSettings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PointsService
 *
 * Handles points earning and redemption logic based on general settings.
 */
class PointsService {

	/**
	 * Singleton instance
	 *
	 * @var PointsService|null
	 */
	private static $instance = null;

	/**
	 * Cached general settings
	 *
	 * @var array|null
	 */
	private $general_settings = null;

	/**
	 * Get the singleton instance
	 *
	 * @return PointsService
	 */
	public static function boot() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Get general settings with merged values from database
	 *
	 * @return array
	 */
	public function getGeneralSettings() {
		if ( null !== $this->general_settings ) {
			return $this->general_settings;
		}
		$all_settings = WooSettings::getSettings();
		$this->general_settings = isset( $all_settings['general'] ) ? $all_settings['general'] : array();
		return $this->general_settings;
	}

	/**
	 * Get a single general setting value by key
	 *
	 * @param string $key Setting key (e.g. 'earning_rate_spend', 'redemption_rate_points')
	 * @param mixed  $default Default value if not found
	 * @return mixed
	 */
	public function getGeneralSetting( $key, $default = null ) {
		$settings = $this->getGeneralSettings();
		if ( isset( $settings[ $key ]['value'] ) ) {
			return $settings[ $key ]['value'];
		}
		return $default;
	}

	/**
	 * Calculate points earned for a given order amount
	 *
	 * Uses: earning_rate_spend, earning_rate_points, rounding_mode, calculate_points_on
	 *
	 * @param float $amount Order amount (subtotal, subtotal+tax, or total based on setting)
	 * @return int Points to award
	 */
	public function calculatePointsEarned( $amount ) {
		$spend_per_point = (float) $this->getGeneralSetting( 'earning_rate_spend', 1 );
		$points_per_spend = (float) $this->getGeneralSetting( 'earning_rate_points', 1 );

		if ( $spend_per_point <= 0 ) {
			return 0;
		}

		$raw_points = ( $amount / $spend_per_point ) * $points_per_spend;
		return $this->roundPoints( $raw_points );
	}

	/**
	 * Round points according to rounding_mode setting
	 *
	 * @param float $points Raw points value
	 * @return int
	 */
	public function roundPoints( $points ) {
		$mode = $this->getGeneralSetting( 'rounding_mode', 'floor' );
		switch ( $mode ) {
			case 'ceil':
				return (int) ceil( $points );
			case 'round':
				return (int) round( $points );
			case 'floor':
			default:
				return (int) floor( $points );
		}
	}

	/**
	 * Get the order amount to use for points calculation
	 *
	 * @param \WC_Order $order WooCommerce order
	 * @return float
	 */
	public function getOrderAmountForPoints( $order ) {
		$calculate_on = $this->getGeneralSetting( 'calculate_points_on', 'subtotal' );
		switch ( $calculate_on ) {
			case 'subtotal_plus_tax':
				return (float) $order->get_subtotal() + (float) $order->get_total_tax();
			case 'total':
				return (float) $order->get_total();
			case 'subtotal':
			default:
				return (float) $order->get_subtotal();
		}
	}

	/**
	 * Convert points to discount value (in store currency)
	 *
	 * Uses: redemption_rate_points, redemption_rate_value
	 *
	 * @param int $points Number of points to redeem
	 * @return float Dollar value
	 */
	public function pointsToDiscountValue( $points ) {
		$points_per_dollar = (float) $this->getGeneralSetting( 'redemption_rate_points', 100 );
		$value_per_redemption = (float) $this->getGeneralSetting( 'redemption_rate_value', 1 );

		if ( $points_per_dollar <= 0 ) {
			return 0.0;
		}

		return ( $points / $points_per_dollar ) * $value_per_redemption;
	}

	/**
	 * Convert discount value to points required
	 *
	 * @param float $discount_value Dollar amount
	 * @return int Points required
	 */
	public function discountValueToPoints( $discount_value ) {
		$points_per_dollar = (float) $this->getGeneralSetting( 'redemption_rate_points', 100 );
		$value_per_redemption = (float) $this->getGeneralSetting( 'redemption_rate_value', 1 );

		if ( $value_per_redemption <= 0 ) {
			return 0;
		}

		$raw_points = ( $discount_value / $value_per_redemption ) * $points_per_dollar;
		return $this->roundPoints( $raw_points );
	}

	/**
	 * Check if partial redemption is allowed
	 *
	 * @return bool
	 */
	public function isPartialRedemptionAllowed() {
		return \FME_PAR\isTruthy( $this->getGeneralSetting( 'partial_redemption', false ) );
	}

	/**
	 * Get minimum cart subtotal required for redemption
	 *
	 * @return float
	 */
	public function getMinCartSubtotalForRedemption() {
		return (float) $this->getGeneralSetting( 'min_cart_subtotal', 0 );
	}

	/**
	 * Calculate maximum discount allowed for a cart total
	 *
	 * Uses: max_discount_type, max_discount_value
	 *
	 * @param float $cart_total Cart subtotal/total
	 * @return float Maximum discount amount in dollars
	 */
	public function getMaxDiscountForCart( $cart_total ) {
		$type  = $this->getGeneralSetting( 'max_discount_type', 'percentage' );
		$value = (float) $this->getGeneralSetting( 'max_discount_value', 100 );

		if ( 'fixed' === $type ) {
			return $value;
		}
		return ( $cart_total * $value ) / 100;
	}

	/**
	 * Check if cart meets minimum for redemption
	 *
	 * @param float $cart_subtotal Cart subtotal
	 * @return bool
	 */
	public function cartMeetsMinForRedemption( $cart_subtotal ) {
		return $cart_subtotal >= $this->getMinCartSubtotalForRedemption();
	}
}
