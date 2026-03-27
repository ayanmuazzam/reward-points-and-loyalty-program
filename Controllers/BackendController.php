<?php
namespace FME_PAR\Controllers;

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

// Core
use FME_PAR\Core\Woo\WooSettings;
use FME_PAR\Core\ResponseHelper;
use FME_PAR\Models\PointsAndRewards;
use FME_PAR\Models\UserPoints;
use Automattic\WooCommerce\Utilities\OrderUtil;
use Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController;

use function FME_PAR\isTruthy;
/**
 * Class BackendController
 * Handles the rendering of plugin settings in the WordPress admin area
 *
 * This class is responsible for generating the HTML output of plugin settings
 * in the WordPress admin interface. It processes configuration arrays and converts
 * them into properly formatted form fields with proper styling and layout.
 *
 * @package FME_PAR
 * @subpackage App\Controllers
 */
class BackendController {
	/**
	 * Singleton instance
	 *
	 * @var BackendController|null
	 */
	private static $instance = null;

	/**
	 * Points and Rewards model instance
	 *
	 * @var PointsAndRewards|null
	 */
	private $pointsAndRewardsModel = null;

	/**
	 * Plugin settings configuration array
	 * Contains all settings fields with their default values, labels, descriptions and types
	 *
	 * @var array
	 */
	private $settings = array();

	/**
	 * Plugin settings configuration array
	 * Contains all settings fields with their default values, labels, descriptions and types
	 *
	 * @var array
	 */
	public function __construct() {
		// Load plugin settings
		$this->settings = WooSettings::getSettings();
		// Initialize UserPoints model instance
		$this->pointsAndRewardsModel = UserPoints::boot();
	}

	/**
	 * Get the singleton instance of the class
	 *
	 * @return BackendController
	 */
	public static function init() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * AJAX: Manually adjust a customer's points balance from admin.
	 *
	 * @param array $request Raw request data.
	 */
	public function ajaxAdjustPoints( $request ) {
		// Capability check.
		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to adjust points.', 'reward-points-and-loyalty-program' ),
				)
			);
		}

		// Nonce check.
		if ( ! isset( $request['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $request['nonce'] ) ), 'fme_par_admin_actions' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Security check failed.', 'reward-points-and-loyalty-program' ),
				)
			);
		}

		$user_id = isset( $request['user_id'] ) ? (int) $request['user_id'] : 0;
		$amount  = isset( $request['points'] ) ? (int) $request['points'] : 0;
		$mode    = isset( $request['mode'] ) ? sanitize_text_field( wp_unslash( $request['mode'] ) ) : '';
		$note    = isset( $request['note'] ) ? sanitize_textarea_field( wp_unslash( $request['note'] ) ) : '';

		if ( $user_id <= 0 || ! get_userdata( $user_id ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid customer.', 'reward-points-and-loyalty-program' ),
				)
			);
		}

		if ( $amount <= 0 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Please enter a positive number of points.', 'reward-points-and-loyalty-program' ),
				)
			);
		}

		if ( ! in_array( $mode, array( 'add', 'remove' ), true ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid adjustment mode.', 'reward-points-and-loyalty-program' ),
				)
			);
		}

		$model = $this->pointsAndRewardsModel;

		if ( 'add' === $mode ) {
			$new_balance = $model->addPoints(
				$user_id,
				$amount,
				'manual',
				'admin',
				0,
				$note ? $note : __( 'Manual points adjustment (admin)', 'reward-points-and-loyalty-program' )
			);

			wp_send_json_success(
				array(
					'message' => sprintf(
						/* translators: 1: points, 2: new balance */
						__( 'Added %1$d points. New balance: %2$d.', 'reward-points-and-loyalty-program' ),
						$amount,
						(int) $new_balance
					),
					'balance' => (int) $new_balance,
				)
			);
		}

		// Remove mode.
		$new_balance = $model->subtractPoints(
			$user_id,
			$amount,
			'manual',
			'admin',
			0,
			$note ? $note : __( 'Manual points deduction (admin)', 'reward-points-and-loyalty-program' )
		);

		if ( -1 === $new_balance ) {
			wp_send_json_error(
				array(
					'message' => __( 'Insufficient points balance to remove that many points.', 'reward-points-and-loyalty-program' ),
				)
			);
		}

		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: 1: points, 2: new balance */
					__( 'Removed %1$d points. New balance: %2$d.', 'reward-points-and-loyalty-program' ),
					$amount,
					(int) $new_balance
				),
				'balance' => (int) $new_balance,
			)
		);
	}
}
