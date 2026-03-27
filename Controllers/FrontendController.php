<?php
/**
 * Frontend Controller
 *
 * Implements general settings on the frontend: product page messages,
 * cart/checkout redemption, My Account points display.
 *
 * @package FME_PAR
 * @subpackage Controllers
 */

namespace FME_PAR\Controllers;

use FME_PAR\Core\Woo\WooSettings;
use FME_PAR\Core\View;
use FME_PAR\Models\PointsAndRewards;
use FME_PAR\Models\UserPoints;
use FME_PAR\Models\CartRedemption;
use FME_PAR\Models\EarningActions;
use FME_PAR\Models\LoyaltyTiers;
use FME_PAR\Services\PointsService;
use FME_PAR\Utils\SettingsHelper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class FrontendController
 */
class FrontendController {

	private static $instance = null;

	/**
	 * WooCommerce Blocks where we want to inject the points UI.
	 *
	 * @var array
	 */
	private $block_hooks = array(
		'woocommerce/cart',
		'woocommerce/filled-cart-block',
		'woocommerce/cart-order-summary-block',
		'woocommerce/checkout',
		'woocommerce/checkout-order-summary-block',
	);

	public static function init() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->registerHooks();
	}

	/**
	 * Register all frontend hooks
	 */
	private function registerHooks() {
		// Product page - points earning message
		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'maybeRenderProductEarningMessage' ), 5 );
		add_action( 'woocommerce_after_add_to_cart_button', array( $this, 'maybeRenderProductEarningMessage' ), 5 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'maybeRenderProductEarningMessageAfterExcerpt' ), 25 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'maybeRenderProductEarningMessageAfterMeta' ), 45 );

		// Cart page
		add_action( 'woocommerce_before_cart', array( $this, 'renderCartPointsBlock' ), 15 );

		// Checkout page
		add_action( 'woocommerce_before_checkout_form', array( $this, 'renderCheckoutPointsBlock' ), 15 );

		// WooCommerce Cart & Checkout Blocks – inject points blocks.
		foreach ( $this->block_hooks as $block_name ) {
			add_filter( "render_block_{$block_name}", array( $this, 'renderPointsBlockForBlocks' ), 10, 2 );
		}

		// Apply points as cart fee (discount)
		add_action( 'woocommerce_cart_calculate_fees', array( $this, 'applyPointsDiscount' ) );
		// My Account
		add_action( 'woocommerce_account_dashboard', array( $this, 'renderMyAccountPointsBalance' ), 5 );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'addPointsHistoryMenuItem' ), 20 );
		add_action( 'init', array( $this, 'addPointsHistoryEndpoint' ) );
		add_action( 'woocommerce_account_points-history_endpoint', array( $this, 'renderPointsHistoryContent' ) );

		// Order creation - save points redeemed and clear session
		add_action( 'woocommerce_checkout_create_order', array( $this, 'savePointsRedeemedToOrder' ), 10, 2 );

		// Order completion - award points
		add_action( 'woocommerce_order_status_completed', array( $this, 'awardPointsOnOrderComplete' ), 10, 2 );
		add_action( 'woocommerce_order_status_processing', array( $this, 'awardPointsOnOrderComplete' ), 10, 2 );
	}

	/**
	 * Save points redeemed to order, deduct from user immediately, and clear session.
	 *
	 * @param \WC_Order $order
	 * @param array     $data
	 */
	public function savePointsRedeemedToOrder( $order, $data ) {
		$cart_model  = CartRedemption::boot();
		$points_used = $cart_model->getPointsToRedeem();

		if ( $points_used > 0 ) {
			// Store on the order for later reference (refunds, admin view, etc.).
			$order->update_meta_data( '_fme_par_points_redeemed', $points_used );

			// Immediately deduct redeemed points from the user's balance when the order is placed,
			// regardless of the initial status (pending / on-hold / processing / completed).
			$user_id = (int) $order->get_user_id();
			if ( $user_id > 0 ) {
				$points_model     = UserPoints::boot();
				$already_deducted = (int) $order->get_meta( '_fme_par_points_redeemed_deducted', true );
				if ( ! $already_deducted ) {
					$order_id = (int) $order->get_id();
					$note     = $order_id > 0
						? sprintf(
							/* translators: %d: order ID */
							__( 'Points redeemed for order #%d', 'reward-points-and-loyalty-program' ),
							$order_id
						)
						: __( 'Points redeemed at checkout', 'reward-points-and-loyalty-program' );
					$points_model->subtractPoints(
						$user_id,
						$points_used,
						'redeemed',
						'order',
						$order_id,
						$note
					);
					$order->update_meta_data( '_fme_par_points_redeemed_deducted', 1 );
				}
			}
		}

		// Clear session so points are not re-applied to a new cart.
		$cart_model->clearPointsRedemption();
	}

	/**
	 * Get product points for display (simple product)
	 *
	 * @param \WC_Product $product
	 * @return int
	 */
	private function getProductPoints( $product ) {
		if ( ! $product ) {
			return 0;
		}
		// Respect "exclude_sale_items" setting for single products.
		$earning_actions = EarningActions::boot();
		if ( $earning_actions->shouldExcludeSaleItems() && $product->is_on_sale() ) {
			return 0;
		}
		$price = (float) $product->get_price();
		return PointsService::boot()->calculatePointsEarned( $price );
	}

	/**
	 * Get max points for variable product
	 *
	 * @param \WC_Product_Variable $product
	 * @return int
	 */
	private function getVariableProductMaxPoints( $product ) {
		$max             = 0;
		$earning_actions = EarningActions::boot();
		$exclude_sale    = $earning_actions->shouldExcludeSaleItems();
		foreach ( $product->get_children() as $variation_id ) {
			$variation = wc_get_product( $variation_id );
			if ( ! $variation ) {
				continue;
			}
			// Skip sale variations entirely when exclusion is enabled.
			if ( $exclude_sale && $variation->is_on_sale() ) {
				continue;
			}
			$pts = $this->getProductPoints( $variation );
			$max = max( $max, $pts );
		}
		return $max;
	}

	/**
	 * Render product earning message at before_add_to_cart
	 */
	public function maybeRenderProductEarningMessage() {
		$position = SettingsHelper::getMessage( 'message_position', 'before_add_to_cart' );
		$current = current_action();
		$map = array(
			'woocommerce_before_add_to_cart_button' => 'before_add_to_cart',
			'woocommerce_after_add_to_cart_button'   => 'after_add_to_cart',
		);
		if ( ! isset( $map[ $current ] ) || $map[ $current ] !== $position ) {
			return;
		}
		$this->renderProductEarningMessage();
	}

	/**
	 * Render product earning message after excerpt
	 */
	public function maybeRenderProductEarningMessageAfterExcerpt() {
		if ( SettingsHelper::getMessage( 'message_position', 'before_add_to_cart' ) !== 'after_excerpt' ) {
			return;
		}
		$this->renderProductEarningMessage();
	}

	/**
	 * Render product earning message after meta
	 */
	public function maybeRenderProductEarningMessageAfterMeta() {
		if ( SettingsHelper::getMessage( 'message_position', 'before_add_to_cart' ) !== 'after_meta' ) {
			return;
		}
		$this->renderProductEarningMessage();
	}

	/**
	 * Output product earning message
	 */
	private function renderProductEarningMessage() {
		global $product;
		if ( ! $product ) {
			return;
		}
		$points = 0;
		$template = '';
		if ( $product->is_type( 'variable' ) ) {
			$points = $this->getVariableProductMaxPoints( $product );
			$template = SettingsHelper::getMessage( 'variable_product_message', __( 'Earn up to {points} points!', 'reward-points-and-loyalty-program' ) );
		} else {
			$points = $this->getProductPoints( $product );
			$template = SettingsHelper::getMessage( 'single_product_message', __( 'Purchase this product and earn {points} points!', 'reward-points-and-loyalty-program' ) );
		}
		if ( $points <= 0 ) {
			return;
		}
		$message = str_replace( '{points}', number_format_i18n( $points ), $template );

		$bg_color     = SettingsHelper::getMessage( 'product_message_background_color', '#f0f9ff' );
		$text_color   = SettingsHelper::getMessage( 'product_message_text_color', '#0f172a' );
		$border_color = SettingsHelper::getMessage( 'product_message_border_color', '#0ea5e9' );

		$style = sprintf(
			'background:%1$s;color:%2$s;border-left:4px solid %3$s;',
			esc_attr( $bg_color ),
			esc_attr( $text_color ),
			esc_attr( $border_color )
		);

		echo '<p class="fme-par-product-points-message" style="' . esc_attr( $style ) . '">' . esc_html( $message ) . '</p>';
	}

	/**
	 * Render cart page points block (earning + redemption)
	 */
	public function renderCartPointsBlock() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}
		$points_service = PointsService::boot();
		$earning_actions = EarningActions::boot();
		$user_points    = UserPoints::boot();
		$points_model   = CartRedemption::boot();
		$cart_subtotal  = (float) WC()->cart->get_subtotal();

		// Determine cart amount eligible for earning points, respecting "exclude_sale_items" for preview.
		if ( $earning_actions->shouldExcludeSaleItems() ) {
			$eligible_subtotal = 0.0;
			foreach ( WC()->cart->get_cart() as $cart_item ) {
				if ( empty( $cart_item['data'] ) || ! $cart_item['data'] instanceof \WC_Product ) {
					continue;
				}
				$product = $cart_item['data'];
				if ( $product->is_on_sale() ) {
					continue;
				}
				$eligible_subtotal += (float) $cart_item['line_subtotal'];
			}
			$cart_amount_for_points = $eligible_subtotal;
		} else {
			$cart_amount_for_points = $cart_subtotal;
		}

		$points_earned  = $points_service->calculatePointsEarned( $cart_amount_for_points );
		// Apply loyalty tier multiplier for logged‑in users (preview).
		if ( is_user_logged_in() && $points_earned > 0 ) {
			$loyalty    = LoyaltyTiers::boot();
			$multiplier = $loyalty->getMultiplierForUser( get_current_user_id() );
			if ( $multiplier > 0 && 1.0 !== $multiplier ) {
				$points_earned = $points_service->roundPoints( $points_earned * $multiplier );
			}
		}
		$user_balance   = is_user_logged_in() ? $user_points->getPointsBalance() : 0;
		$points_value   = $points_service->pointsToDiscountValue( $user_balance );
		$can_redeem     = is_user_logged_in() && $user_balance > 0 && $points_service->cartMeetsMinForRedemption( $cart_subtotal );

		$cart_earning_msg    = SettingsHelper::getMessage( 'cart_earning_message', __( 'Complete your purchase to earn {points} points!', 'reward-points-and-loyalty-program' ) );
		$cart_redemption_msg = SettingsHelper::getMessage( 'cart_redemption_message', __( 'You have {points} points worth {value}. Redeem now?', 'reward-points-and-loyalty-program' ) );

		$cart_bg_color     = SettingsHelper::getMessage( 'cart_checkout_message_background_color', '#f8fafc' );
		$cart_text_color   = SettingsHelper::getMessage( 'cart_checkout_message_text_color', '#0f172a' );
		$cart_border_color = SettingsHelper::getMessage( 'cart_checkout_message_border_color', '#e2e8f0' );

		$cart_container_style = sprintf(
			'background:%1$s;color:%2$s;border:1px solid %3$s;border-radius:6px;',
			esc_attr( $cart_bg_color ),
			esc_attr( $cart_text_color ),
			esc_attr( $cart_border_color )
		);

		View::frontEcho( 'points-cart-block', array(
			'points_earned'       => $points_earned,
			'user_balance'        => $user_balance,
			'points_value'        => $points_value,
			'can_redeem'          => $can_redeem,
			'cart_earning_msg'    => str_replace( '{points}', number_format_i18n( $points_earned ), $cart_earning_msg ),
			'cart_redemption_msg' => str_replace(
				array( '{points}', '{value}' ),
				array( number_format_i18n( $user_balance ), wc_price( $points_value ) ),
				$cart_redemption_msg
			),
			'points_service'      => $points_service,
			'points_model'        => $points_model,
			'container_style'     => $cart_container_style,
		) );
	}

	/**
	 * Render checkout points block
	 */
	public function renderCheckoutPointsBlock() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart || ! is_user_logged_in() ) {
			return;
		}
		$points_service = PointsService::boot();
		$earning_actions = EarningActions::boot();
		$user_points    = UserPoints::boot();
		$points_model   = CartRedemption::boot();
		$cart_subtotal  = (float) WC()->cart->get_subtotal();

		// Determine cart amount eligible for earning points, respecting "exclude_sale_items" for preview.
		if ( $earning_actions->shouldExcludeSaleItems() ) {
			$eligible_subtotal = 0.0;
			foreach ( WC()->cart->get_cart() as $cart_item ) {
				if ( empty( $cart_item['data'] ) || ! $cart_item['data'] instanceof \WC_Product ) {
					continue;
				}
				$product = $cart_item['data'];
				if ( $product->is_on_sale() ) {
					continue;
				}
				$eligible_subtotal += (float) $cart_item['line_subtotal'];
			}
			$cart_amount_for_points = $eligible_subtotal;
		} else {
			$cart_amount_for_points = $cart_subtotal;
		}

		$points_earned  = $points_service->calculatePointsEarned( $cart_amount_for_points );
		// Apply loyalty tier multiplier for logged‑in users (preview).
		if ( $points_earned > 0 ) {
			$loyalty    = LoyaltyTiers::boot();
			$multiplier = $loyalty->getMultiplierForUser( get_current_user_id() );
			if ( $multiplier > 0 && 1.0 !== $multiplier ) {
				$points_earned = $points_service->roundPoints( $points_earned * $multiplier );
			}
		}
		$user_balance   = $user_points->getPointsBalance();
		$points_value   = $points_service->pointsToDiscountValue( $user_balance );
		$can_redeem     = $user_balance > 0 && $points_service->cartMeetsMinForRedemption( $cart_subtotal );

		$checkout_earning_msg = SettingsHelper::getMessage( 'checkout_earning_message', __( 'Complete your order to earn {points} points!', 'reward-points-and-loyalty-program' ) );
		$cart_redemption_msg  = SettingsHelper::getMessage( 'cart_redemption_message', __( 'You have {points} points worth {value}. Redeem now?', 'reward-points-and-loyalty-program' ) );

		$checkout_bg_color     = SettingsHelper::getMessage( 'cart_checkout_message_background_color', '#f8fafc' );
		$checkout_text_color   = SettingsHelper::getMessage( 'cart_checkout_message_text_color', '#0f172a' );
		$checkout_border_color = SettingsHelper::getMessage( 'cart_checkout_message_border_color', '#e2e8f0' );

		$checkout_container_style = sprintf(
			'background:%1$s;color:%2$s;border:1px solid %3$s;border-radius:6px;',
			esc_attr( $checkout_bg_color ),
			esc_attr( $checkout_text_color ),
			esc_attr( $checkout_border_color )
		);

		View::frontEcho( 'points-checkout-block', array(
			'points_earned'         => $points_earned,
			'user_balance'          => $user_balance,
			'points_value'          => $points_value,
			'can_redeem'            => $can_redeem,
			'checkout_earning_msg'  => str_replace( '{points}', number_format_i18n( $points_earned ), $checkout_earning_msg ),
			'cart_redemption_msg'   => str_replace(
				array( '{points}', '{value}' ),
				array( number_format_i18n( $user_balance ), wc_price( $points_value ) ),
				$cart_redemption_msg
			),
			'points_service'        => $points_service,
			'points_model'          => $points_model,
			'container_style'       => $checkout_container_style,
		) );
	}

	/**
	 * Inject cart / checkout points blocks into WooCommerce Cart & Checkout Blocks.
	 *
	 * @param string $block_content Rendered block HTML.
	 * @param array  $block         Block data.
	 *
	 * @return string
	 */
	public function renderPointsBlockForBlocks( $block_content, $block ) {
		if ( empty( $block['blockName'] ) ) {
			return $block_content;
		}

		$cart_target_blocks     = array(
			'woocommerce/cart-order-summary-block',
		);
		$checkout_target_blocks = array(
			'woocommerce/checkout-order-summary-block',
		);

		ob_start();

		if ( in_array( $block['blockName'], $cart_target_blocks, true ) ) {
			$this->renderCartPointsBlock();
			$context = 'cart';
		} elseif ( in_array( $block['blockName'], $checkout_target_blocks, true ) ) {
			$this->renderCheckoutPointsBlock();
			$context = 'checkout';
		} else {
			$context = '';
		}

		$points_html = ob_get_clean();

		if ( '' === $context || '' === trim( $points_html ) ) {
			return $block_content;
		}

		$wrapped_points = sprintf(
			'<div class="fme-par-block-wrapper" data-block-type="%s">%s</div>',
			esc_attr( $context ),
			$points_html
		);

		// Append our points UI after the block content.
		return $block_content . $wrapped_points;
	}

	/**
	 * Apply points discount as cart fee
	 *
	 * @param \WC_Cart $cart
	 */
	public function applyPointsDiscount( $cart ) {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}
		if ( ! is_user_logged_in() ) {
			return;
		}
		$cart_model     = CartRedemption::boot();
		$points_service = PointsService::boot();
		$points_to_use  = $cart_model->getPointsToRedeem();
		if ( $points_to_use <= 0 ) {
			return;
		}
		$cart_total = (float) $cart->get_subtotal();
		if ( ! $points_service->cartMeetsMinForRedemption( $cart_total ) ) {
			$cart_model->clearPointsRedemption();
			return;
		}
		$discount_value = $points_service->pointsToDiscountValue( $points_to_use );
		$max_discount   = $points_service->getMaxDiscountForCart( $cart_total );
		$discount_value = min( $discount_value, $max_discount );
		if ( $discount_value <= 0 ) {
			return;
		}
		$cart->add_fee( __( 'Points discount', 'reward-points-and-loyalty-program' ), -$discount_value );
	}

	/**
	 * Render My Account points balance
	 */
	public function renderMyAccountPointsBalance() {
		if ( ! is_user_logged_in() ) {
			return;
		}
		$points_model  = UserPoints::boot();
		$balance       = $points_model->getPointsBalance();
		$points_value  = PointsService::boot()->pointsToDiscountValue( $balance );
		$template      = SettingsHelper::getMessage( 'points_balance_message', __( 'You have {points} reward points.', 'reward-points-and-loyalty-program' ) );
		$message       = str_replace( '{points}', number_format_i18n( $balance ), $template );

		// Loyalty tier info for My Account display.
		$loyalty      = LoyaltyTiers::boot();
		$current_user = get_current_user_id();
		$current_tier = $current_user ? $loyalty->getUserTier( $current_user ) : null;
		$tier_basis   = $loyalty->getTierBasis();
		$tier_metric  = $current_user ? $loyalty->getUserMetric( $current_user ) : 0;

		View::frontEcho( 'my-account-points-balance', array(
			'balance'      => $balance,
			'points_value' => $points_value,
			'message'      => $message,
			'tier'         => $current_tier,
			'tier_basis'   => $tier_basis,
			'tier_metric'  => $tier_metric,
		) );
	}

	/**
	 * Add Points History to My Account menu
	 *
	 * @param array $items
	 * @return array
	 */
	public function addPointsHistoryMenuItem( $items ) {
		if ( ! \FME_PAR\isTruthy( SettingsHelper::getMessage( 'show_points_history', true ) ) ) {
			return $items;
		}
		$new_items = array();
		foreach ( $items as $key => $value ) {
			$new_items[ $key ] = $value;
			if ( 'dashboard' === $key ) {
				$new_items['points-history'] = __( 'Points History', 'reward-points-and-loyalty-program' );
			}
		}
		return $new_items;
	}

	/**
	 * Add points-history endpoint
	 */
	public function addPointsHistoryEndpoint() {
		add_rewrite_endpoint( 'points-history', EP_ROOT | EP_PAGES );
	}

	/**
	 * Render Points History content
	 */
	public function renderPointsHistoryContent() {
		$history = PointsAndRewards::boot()->getPointsHistory();
		$type_labels = array(
			'order_earned'   => __( 'Order Earned', 'reward-points-and-loyalty-program' ),
			'redeemed'       => __( 'Redeemed', 'reward-points-and-loyalty-program' ),
			'registration'   => __( 'Registration Bonus', 'reward-points-and-loyalty-program' ),
			'review'         => __( 'Product Review', 'reward-points-and-loyalty-program' ),
			'birthday'       => __( 'Birthday Bonus', 'reward-points-and-loyalty-program' ),
			'daily_login'    => __( 'Daily Login', 'reward-points-and-loyalty-program' ),
			'refund_deduct'   => __( 'Refund Deduction', 'reward-points-and-loyalty-program' ),
			'refund_restore'  => __( 'Refund Restore', 'reward-points-and-loyalty-program' ),
			'cancel_deduct'   => __( 'Cancellation Deduction', 'reward-points-and-loyalty-program' ),
			'expired'        => __( 'Expired', 'reward-points-and-loyalty-program' ),
			'manual'         => __( 'Manual', 'reward-points-and-loyalty-program' ),
		);
		foreach ( $history as &$row ) {
			$row['type_label'] = isset( $type_labels[ $row['type'] ] ) ? $type_labels[ $row['type'] ] : $row['type'];
		}
		View::frontEcho( 'points-history', array( 'history' => $history ) );
	}

	/**
	 * Award points when order is completed/processing
	 *
	 * @param int       $order_id
	 * @param \WC_Order $order
	 */
	public function awardPointsOnOrderComplete( $order_id, $order = null ) {
		if ( ! $order ) {
			$order = wc_get_order( $order_id );
		}
		if ( ! $order || ! $order->get_user_id() ) {
			return;
		}
		$user_id = $order->get_user_id();

		$earning_actions = EarningActions::boot();
		$points_model    = UserPoints::boot();
		$points_service  = PointsService::boot();

		// Award earned points only if the user is eligible for earning.
		if ( $earning_actions->isUserEligible( $user_id ) ) {
			$amount = $earning_actions->getEligibleOrderAmountForPoints( $order );
			$points = $points_service->calculatePointsEarned( $amount );

			// Apply loyalty tier multiplier, if tiers are enabled.
			if ( $points > 0 ) {
				$loyalty    = LoyaltyTiers::boot();
				$multiplier = $loyalty->getMultiplierForUser( $user_id );
				if ( $multiplier > 0 && 1.0 !== $multiplier ) {
					$points = $points_service->roundPoints( $points * $multiplier );
				}
			}

			if ( $points > 0 ) {
				// Check if already awarded (prevent double award on status change).
				$already_awarded = $order->get_meta( '_fme_par_points_awarded', true );
				if ( ! $already_awarded ) {
					$points_model->addPoints(
						$user_id,
						$points,
						'order_earned',
						'order',
						$order_id,
						sprintf(
							/* translators: %d: order ID */
							__( 'Points earned from order #%d', 'reward-points-and-loyalty-program' ),
							$order_id
						)
					);
					$order->update_meta_data( '_fme_par_points_awarded', $points );
					$order->save();
				}
			}
		}
	}
}
