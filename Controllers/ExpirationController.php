<?php
/**
 * Expiration Controller
 *
 * Implements settings from the "Expiration" tab:
 * - Points expiration via daily cron (FIFO against redemptions)
 * - Optional warning emails before expiry
 * - Refund/cancellation reversals (deduct earned, restore redeemed on refund)
 *
 * @package FME_PAR
 * @subpackage Controllers
 * @since 1.0.0
 */
namespace FME_PAR\Controllers;

use FME_PAR\Models\Expiration;
use FME_PAR\Models\PointsAndRewards;
use FME_PAR\Models\UserPoints;
use FME_PAR\Models\Emails;
use FME_PAR\Core\Woo\WooSettings;

use function FME_PAR\isTruthy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ExpirationController {
	const CRON_HOOK = 'fme_par_points_expiration_cron';
	const META_WARNING_SENT_DATE = '_fme_par_expiry_warning_last_sent_date';

	/**
	 * Singleton instance of the controller.
	 * 
	 * @var ExpirationController|null
	 */
	private static $instance = null;

	/**
	 * Expiration model instance for accessing settings and calculations.
	 * 
	 * @var Expiration
	 */
	private $expirationModel;

	/**
	 * Get the singleton instance of the ExpirationController.
	 *
	 * @return ExpirationController
	 */
	private function __construct() {
		$this->expirationModel = Expiration::boot();
		$this->registerHooks();
		$this->ensureCronScheduled();
	}

	/**
	 * Initialize the controller (singleton).
	 *
	 * @return ExpirationController
	 */
	public static function init() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register necessary hooks for cron and order status changes.
	 *
	 * @return void
	 */
	private function registerHooks() {
		add_action( self::CRON_HOOK, array( $this, 'runExpirationCron' ) );

		// Refund/cancellation hooks.
		add_action( 'woocommerce_order_status_refunded', array( $this, 'onOrderRefunded' ), 20, 2 );
		add_action( 'woocommerce_order_status_cancelled', array( $this, 'onOrderCancelled' ), 20, 2 );
	}

	/**
	 * Ensure the expiration cron job is scheduled.
	 *
	 * @return void
	 */
	private function ensureCronScheduled() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			// Schedule near "now", WP will run it on the next traffic hit.
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	/**
	 * Cron: expire points + send warning emails.
	 *
	 * @return void
	 */
	public function runExpirationCron() {
		// Nothing to do if neither expiration nor warnings are enabled.
		if ( ! $this->expirationModel->isExpirationEnabled() && ! $this->expirationModel->isWarningEnabled() ) {
			return;
		}

		PointsAndRewards::installHistoryTable();

		$users = $this->expirationModel->getUsersWithHistory();
		if ( empty( $users ) ) {
			return;
		}

		$now = new \DateTimeImmutable( 'now', wp_timezone() );

		foreach ( $users as $user_id ) {
			$user_id = (int) $user_id;
			if ( $user_id <= 0 ) {
				continue;
			}

			if ( $this->expirationModel->isExpirationEnabled() ) {
				$expired = $this->calculateExpiredPointsForUser( $user_id, $now );
				if ( $expired > 0 ) {
					UserPoints::boot()->subtractPoints(
						$user_id,
						$expired,
						'expired',
						'system',
						0,
						__( 'Points expired', 'reward-points-and-loyalty-program' )
					);
				}
			}

			if ( $this->expirationModel->isExpirationEnabled() && $this->expirationModel->isWarningEnabled() ) {
				$this->maybeSendExpiryWarningEmail( $user_id, $now );
			}
		}
	}

	/**
	 * Order refunded: optionally deduct earned points and restore redeemed points.
	 *
	 * @param int $order_id
	 * @param \WC_Order $order
	 * @return void
	 */
	public function onOrderRefunded( $order_id, $order = null ) {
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

		$points_awarded  = (int) $order->get_meta( '_fme_par_points_awarded', true );
		$points_redeemed = (int) $order->get_meta( '_fme_par_points_redeemed', true );

		// Deduct earned points if enabled (once).
		if ( $this->expirationModel->shouldDeductOnRefund() && $points_awarded > 0 ) {
			if ( ! $order->get_meta( '_fme_par_refund_points_deducted', true ) ) {
				UserPoints::boot()->subtractPoints(
					$user_id,
					$points_awarded,
					'refund_deduct',
					'order',
					(int) $order_id,
					sprintf( 
						/* translators: %d: order ID */
						__( 'Deducted points for refunded order #%d', 'reward-points-and-loyalty-program' ), (int) $order_id 
					)
				);
				$order->update_meta_data( '_fme_par_refund_points_deducted', 1 );
				// Allow earned points to be awarded again if order later returns to completed/processing.
				$order->delete_meta_data( '_fme_par_points_awarded' );
				$order->save();
			}
		}

		// Restore redeemed points if enabled (once).
		if ( $this->expirationModel->shouldRestoreRedeemedOnRefund() && $points_redeemed > 0 ) {
			if ( ! $order->get_meta( '_fme_par_refund_points_restored', true ) ) {
				UserPoints::boot()->addPoints(
					$user_id,
					$points_redeemed,
					'refund_restore',
					'order',
					(int) $order_id,
					sprintf(
						/* translators: %d: order ID */
						__( 'Restored redeemed points for refunded order #%d', 'reward-points-and-loyalty-program' ), (int) $order_id 
					)
				);
				$order->update_meta_data( '_fme_par_refund_points_restored', 1 );
				// Allow redeemed points to be deducted again if order later returns to completed/processing.
				$order->delete_meta_data( '_fme_par_points_redeemed_deducted' );
				$order->save();
			}
		}
	}

	/**
	 * Order cancelled: optionally deduct earned points.
	 *
	 * @param int $order_id
	 * @param \WC_Order $order
	 * @return void
	 */
	public function onOrderCancelled( $order_id, $order = null ) {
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

		$points_awarded = (int) $order->get_meta( '_fme_par_points_awarded', true );
		if ( ! $this->expirationModel->shouldDeductOnCancellation() || $points_awarded <= 0 ) {
			return;
		}

		if ( $order->get_meta( '_fme_par_cancel_points_deducted', true ) ) {
			return;
		}

		PointsAndRewards::boot()->subtractPoints(
			$user_id,
			$points_awarded,
			'cancel_deduct',
			'order',
			(int) $order_id,
			sprintf(
				/* translators: %d: order ID */
				__( 'Deducted points for cancelled order #%d', 'reward-points-and-loyalty-program' ), (int) $order_id 
			)
		);
		$order->update_meta_data( '_fme_par_cancel_points_deducted', 1 );
		// Allow earned points to be awarded again if order later returns to completed/processing.
		$order->delete_meta_data( '_fme_par_points_awarded' );
		$order->save();
	}

	/**
	 * Build a FIFO ledger from history and compute how many points are expired at $now.
	 *
	 * @param int               $user_id
	 * @param \DateTimeImmutable $now
	 * @return int
	 */
	private function calculateExpiredPointsForUser( $user_id, \DateTimeImmutable $now ) {
		$history = $this->expirationModel->getUserHistoryAsc( $user_id );
		if ( empty( $history ) ) {
			return 0;
		}

		$buckets = array();

		foreach ( $history as $row ) {
			$delta = (int) ( $row['points'] ?? 0 );
			if ( 0 === $delta ) {
				continue;
			}

			if ( $delta > 0 ) {
				$earned_at = (string) ( $row['created_at'] ?? '' );
				$expiry_at = $this->expirationModel->calculateExpiryAt( $earned_at );
				$buckets[] = array(
					'remaining' => $delta,
					'expiry_at' => $expiry_at, // DateTimeImmutable|null
				);
				continue;
			}

			// Consume negatives FIFO.
			$to_consume = abs( $delta );
			for ( $i = 0; $i < count( $buckets ) && $to_consume > 0; $i++ ) {
				if ( $buckets[ $i ]['remaining'] <= 0 ) {
					continue;
				}
				$take = min( $buckets[ $i ]['remaining'], $to_consume );
				$buckets[ $i ]['remaining'] -= $take;
				$to_consume -= $take;
			}
		}

		$expired_total = 0;
		foreach ( $buckets as $b ) {
			if ( (int) $b['remaining'] <= 0 ) {
				continue;
			}
			if ( ! ( $b['expiry_at'] instanceof \DateTimeImmutable ) ) {
				continue;
			}
			if ( $b['expiry_at'] <= $now ) {
				$expired_total += (int) $b['remaining'];
			}
		}

		return max( 0, (int) $expired_total );
	}

	/**
	 * Send a once-per-day warning email when points are expiring soon.
	 *
	 * @param int               $user_id
	 * @param \DateTimeImmutable $now
	 * @return void
	 */
	private function maybeSendExpiryWarningEmail( $user_id, \DateTimeImmutable $now ) {
		$warning_days = $this->expirationModel->getWarningDays();
		if ( $warning_days <= 0 ) {
			return;
		}

		$today = $now->format( 'Y-m-d' );
		$last_sent = (string) get_user_meta( $user_id, self::META_WARNING_SENT_DATE, true );
		if ( $last_sent === $today ) {
			return;
		}

		$expiring_points = $this->calculateExpiringSoonPointsForUser( $user_id, $now, $warning_days );
		if ( $expiring_points <= 0 ) {
			return;
		}

		// Respect email toggle under Emails tab via Emails model.
		$emails_model = Emails::boot();
		if ( ! $emails_model->isExpiringEmailEnabled() ) {
			return;
		}

		$user = get_userdata( $user_id );
		if ( ! $user || empty( $user->user_email ) ) {
			return;
		}

		$subject = $emails_model->getExpiringSubject();
		$heading = $emails_model->getExpiringHeading();

		$inner_body  = '<h2>' . esc_html( $heading ) . '</h2>';
		$inner_body .= '<p>' . esc_html( sprintf( 
			/* translators: %1%d: points value, %2%d: warning days */
			__( 'You have %1$d points that may expire within the next %2$d days.', 'reward-points-and-loyalty-program' ), (int) $expiring_points, (int) $warning_days 
			) ) . '</p>';

		$full_body = $emails_model->renderTemplate( $subject, $inner_body );
		$headers   = $emails_model->getHeaders();

		// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.wp_mail_wp_mail
		wp_mail( $user->user_email, $subject, $full_body, $headers );
		update_user_meta( $user_id, self::META_WARNING_SENT_DATE, $today );
	}

	/**
	 * Compute points expiring within next N days (FIFO ledger).
	 *
	 * @param int               $user_id
	 * @param \DateTimeImmutable $now
	 * @param int               $warning_days
	 * @return int
	 */
	private function calculateExpiringSoonPointsForUser( $user_id, \DateTimeImmutable $now, $warning_days ) {
		$history = $this->expirationModel->getUserHistoryAsc( $user_id );
		if ( empty( $history ) ) {
			return 0;
		}

		$cutoff = $now->add( new \DateInterval( 'P' . (int) $warning_days . 'D' ) );

		$buckets = array();
		foreach ( $history as $row ) {
			$delta = (int) ( $row['points'] ?? 0 );
			if ( 0 === $delta ) {
				continue;
			}

			if ( $delta > 0 ) {
				$earned_at = (string) ( $row['created_at'] ?? '' );
				$expiry_at = $this->expirationModel->calculateExpiryAt( $earned_at );
				$buckets[] = array(
					'remaining' => $delta,
					'expiry_at' => $expiry_at,
				);
				continue;
			}

			$to_consume = abs( $delta );
			for ( $i = 0; $i < count( $buckets ) && $to_consume > 0; $i++ ) {
				if ( $buckets[ $i ]['remaining'] <= 0 ) {
					continue;
				}
				$take = min( $buckets[ $i ]['remaining'], $to_consume );
				$buckets[ $i ]['remaining'] -= $take;
				$to_consume -= $take;
			}
		}

		$total = 0;
		foreach ( $buckets as $b ) {
			if ( (int) $b['remaining'] <= 0 ) {
				continue;
			}
			if ( ! ( $b['expiry_at'] instanceof \DateTimeImmutable ) ) {
				continue;
			}
			if ( $b['expiry_at'] > $now && $b['expiry_at'] <= $cutoff ) {
				$total += (int) $b['remaining'];
			}
		}

		return max( 0, (int) $total );
	}
}
