<?php
/**
 * Earning Actions Controller
 *
 * Hooks WordPress/WooCommerce events to award bonus points configured under
 * the "Earning Actions" tab.
 *
 * @package FME_PAR
 * @subpackage Controllers
 * @since 1.0.0
 */
namespace FME_PAR\Controllers;

use FME_PAR\Models\EarningActions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EarningActionsController {
	/**
	 * Singleton instance
	 *
	 * @var EarningActionsController|null
	 */
	private static $instance = null;

	/**
	 * EarningActions model instance for accessing earning actions logic.
	 * 
	 * @var EarningActions
	 */
	private $earningActionsModel;

	/**
	 * Private constructor to enforce singleton pattern.
	 */
	private function __construct() {
		$this->earningActionsModel = EarningActions::boot();
		$this->registerHooks();
	}

	/**
	 * Initialise singleton instance.
	 *
	 * @return EarningActionsController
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
		// Registration bonus (one-time).
		add_action( 'user_register', array( $this, 'onUserRegister' ), 20, 1 );

		// Login-based bonuses.
		add_action( 'wp_login', array( $this, 'onUserLogin' ), 20, 2 );

		// Review bonus when a comment transitions to approved.
		add_action( 'transition_comment_status', array( $this, 'onTransitionCommentStatus' ), 20, 3 );

		// Review bonus for comments that are auto‑approved on submission (no status transition).
		add_action( 'comment_post', array( $this, 'onCommentPost' ), 20, 2 );
	}

	/**
	 * Handle user registration event to award registration bonus points.
	 *
	 * @param int $user_id The ID of the newly registered user.
	 * @return void
	 */
	public function onUserRegister( $user_id ) {
		$this->earningActionsModel->awardRegistrationBonus( (int) $user_id );
	}

	/**
	 * Handle user login event to award daily login bonus points.
	 *
	 * @param string   $user_login The username used for logging in.
	 * @param WP_User  $user       The WP_User object of the logged-in user.
	 * @return void
	 */
	public function onUserLogin( $user_login, $user ) {
		if ( ! $user instanceof \WP_User ) {
			return;
		}
		$user_id = (int) $user->ID;
		$this->earningActionsModel->awardDailyLoginBonus( $user_id );
	}

	/**
	 * Handle new comment insertion to award review bonus when the comment is auto‑approved.
	 *
	 * This covers the case where a user's comments are auto‑approved (no manual
	 * moderation step), so the status may not "transition" from a non‑approved
	 * state and the transition_comment_status hook alone would not fire.
	 *
	 * @param int         $comment_ID       The comment ID.
	 * @param int|string  $comment_approved 1 if approved, 0|spam|trash|hold otherwise.
	 * @return void
	 */
	public function onCommentPost( $comment_ID, $comment_approved ) {
		// Only proceed for comments that are immediately approved.
		if ( 1 !== (int) $comment_approved && 'approve' !== $comment_approved && 'approved' !== $comment_approved ) {
			return;
		}

		$comment = get_comment( $comment_ID );
		if ( ! $comment instanceof \WP_Comment ) {
			return;
		}

		$this->earningActionsModel->awardReviewBonusIfEligible( $comment );
	}

	/**
	 * Handle comment status transition to award review bonus points when a comment is approved.
	 *
	 * @param string          $new_status The new status of the comment.
	 * @param string          $old_status The old status of the comment.
	 * @param int|WP_Comment $comment     The comment ID or WP_Comment object.
	 * @return void
	 */
	public function onTransitionCommentStatus( $new_status, $old_status, $comment ) {
		if ( 'approved' !== $new_status || 'approved' === $old_status ) {
			return;
		}
		if ( ! $comment instanceof \WP_Comment ) {
			$comment = get_comment( $comment );
		}
		if ( ! $comment instanceof \WP_Comment ) {
			return;
		}
		$this->earningActionsModel->awardReviewBonusIfEligible( $comment );
	}
}
