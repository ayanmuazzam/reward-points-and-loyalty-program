<?php
/**
 * Earning Actions Model
 *
 * Encapsulates settings and business rules for "Earning Actions" tab.
 *
 * @package FME_PAR
 * @subpackage Models
 * @since 1.0.0
 */
namespace FME_PAR\Models;

use FME_PAR\Core\Woo\WooSettings;
use FME_PAR\Services\PointsService;
use FME_PAR\Models\UserPoints;

use function FME_PAR\isTruthy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EarningActions {
	const META_REGISTRATION_AWARDED = '_fme_par_registration_bonus_awarded';
	const META_DAILY_LOGIN_LAST_AWARDED = '_fme_par_daily_login_last_awarded';
	const COMMENT_META_REVIEW_AWARDED = '_fme_par_review_bonus_awarded';

	/**
	 * Singleton instance.
	 *
	 * @var EarningActions|null
	 */
	private static $instance = null;

	/**
	 * Private constructor for singleton.
	 */
	private function __construct() {}

	/**
	 * Get the singleton instance.
	 *
	 * @return EarningActions
	 */
	public static function boot() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Get earning_actions section settings.
	 *
	 * @return array
	 */
	public function getSettings() {
		$all = WooSettings::getSettings();
		return isset( $all['earning_actions'] ) && is_array( $all['earning_actions'] ) ? $all['earning_actions'] : array();
	}

	/**
	 * Get a setting value from earning_actions section.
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
	 * Check role restriction for earning actions.
	 *
	 * @param int $user_id
	 * @return bool
	 */
	public function isUserEligible( $user_id ) {
		$user_id = (int) $user_id;
		if ( $user_id <= 0 ) {
			return false;
		}

		$restrict = isTruthy( $this->get( 'restrict_by_role_enable', false ) );
		if ( ! $restrict ) {
			return true;
		}

		$allowed = $this->get( 'allowed_roles', array() );
		if ( ! is_array( $allowed ) ) {
			$allowed = array();
		}

		// If restriction is enabled but no roles selected, treat as "allow all" to avoid locking everyone out.
		if ( empty( $allowed ) ) {
			return true;
		}

		$user = get_userdata( $user_id );
		if ( ! $user || ! is_array( $user->roles ) ) {
			return false;
		}

		return count( array_intersect( $user->roles, $allowed ) ) > 0;
	}

	/**
	 * Whether to exclude sale items from order earning calculations.
	 *
	 * @return bool
	 */
	public function shouldExcludeSaleItems() {
		return isTruthy( $this->get( 'exclude_sale_items', false ) );
	}

	/**
	 * Calculate eligible order amount for earning points, respecting "exclude_sale_items".
	 *
	 * @param \WC_Order $order
	 * @return float
	 */
	public function getEligibleOrderAmountForPoints( $order ) {
		if ( ! $order ) {
			return 0.0;
		}

		$points_service = PointsService::boot();
		$calculate_on   = (string) $points_service->getGeneralSetting( 'calculate_points_on', 'subtotal' );

		if ( ! $this->shouldExcludeSaleItems() ) {
			return (float) $points_service->getOrderAmountForPoints( $order );
		}

		$eligible_subtotal = 0.0;
		$eligible_tax      = 0.0;
		foreach ( $order->get_items( 'line_item' ) as $item ) {
			if ( ! $item || ! method_exists( $item, 'get_product' ) ) {
				continue;
			}
			$product = $item->get_product();
			if ( $product && $product->is_on_sale() ) {
				continue;
			}
			$eligible_subtotal += (float) $item->get_subtotal();
			$eligible_tax      += (float) $item->get_subtotal_tax();
		}

		switch ( $calculate_on ) {
			case 'subtotal_plus_tax':
				return $eligible_subtotal + $eligible_tax;
			case 'total':
				// Preserve non-line-item components (shipping/fees/etc.) as-is.
				$other = (float) $order->get_total() - (float) $order->get_subtotal() - (float) $order->get_total_tax();
				return $eligible_subtotal + $eligible_tax + max( 0.0, $other );
			case 'subtotal':
			default:
				return $eligible_subtotal;
		}
	}

	public function awardRegistrationBonus( $user_id ) {
		$user_id = (int) $user_id;
		if ( $user_id <= 0 || ! $this->isUserEligible( $user_id ) ) {
			return;
		}
		if ( ! isTruthy( $this->get( 'registration_bonus_enable', false ) ) ) {
			return;
		}
		$points = (int) $this->get( 'registration_bonus_points', 0 );
		if ( $points <= 0 ) {
			return;
		}
		if ( get_user_meta( $user_id, self::META_REGISTRATION_AWARDED, true ) ) {
			return;
		}

		UserPoints::boot()->addPoints(
			$user_id,
			$points,
			'registration',
			'user',
			$user_id,
			__( 'Registration bonus points', 'reward-points-and-loyalty-program' )
		);
		update_user_meta( $user_id, self::META_REGISTRATION_AWARDED, 1 );
	}

	public function awardDailyLoginBonus( $user_id ) {
		$user_id = (int) $user_id;
		if ( $user_id <= 0 || ! $this->isUserEligible( $user_id ) ) {
			return;
		}
		if ( ! isTruthy( $this->get( 'daily_login_enable', false ) ) ) {
			return;
		}
		$points = (int) $this->get( 'daily_login_points', 0 );
		if ( $points <= 0 ) {
			return;
		}

		$today = (string) wp_date( 'Y-m-d' );
		$last  = (string) get_user_meta( $user_id, self::META_DAILY_LOGIN_LAST_AWARDED, true );
		if ( $last === $today ) {
			return;
		}

		UserPoints::boot()->addPoints(
			$user_id,
			$points,
			'daily_login',
			'user',
			$user_id,
			__( 'Daily login bonus points', 'reward-points-and-loyalty-program' )
		);
		update_user_meta( $user_id, self::META_DAILY_LOGIN_LAST_AWARDED, $today );
	}

	public function awardReviewBonusIfEligible( $comment ) {
		if ( ! $comment instanceof \WP_Comment ) {
			return;
		}

		$user_id = (int) $comment->user_id;
		if ( $user_id <= 0 || ! $this->isUserEligible( $user_id ) ) {
			return;
		}
		
		if ( ! isTruthy( $this->get( 'review_bonus_enable', false ) ) ) {
			return;
		}
		$points = (int) $this->get( 'review_bonus_points', 0 );
		if ( $points <= 0 ) {
			return;
		}

		$post_id = (int) $comment->comment_post_ID;
		if ( $post_id <= 0 || 'product' !== get_post_type( $post_id ) ) {
			return;
		}
		
		$already = get_comment_meta( $comment->comment_ID, self::COMMENT_META_REVIEW_AWARDED, true );
		if ( $already ) {
			return;
		}

		$max = (int) $this->get( 'review_bonus_max_per_product', 1 );
		$max = max( 0, $max );
		if ( 0 === $max ) {
			return;
		}
		
		$awarded_count = get_comments( array(
			'post_id'   => $post_id,
			'user_id'   => $user_id,
			'status'    => 'approve',
			'count'     => true,
			'meta_key'  => self::COMMENT_META_REVIEW_AWARDED, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'=> 1, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		) );
		$awarded_count = (int) $awarded_count;
		if ( $awarded_count >= $max ) {
			return;
		}

		UserPoints::boot()->addPoints(
			$user_id,
			$points,
			'review',
			'comment',
			(int) $comment->comment_ID,
			__( 'Product review bonus points', 'reward-points-and-loyalty-program' )
		);
		update_comment_meta( $comment->comment_ID, self::COMMENT_META_REVIEW_AWARDED, 1 );
	}
}
