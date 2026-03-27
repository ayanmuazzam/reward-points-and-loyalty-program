<?php
namespace FME_PAR\Utils;

use FME_PAR\Services\PointsService;

/**
 * Settings Helper
 *
 * Provides helper functions for dynamically populating settings options
 *
 * @package FME_PAR
 * @subpackage Utils
 * @since 1.0.0
 */
class SettingsHelper {

	/**
	 * Product Recommendations Model
	 *
	 * @var ProductRecommendations
	 */
	private $productRecommendationsModel;

	/**
	 * Constructor
	 */
	public function __construct() {
	}

	/**
	 * Get a general setting value by key
	 *
	 * @param string $key     Setting key (e.g. 'earning_rate_spend', 'redemption_rate_points')
	 * @param mixed  $default Default value if not found
	 * @return mixed
	 */
	public static function getGeneral( $key, $default = null ) {
		return PointsService::boot()->getGeneralSetting( $key, $default );
	}

	/**
	 * Get a message setting value by key
	 *
	 * @param string $key     Setting key (e.g. 'single_product_message', 'cart_redemption_message')
	 * @param mixed  $default Default value if not found
	 * @return mixed
	 */
	public static function getMessage( $key, $default = null ) {
		$settings = \FME_PAR\Core\Woo\WooSettings::getSettings();
		$messages = isset( $settings['messages'] ) ? $settings['messages'] : array();
		if ( isset( $messages[ $key ]['value'] ) ) {
			return $messages[ $key ]['value'];
		}
		return $default;
	}
}
