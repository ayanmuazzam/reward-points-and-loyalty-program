<?php
/**
 * Expiration Model
 *
 * Encapsulates settings + core calculations for points expiration.
 *
 * @package FME_PAR
 * @subpackage Models
 * @since 1.0.0
 */
namespace FME_PAR\Models;

use FME_PAR\Core\Woo\WooSettings;
use FME_PAR\Models\PointsAndRewards;

use function FME_PAR\isTruthy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Expiration {
	/**
	 * Singleton instance.
	 *
	 * @var Expiration|null
	 */
	private static $instance = null;

	/**
	 * Private constructor for singleton.
	 */
	private function __construct() {}

	/**
	 * Get the singleton instance.
	 *
	 * @return Expiration
	 */
	public static function boot() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Get expiration section settings.
	 *
	 * @return array
	 */
	public function getSettings() {
		$all = WooSettings::getSettings();
		return isset( $all['expiration'] ) && is_array( $all['expiration'] ) ? $all['expiration'] : array();
	}

	/**
	 * Get a setting value from expiration section.
	 *
	 * @param string $key
	 * @param mixed  $default
	 * @return mixed
	 */
	public function get( $key, $default = null ) {
		$s = $this->getSettings();
		if ( isset( $s[ $key ]['value'] ) ) {
			return $s[ $key ]['value'];
		}
		return $default;
	}

	public function isExpirationEnabled() {
		return isTruthy( $this->get( 'enable_expiration', false ) );
	}

	public function getExpirationValue() {
		return max( 0, (int) $this->get( 'expiration_period_value', 12 ) );
	}

	public function getExpirationUnit() {
		$unit = (string) $this->get( 'expiration_period_unit', 'months' );
		return in_array( $unit, array( 'days', 'months', 'years' ), true ) ? $unit : 'months';
	}

	/**
	 * Calculate expiry datetime for a points-earning timestamp.
	 *
	 * @param string|\DateTimeInterface $earned_at Datetime string (Y-m-d H:i:s) or object.
	 * @return \DateTimeImmutable|null
	 */
	public function calculateExpiryAt( $earned_at ) {
		if ( ! $this->isExpirationEnabled() ) {
			return null;
		}

		$value = $this->getExpirationValue();
		if ( $value <= 0 ) {
			return null;
		}

		$dt = null;
		if ( $earned_at instanceof \DateTimeInterface ) {
			$dt = \DateTimeImmutable::createFromInterface( $earned_at );
		} else {
			$dt = new \DateTimeImmutable( (string) $earned_at, wp_timezone() );
		}

		$unit = $this->getExpirationUnit();
		try {
			switch ( $unit ) {
				case 'days':
					return $dt->add( new \DateInterval( 'P' . $value . 'D' ) );
				case 'years':
					return $dt->add( new \DateInterval( 'P' . $value . 'Y' ) );
				case 'months':
				default:
					return $dt->add( new \DateInterval( 'P' . $value . 'M' ) );
			}
		} catch ( \Exception $e ) {
			return null;
		}
	}

	public function isWarningEnabled() {
		return isTruthy( $this->get( 'expiry_warning_enable', false ) ); 
	}

	public function getWarningDays() {
		return max( 0, (int) $this->get( 'expiry_warning_days', 7 ) );
	}

	public function shouldDeductOnRefund() {
		return isTruthy( $this->get( 'deduct_on_refund', true ) );
	}

	public function shouldDeductOnCancellation() {
		return isTruthy( $this->get( 'deduct_on_cancellation', true ) );
	}

	public function shouldRestoreRedeemedOnRefund() {
		return isTruthy( $this->get( 'restore_redeemed_on_refund', true ) );
	}

	/**
	 * Get all user IDs that have points history (earned or spent), for cron processing.
	 *
	 * @return int[]
	 */
	public function getUsersWithHistory() {
		return PointsAndRewards::boot()->getUsersWithHistory();
	}

	/**
	 * Get full points history for user, ascending by time.
	 *
	 * @param int $user_id
	 * @return array<int, array<string, mixed>>
	 */
	public function getUserHistoryAsc( $user_id ) {
		return PointsAndRewards::boot()->getUserHistoryAsc( (int) $user_id );
	}
}
