<?php
/**
 * Emails Controller
 *
 * Sends points-related emails based on the "Emails" settings tab:
 * - Points earned notifications.
 * - Points redeemed notifications.
 *
 * It listens to internal points events fired by the PointsAndRewards model.
 *
 * @package FME_PAR
 * @subpackage Controllers
 * @since 1.0.0
 */

namespace FME_PAR\Controllers;

use FME_PAR\Models\Emails;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EmailsController {

	/**
	 * Singleton instance.
	 *
	 * @var EmailsController|null
	 */
	private static $instance = null;

	/**
	 * Emails model instance for accessing email settings and templates.
	 * 
	 * @var Emails
	 */
	private $emailsModel;

	private function __construct() {
		$this->emailsModel = Emails::boot();
		$this->registerHooks();
	}

	/**
	 * Initialise singleton.
	 *
	 * @return EmailsController
	 */
	public static function init() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register internal hooks for points changes.
	 *
	 * @return void
	 */
	private function registerHooks() {
		add_action( 'fme_par_points_added', array( $this, 'onPointsAdded' ), 10, 7 );
		add_action( 'fme_par_points_subtracted', array( $this, 'onPointsSubtracted' ), 10, 7 );
	}

	/**
	 * Handle points added event and send "points earned" email if enabled.
	 *
	 * @param int    $user_id User ID.
	 * @param int    $points Points added (positive).
	 * @param int    $balance_after New balance.
	 * @param string $type Transaction type.
	 * @param string $reference Reference.
	 * @param int    $reference_id Reference ID.
	 * @param string $note Optional note.
	 * @return void
	 */
	public function onPointsAdded( $user_id, $points, $balance_after, $type, $reference, $reference_id, $note ) {
		$user_id = (int) $user_id;
		$points  = (int) $points;

		if ( $user_id <= 0 || $points <= 0 ) {
			return;
		}

		if ( ! $this->emailsModel->isEarnedEmailEnabled() ) {
			return;
		}

		$user = get_userdata( $user_id );
		if ( ! $user || empty( $user->user_email ) ) {
			return;
		}

		$subject = $this->emailsModel->getEarnedSubject();
		$heading = $this->emailsModel->getEarnedHeading();

		$type_labels = array(
			'order_earned' => __( 'Order Earned', 'reward-points-and-loyalty-program' ),
			'registration' => __( 'Registration Bonus', 'reward-points-and-loyalty-program' ),
			'review'       => __( 'Product Review', 'reward-points-and-loyalty-program' ),
			'birthday'     => __( 'Birthday Bonus', 'reward-points-and-loyalty-program' ),
			'daily_login'  => __( 'Daily Login', 'reward-points-and-loyalty-program' ),
			'manual'       => __( 'Manual Adjustment', 'reward-points-and-loyalty-program' ),
		);

		$reason = isset( $type_labels[ $type ] ) ? $type_labels[ $type ] : $type;

		$inner_body  = '<h2>' . esc_html( $heading ) . '</h2>';
		$inner_body .= '<p>' . esc_html(
			sprintf(
				/* translators: 1: points earned, 2: reason label. */
				__( 'You just earned %1$d points (%2$s).', 'reward-points-and-loyalty-program' ),
				$points,
				$reason
			)
		) . '</p>';
		$inner_body .= '<p>' . esc_html(
			sprintf(
				/* translators: %d: current points balance. */
				__( 'Your new points balance is %d.', 'reward-points-and-loyalty-program' ),
				$balance_after
			)
		) . '</p>';

		$full_body = $this->emailsModel->renderTemplate( $subject, $inner_body );
		$headers   = $this->emailsModel->getHeaders();

		// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.wp_mail_wp_mail
		wp_mail( $user->user_email, $subject, $full_body, $headers );
	}

	/**
	 * Handle points subtracted event and send "points redeemed" email if enabled.
	 *
	 * Only transactions with type "redeemed" will trigger the email.
	 *
	 * @param int    $user_id User ID.
	 * @param int    $points Points subtracted (positive).
	 * @param int    $balance_after New balance.
	 * @param string $type Transaction type.
	 * @param string $reference Reference.
	 * @param int    $reference_id Reference ID.
	 * @param string $note Optional note.
	 * @return void
	 */
	public function onPointsSubtracted( $user_id, $points, $balance_after, $type, $reference, $reference_id, $note ) {
		$user_id = (int) $user_id;
		$points  = (int) $points;

		if ( $user_id <= 0 || $points <= 0 ) {
			return;
		}

		// We only send emails for "redeemed" type.
		if ( 'redeemed' !== $type ) {
			return;
		}

		if ( ! $this->emailsModel->isRedeemedEmailEnabled() ) {
			return;
		}

		$user = get_userdata( $user_id );
		if ( ! $user || empty( $user->user_email ) ) {
			return;
		}

		$subject = $this->emailsModel->getRedeemedSubject();
		$heading = $this->emailsModel->getRedeemedHeading();

		$inner_body  = '<h2>' . esc_html( $heading ) . '</h2>';
		$inner_body .= '<p>' . esc_html(
			sprintf(
				/* translators: %d: points redeemed. */
				__( 'You have redeemed %d points.', 'reward-points-and-loyalty-program' ),
				$points
			)
		) . '</p>';
		$inner_body .= '<p>' . esc_html(
			sprintf(
				/* translators: %d: current points balance. */
				__( 'Your remaining points balance is %d.', 'reward-points-and-loyalty-program' ),
				$balance_after
			)
		) . '</p>';

		$full_body = $this->emailsModel->renderTemplate( $subject, $inner_body );
		$headers   = $this->emailsModel->getHeaders();

		// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.wp_mail_wp_mail
		wp_mail( $user->user_email, $subject, $full_body, $headers );
	}
}
