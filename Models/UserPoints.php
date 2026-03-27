<?php
/**
 * User Points Model
 *
 * Handles user points balance stored in user meta and delegates
 * history logging to the core PointsAndRewards model.
 *
 * @package FME_PAR
 * @subpackage Models
 */

namespace FME_PAR\Models;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class UserPoints {

	const USER_META_BALANCE = 'fme_par_points_balance';

	/**
	 * Singleton instance.
	 *
	 * @var UserPoints|null
	 */
	private static $instance = null;

	/**
	 * Private constructor for singleton.
	 */
	private function __construct() {}

	/**
	 * Get the singleton instance.
	 *
	 * @return UserPoints
	 */
	public static function boot() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Get user points balance.
	 *
	 * @param int $user_id User ID (0 for current user).
	 * @return int
	 */
	public function getPointsBalance( $user_id = 0 ) {
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}
		if ( ! $user_id ) {
			return 0;
		}
		$balance = get_user_meta( $user_id, self::USER_META_BALANCE, true );
		return max( 0, (int) $balance );
	}

	/**
	 * Add points to user balance and log to history.
	 *
	 * @param int    $user_id      User ID.
	 * @param int    $points       Points to add.
	 * @param string $type         Transaction type.
	 * @param string $reference    Reference (e.g. 'order').
	 * @param int    $reference_id Reference ID (e.g. order ID).
	 * @param string $note         Optional note.
	 * @return int New balance.
	 */
	public function addPoints( $user_id, $points, $type = 'manual', $reference = '', $reference_id = 0, $note = '' ) {
		$user_id = (int) $user_id;
		$points  = (int) $points;

		if ( $user_id <= 0 || $points <= 0 ) {
			return 0;
		}

		$current     = $this->getPointsBalance( $user_id );
		$new_balance = $current + $points;

		update_user_meta( $user_id, self::USER_META_BALANCE, $new_balance );

		PointsAndRewards::boot()->logPointsHistory( $user_id, $points, $new_balance, $type, $reference, $reference_id, $note );

		/**
		 * Fires after points have been added to a user.
		 *
		 * @param int    $user_id      User ID.
		 * @param int    $points       Points added (positive).
		 * @param int    $new_balance  Balance after transaction.
		 * @param string $type         Transaction type.
		 * @param string $reference    Reference.
		 * @param int    $reference_id Reference ID.
		 * @param string $note         Optional note.
		 * @since 1.0.0
		 */
		do_action( 'fme_par_points_added', $user_id, $points, $new_balance, $type, $reference, $reference_id, $note );
		
		return $new_balance;
	}

	/**
	 * Subtract points from user balance and log to history.
	 *
	 * @param int    $user_id      User ID.
	 * @param int    $points       Points to subtract.
	 * @param string $type         Transaction type.
	 * @param string $reference    Reference.
	 * @param int    $reference_id Reference ID.
	 * @param string $note         Optional note.
	 * @return int New balance or -1 on insufficient balance.
	 */
	public function subtractPoints( $user_id, $points, $type = 'manual', $reference = '', $reference_id = 0, $note = '' ) {
		$user_id = (int) $user_id;
		$points  = (int) $points;

		if ( $user_id <= 0 || $points <= 0 ) {
			return -1;
		}

		$current = $this->getPointsBalance( $user_id );
		if ( $current < $points ) {
			return -1;
		}

		$new_balance = $current - $points;

		update_user_meta( $user_id, self::USER_META_BALANCE, $new_balance );

		PointsAndRewards::boot()->logPointsHistory( $user_id, - $points, $new_balance, $type, $reference, $reference_id, $note );

		/**
		 * Fires after points have been subtracted from a user.
		 *
		 * @param int    $user_id      User ID.
		 * @param int    $points       Points subtracted (positive).
		 * @param int    $new_balance  Balance after transaction.
		 * @param string $type         Transaction type.
		 * @param string $reference    Reference.
		 * @param int    $reference_id Reference ID.
		 * @param string $note         Optional note.
		 * @since 1.0.0
		*/
		do_action( 'fme_par_points_subtracted', $user_id, $points, $new_balance, $type, $reference, $reference_id, $note );

		return $new_balance;
	}
}
