<?php
/**
 * Loyalty Tiers Model
 *
 * Encapsulates settings and calculations for the "Loyalty Tiers" tab.
 *
 * Responsible for:
 * - Reading tier configuration from WooCommerce settings.
 * - Determining the metric to use for tier placement (lifetime earned, balance, or total spent).
 * - Resolving the current tier for a user.
 * - Providing the earning multiplier for a user based on their tier.
 *
 * @package FME_PAR
 * @subpackage Models
 * @since 1.0.0
 */

namespace FME_PAR\Models;

use FME_PAR\Core\Woo\WooSettings;
use FME_PAR\Models\UserPoints;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LoyaltyTiers {

	const USER_META_TOTAL_SPENT = 'fme_par_loyalty_total_spent';

	/**
	 * Singleton instance.
	 *
	 * @var LoyaltyTiers|null
	 */
	private static $instance = null;

	/**
	 * Private constructor for singleton.
	 */
	private function __construct() {}

	/**
	 * Get the singleton instance.
	 *
	 * @return LoyaltyTiers
	 */
	public static function boot() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Get loyalty_tiers section settings.
	 *
	 * @return array
	 */
	public function getSettings() {
		$all = WooSettings::getSettings();
		return isset( $all['loyalty_tiers'] ) && is_array( $all['loyalty_tiers'] ) ? $all['loyalty_tiers'] : array();
	}

	/**
	 * Get a setting value from loyalty_tiers section.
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

	/**
	 * Whether loyalty tiers feature is enabled.
	 *
	 * @return bool
	 */
	public function isEnabled() {
		return \FME_PAR\isTruthy( $this->get( 'enable_tiers', false ) );
	}

	/**
	 * Get basis used for tier placement.
	 *
	 * @return string One of lifetime_earned, balance, spent
	 */
	public function getTierBasis() {
		$basis = (string) $this->get( 'tier_basis', 'lifetime_earned' );
		if ( in_array( $basis, array( 'lifetime_earned', 'balance', 'spent' ), true ) ) {
			return $basis;
		}
		return 'lifetime_earned';
	}

	/**
	 * Get configured tiers, normalised and sorted by min_points ascending.
	 *
	 * Each tier has: name, min_points, multiplier, color.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function getTiers() {
		$raw = $this->get( 'tier_config', array() );
		if ( ! is_array( $raw ) ) {
			$raw = array();
		}

		$tiers = array();
		foreach ( $raw as $row ) {
			$name       = isset( $row['name'] ) ? (string) $row['name'] : '';
			$min_points = isset( $row['min_points'] ) ? (int) $row['min_points'] : 0;
			$multiplier = isset( $row['multiplier'] ) ? (float) $row['multiplier'] : 1.0;
			$color      = isset( $row['color'] ) ? (string) $row['color'] : '';

			if ( '' === trim( $name ) ) {
				continue;
			}
			if ( $multiplier <= 0 ) {
				$multiplier = 1.0;
			}

			$tiers[] = array(
				'name'       => $name,
				'min_points' => max( 0, $min_points ),
				'multiplier' => $multiplier,
				'color'      => $color,
			);
		}

		if ( empty( $tiers ) ) {
			return array();
		}

		usort(
			$tiers,
			function ( $a, $b ) {
				$ap = isset( $a['min_points'] ) ? (int) $a['min_points'] : 0;
				$bp = isset( $b['min_points'] ) ? (int) $b['min_points'] : 0;
				if ( $ap === $bp ) {
					return 0;
				}
				return ( $ap < $bp ) ? -1 : 1;
			}
		);

		return $tiers;
	}

	/**
	 * Get the metric value for a user, depending on tier_basis.
	 *
	 * @param int $user_id
	 * @return float
	 */
	public function getUserMetric( $user_id ) {
		$user_id = (int) $user_id;
		if ( $user_id <= 0 ) {
			return 0.0;
		}

		switch ( $this->getTierBasis() ) {
			case 'balance':
				return (float) UserPoints::boot()->getPointsBalance( $user_id );
			case 'spent':
				return (float) $this->getTotalSpent( $user_id );
			case 'lifetime_earned':
			default:
				return (float) $this->getLifetimeEarnedPoints( $user_id );
		}
	}

	/**
	 * Get the current tier for a user.
	 *
	 * @param int $user_id
	 * @return array<string,mixed>|null
	 */
	public function getUserTier( $user_id ) {
		if ( ! $this->isEnabled() ) {
			return null;
		}

		$user_id = (int) $user_id;
		if ( $user_id <= 0 ) {
			return null;
		}

		$tiers = $this->getTiers();
		if ( empty( $tiers ) ) {
			return null;
		}

		$metric = $this->getUserMetric( $user_id );

		$current = null;
		foreach ( $tiers as $tier ) {
			$threshold = isset( $tier['min_points'] ) ? (float) $tier['min_points'] : 0.0;
			if ( $metric >= $threshold ) {
				$current = $tier;
			}
		}

		return $current;
	}

	/**
	 * Get the current tier for the logged-in user.
	 *
	 * @return array<string,mixed>|null
	 */
	public function getCurrentUserTier() {
		$user_id = get_current_user_id();
		return $this->getUserTier( $user_id );
	}

	/**
	 * Get earning multiplier for a user based on their tier.
	 *
	 * Returns 1.0 when tiers are disabled or no tier matched.
	 *
	 * @param int $user_id
	 * @return float
	 */
	public function getMultiplierForUser( $user_id ) {
		if ( ! $this->isEnabled() ) {
			return 1.0;
		}

		$tier = $this->getUserTier( $user_id );
		if ( ! is_array( $tier ) ) {
			return 1.0;
		}

		$multiplier = isset( $tier['multiplier'] ) ? (float) $tier['multiplier'] : 1.0;
		if ( $multiplier <= 0 ) {
			return 1.0;
		}
		return $multiplier;
	}

	/**
	 * Get total spent metric for a user (stored in user meta).
	 *
	 * @param int $user_id
	 * @return float
	 */
	public function getTotalSpent( $user_id ) {
		$user_id = (int) $user_id;
		if ( $user_id <= 0 ) {
			return 0.0;
		}
		$raw = get_user_meta( $user_id, self::USER_META_TOTAL_SPENT, true );
		return max( 0.0, (float) $raw );
	}

	/**
	 * Increment total spent metric for a user.
	 *
	 * @param int   $user_id
	 * @param float $amount
	 * @return void
	 */
	public function addToTotalSpent( $user_id, $amount ) {
		$user_id = (int) $user_id;
		if ( $user_id <= 0 ) {
			return;
		}
		$amount   = max( 0.0, (float) $amount );
		if ( $amount <= 0 ) {
		 return;
		}
		$current  = $this->getTotalSpent( $user_id );
		$new      = $current + $amount;
		update_user_meta( $user_id, self::USER_META_TOTAL_SPENT, $new );
	}

	/**
	 * Get lifetime earned points for a user by summing positive history rows.
	 *
	 * @param int $user_id
	 * @return int
	 */
	public function getLifetimeEarnedPoints( $user_id ) {
		$user_id = (int) $user_id;
		if ( $user_id <= 0 ) {
			return 0;
		}

		// Delegate to centralised history query on the PointsAndRewards model.
		return (int) PointsAndRewards::boot()->getLifetimeEarnedPoints( $user_id );
	}
}
