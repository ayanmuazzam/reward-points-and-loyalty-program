<?php
namespace FME_PAR\Etc;

/**
 * Default configuration settings for the Product Recommendations module.
 *
 * This class contains the default configuration values, labels, descriptions
 * and input types for all settings related to the Product Recommendations module.
 * Settings are organized into sections like general settings, button settings etc.
 *
 * @package FME_PAR
 * @subpackage App
 * @since 1.0.0
 */
class Configs {
	const EXT_SETTINGS_KEY = 'fme_par_settings';

	public static function getDefaults() {
		$ext_saps_settings = array(

			/*
			|--------------------------------------------------------------------------
			| Tab: General
			|--------------------------------------------------------------------------
			*/
			'general' => array(

				/* ── Section: Points Earning ── */
				'points_earning_heading' => array(
					'type'    => 'heading',
					'heading' => __( 'Points Earning', 'reward-points-and-loyalty-program' ),
				),
				'earning_rate_spend' => array(
					'value'       => 1,
					'label'       => __( 'Earning Rate – Spend Amount', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Amount a customer must spend to earn points.', 'reward-points-and-loyalty-program' ),
					'type'        => 'number',
					'tooltip'     => __( 'Set the amount threshold for earning points. E.g. spend 1 to earn points.', 'reward-points-and-loyalty-program' ),
				),
				'earning_rate_points' => array(
					'value'       => 1,
					'label'       => __( 'Earning Rate – Points Earned', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Number of points earned per spend amount.', 'reward-points-and-loyalty-program' ),
					'type'        => 'number',
					'tooltip'     => __( 'How many points the customer receives for each spend threshold met.', 'reward-points-and-loyalty-program' ),
				),
				'rounding_mode' => array(
					'value'       => 'floor',
					'label'       => __( 'Rounding Mode', 'reward-points-and-loyalty-program' ),
					'description' => __( 'How fractional points are handled.', 'reward-points-and-loyalty-program' ),
					'type'        => 'select',
					'options'     => array(
						'floor' => __( 'Floor (round down)', 'reward-points-and-loyalty-program' ),
						'ceil'  => __( 'Ceil (round up)', 'reward-points-and-loyalty-program' ),
						'round' => __( 'Round (nearest)', 'reward-points-and-loyalty-program' ),
					),
					'tooltip'     => __( 'Choose how fractional point values are rounded.', 'reward-points-and-loyalty-program' ),
				),
				'calculate_points_on' => array(
					'value'       => 'subtotal',
					'label'       => __( 'Calculate Points On', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Which order amount is used to calculate earned points.', 'reward-points-and-loyalty-program' ),
					'type'        => 'select',
					'options'     => array(
						'subtotal'          => __( 'Subtotal', 'reward-points-and-loyalty-program' ),
						'subtotal_plus_tax' => __( 'Subtotal + Tax', 'reward-points-and-loyalty-program' ),
						'total'             => __( 'Total', 'reward-points-and-loyalty-program' ),
					),
					'tooltip'     => __( 'Select which part of the order total is used for points calculation.', 'reward-points-and-loyalty-program' ),
				),

				/* ── Section: Points Redemption ── */
				'points_redemption_heading' => array(
					'type'    => 'heading',
					'heading' => __( 'Points Redemption', 'reward-points-and-loyalty-program' ),
				),
				'redemption_rate_points' => array(
					'value'       => 100,
					'label'       => __( 'Redemption Rate – Points', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Number of points required for a unit of value discount.', 'reward-points-and-loyalty-program' ),
					'type'        => 'number',
					'tooltip'     => __( 'Define how many points equal one unit of value in discount.', 'reward-points-and-loyalty-program' ),
				),
				'redemption_rate_value' => array(
					'value'       => 1,
					'label'       => __( 'Redemption Rate – Value', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Value of the redeemed points.', 'reward-points-and-loyalty-program' ),
					'type'        => 'number',
					'tooltip'     => __( 'Amount the customer receives when redeeming the specified points.', 'reward-points-and-loyalty-program' ),
				),
				'partial_redemption' => array(
					'value'       => false,
					'label'       => __( 'Partial Redemption', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Allow customers to redeem a partial amount of their points.', 'reward-points-and-loyalty-program' ),
					'type'        => 'checkbox',
					'tooltip'     => __( 'When enabled, customers can choose how many points to redeem rather than all-or-nothing.', 'reward-points-and-loyalty-program' ),
				),
				'min_cart_subtotal' => array(
					'value'       => 0,
					'label'       => __( 'Minimum Cart Subtotal', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Minimum cart amount required before points can be redeemed.', 'reward-points-and-loyalty-program' ),
					'type'        => 'number',
					'min'         => 0,
					'tooltip'     => __( 'Set a minimum cart value that must be met before the customer can redeem points.', 'reward-points-and-loyalty-program' ),
				),
				'max_discount_type' => array(
					'value'       => 'percentage',
					'label'       => __( 'Maximum Discount Type', 'reward-points-and-loyalty-program' ),
					'description' => __( 'How the maximum discount cap is expressed.', 'reward-points-and-loyalty-program' ),
					'type'        => 'select',
					'options'     => array(
						'percentage' => __( 'Percentage', 'reward-points-and-loyalty-program' ),
						'fixed'      => __( 'Fixed Amount', 'reward-points-and-loyalty-program' ),
					),
					'tooltip'     => __( 'Choose whether the max discount is a percentage of the cart or a fixed amount of value.', 'reward-points-and-loyalty-program' ),
				),
				'max_discount_value' => array(
					'value'       => 100,
					'label'       => __( 'Maximum Discount Amount', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Maximum discount amount per order.', 'reward-points-and-loyalty-program' ),
					'type'        => 'number',
					'tooltip'     => __( 'Set the upper limit of the discount amount a customer can receive from points per order.', 'reward-points-and-loyalty-program' ),
				),
			),

			/*
			|--------------------------------------------------------------------------
			| Tab: Earning Actions
			|--------------------------------------------------------------------------
			*/
			'earning_actions' => array(

				/* ── Section: Bonus Points ── */
				'bonus_points_heading' => array(
					'type'    => 'heading',
					'heading' => __( 'Bonus Points', 'reward-points-and-loyalty-program' ),
				),
				'registration_bonus_enable' => array(
					'value'       => false,
					'label'       => __( 'Account Registration – Enable', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Toggle one-time bonus points for new account registration.', 'reward-points-and-loyalty-program' ),
					'type'        => 'checkbox',
					'tooltip'     => __( 'Enable to award bonus points when a customer creates an account.', 'reward-points-and-loyalty-program' ),
				),
				'registration_bonus_points' => array(
					'value'       => 0,
					'label'       => __( 'Account Registration – Points', 'reward-points-and-loyalty-program' ),
					'description' => __( 'One-time bonus points awarded on signup.', 'reward-points-and-loyalty-program' ),
					'type'        => 'number',
					'tooltip'     => __( 'Number of points given to customers upon successful registration.', 'reward-points-and-loyalty-program' ),
				),
				'review_bonus_enable' => array(
					'value'       => false,
					'label'       => __( 'Product Review – Enable', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Toggle bonus points for approved product reviews.', 'reward-points-and-loyalty-program' ),
					'type'        => 'checkbox',
					'tooltip'     => __( 'Enable to award points when a customer submits an approved product review.', 'reward-points-and-loyalty-program' ),
				),
				'review_bonus_points' => array(
					'value'       => 0,
					'label'       => __( 'Product Review – Points', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Points awarded per approved review.', 'reward-points-and-loyalty-program' ),
					'type'        => 'number',
					'tooltip'     => __( 'Number of points the customer earns for each approved product review.', 'reward-points-and-loyalty-program' ),
				),
				'review_bonus_max_per_product' => array(
					'value'       => 1,
					'label'       => __( 'Product Review – Max Per Product', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Limit how many reviews per product earn points.', 'reward-points-and-loyalty-program' ),
					'type'        => 'number',
					'tooltip'     => __( 'Maximum number of rewarded reviews a customer can leave on a single product.', 'reward-points-and-loyalty-program' ),
				),
				'daily_login_enable' => array(
					'value'       => false,
					'label'       => __( 'Daily Login – Enable', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Toggle daily login bonus points.', 'reward-points-and-loyalty-program' ),
					'type'        => 'checkbox',
					'tooltip'     => __( 'Enable to award points once per day when a customer logs in.', 'reward-points-and-loyalty-program' ),
				),
				'daily_login_points' => array(
					'value'       => 0,
					'label'       => __( 'Daily Login – Points', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Points awarded per daily login.', 'reward-points-and-loyalty-program' ),
					'type'        => 'number',
					'tooltip'     => __( 'Number of points the customer earns for logging in each day.', 'reward-points-and-loyalty-program' ),
				),

				/* ── Section: Restrictions ── */
				'restrictions_heading' => array(
					'type'    => 'heading',
					'heading' => __( 'Restrictions', 'reward-points-and-loyalty-program' ),
				),
				'restrict_by_role_enable' => array(
					'value'       => false,
					'label'       => __( 'Restrict by User Role – Enable', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Limit point earning to specific user roles.', 'reward-points-and-loyalty-program' ),
					'type'        => 'checkbox',
					'tooltip'     => __( 'When enabled, only the selected user roles can earn points.', 'reward-points-and-loyalty-program' ),
				),
				'allowed_roles' => array(
					'value'       => array(),
					'label'       => __( 'Allowed Roles', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Select which user roles can earn points.', 'reward-points-and-loyalty-program' ),
					'type'        => 'multi-select',
					'options'     => array(
						'administrator' => __( 'Administrator', 'reward-points-and-loyalty-program' ),
						'editor'        => __( 'Editor', 'reward-points-and-loyalty-program' ),
						'author'        => __( 'Author', 'reward-points-and-loyalty-program' ),
						'contributor'   => __( 'Contributor', 'reward-points-and-loyalty-program' ),
						'subscriber'    => __( 'Subscriber', 'reward-points-and-loyalty-program' ),
						'customer'      => __( 'Customer', 'reward-points-and-loyalty-program' ),
						'shop_manager'  => __( 'Shop Manager', 'reward-points-and-loyalty-program' ),
					),
					'tooltip'     => __( 'Choose the WordPress / WooCommerce user roles that are eligible to earn points.', 'reward-points-and-loyalty-program' ),
				),
				'exclude_sale_items' => array(
					'value'       => false,
					'label'       => __( 'Exclude Sale Items', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Block points from being earned on sale products.', 'reward-points-and-loyalty-program' ),
					'type'        => 'checkbox',
					'tooltip'     => __( 'When enabled, products that are on sale will not earn the customer any points.', 'reward-points-and-loyalty-program' ),
				),
			),

			/*
			|--------------------------------------------------------------------------
			| Tab: Expiration
			|--------------------------------------------------------------------------
			*/
			'expiration' => array(

				/* ── Section: Point Expiration ── */
				'point_expiration_heading' => array(
					'type'    => 'heading',
					'heading' => __( 'Point Expiration', 'reward-points-and-loyalty-program' ),
				),
				'enable_expiration' => array(
					'value'       => false,
					'label'       => __( 'Enable Expiration', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Toggle the point expiry system.', 'reward-points-and-loyalty-program' ),
					'type'        => 'checkbox',
					'tooltip'     => __( 'When enabled, points will expire after the configured period.', 'reward-points-and-loyalty-program' ),
				),
				'expiration_period_value' => array(
					'value'       => 12,
					'label'       => __( 'Expiration Period – Value', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Duration before earned points expire.', 'reward-points-and-loyalty-program' ),
					'type'        => 'number',
					'tooltip'     => __( 'Set the numerical duration for expiration (used with the unit below).', 'reward-points-and-loyalty-program' ),
				),
				'expiration_period_unit' => array(
					'value'       => 'months',
					'label'       => __( 'Expiration Period – Unit', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Time unit for the expiration period.', 'reward-points-and-loyalty-program' ),
					'type'        => 'select',
					'options'     => array(
						'days'   => __( 'Days', 'reward-points-and-loyalty-program' ),
						'months' => __( 'Months', 'reward-points-and-loyalty-program' ),
						'years'  => __( 'Years', 'reward-points-and-loyalty-program' ),
					),
					'tooltip'     => __( 'Choose whether the expiration period is measured in days, months, or years.', 'reward-points-and-loyalty-program' ),
				),
				'expiry_warning_enable' => array(
					'value'       => false,
					'label'       => __( 'Expiry Warning Email – Enable', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Send a warning email before points expire.', 'reward-points-and-loyalty-program' ),
					'type'        => 'checkbox',
					'tooltip'     => __( 'Enable to automatically email customers before their points are about to expire.', 'reward-points-and-loyalty-program' ),
				),
				'expiry_warning_days' => array(
					'value'       => 7,
					'label'       => __( 'Expiry Warning – Days Before', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Number of days before expiry to send the warning email.', 'reward-points-and-loyalty-program' ),
					'type'        => 'number',
					'tooltip'     => __( 'How many days in advance the warning email is sent.', 'reward-points-and-loyalty-program' ),
				),

				/* ── Section: Refund & Cancellation ── */
				'refund_cancellation_heading' => array(
					'type'    => 'heading',
					'heading' => __( 'Refund & Cancellation', 'reward-points-and-loyalty-program' ),
				),
				'deduct_on_refund' => array(
					'value'       => true,
					'label'       => __( 'Deduct on Refund', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Reverse earned points when an order is refunded.', 'reward-points-and-loyalty-program' ),
					'type'        => 'checkbox',
					'tooltip'     => __( 'When enabled, points earned from an order will be deducted if that order is refunded.', 'reward-points-and-loyalty-program' ),
				),
				'deduct_on_cancellation' => array(
					'value'       => true,
					'label'       => __( 'Deduct on Cancellation', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Reverse earned points when an order is cancelled.', 'reward-points-and-loyalty-program' ),
					'type'        => 'checkbox',
					'tooltip'     => __( 'When enabled, points earned from an order will be deducted if the order is cancelled.', 'reward-points-and-loyalty-program' ),
				),
				'restore_redeemed_on_refund' => array(
					'value'       => true,
					'label'       => __( 'Restore Redeemed on Refund', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Give back redeemed points when an order is refunded.', 'reward-points-and-loyalty-program' ),
					'type'        => 'checkbox',
					'tooltip'     => __( 'When enabled, points the customer redeemed as a discount will be restored to their balance on refund.', 'reward-points-and-loyalty-program' ),
				),
			),

			/*
			|--------------------------------------------------------------------------
			| Tab: Loyalty Tiers
			|--------------------------------------------------------------------------
			*/
			'loyalty_tiers' => array(

				/* ── Section: VIP Tiers ── */
				'vip_tiers_heading' => array(
					'type'    => 'heading',
					'heading' => __( 'VIP Tiers', 'reward-points-and-loyalty-program' ),
				),
				'enable_tiers' => array(
					'value'       => false,
					'label'       => __( 'Enable Tiers', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Turn the loyalty tier system on or off.', 'reward-points-and-loyalty-program' ),
					'type'        => 'checkbox',
					'tooltip'     => __( 'When enabled, customers are placed into tiers based on their points activity.', 'reward-points-and-loyalty-program' ),
				),
				'tier_basis' => array(
					'value'       => 'lifetime_earned',
					'label'       => __( 'Tier Basis', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Metric used to determine tier placement.', 'reward-points-and-loyalty-program' ),
					'type'        => 'select',
					'options'     => array(
						'lifetime_earned' => __( 'Lifetime Earned', 'reward-points-and-loyalty-program' ),
						'balance'         => __( 'Current Balance', 'reward-points-and-loyalty-program' ),
						'spent'           => __( 'Total Spent', 'reward-points-and-loyalty-program' ),
					),
					'tooltip'     => __( 'Choose whether tier placement is based on lifetime earned points, current balance, or total amount spent.', 'reward-points-and-loyalty-program' ),
				),
				'tier_config' => array(
					'value'       => array(
						array(
							'name'       => __( 'Bronze', 'reward-points-and-loyalty-program' ),
							'min_points' => 0,
							'multiplier' => 1,
							'color'      => '#CD7F32',
						),
						array(
							'name'       => __( 'Silver', 'reward-points-and-loyalty-program' ),
							'min_points' => 500,
							'multiplier' => 1.5,
							'color'      => '#C0C0C0',
						),
						array(
							'name'       => __( 'Gold', 'reward-points-and-loyalty-program' ),
							'min_points' => 2000,
							'multiplier' => 2,
							'color'      => '#FFD700',
						),
					),
					'label'       => __( 'Tier Configuration', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Define loyalty tiers with name, minimum points, earning multiplier, and badge color.', 'reward-points-and-loyalty-program' ),
					'type'        => 'tier_config_table',
					'tooltip'     => __( 'Add, edit, or remove tiers. Each tier requires a name, minimum points threshold, points multiplier, and badge color.', 'reward-points-and-loyalty-program' ),
				),
			),

			/*
			|--------------------------------------------------------------------------
			| Tab: Emails
			|--------------------------------------------------------------------------
			*/
			'emails' => array(

				/* ── Section: Email Notifications ── */
				'email_notifications_heading' => array(
					'type'    => 'heading',
					'heading' => __( 'Email Notifications', 'reward-points-and-loyalty-program' ),
				),
				'email_earned_enable' => array(
					'value'       => true,
					'label'       => __( 'Points Earned Email – Enable', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Send an email notification when a customer earns points.', 'reward-points-and-loyalty-program' ),
					'type'        => 'checkbox',
					'tooltip'     => __( 'Toggle the email notification sent after a customer earns points.', 'reward-points-and-loyalty-program' ),
				),
				'email_earned_subject' => array(
					'value'       => __( 'You earned points!', 'reward-points-and-loyalty-program' ),
					'label'       => __( 'Points Earned – Subject', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Subject line for the points earned email.', 'reward-points-and-loyalty-program' ),
					'type'        => 'text',
					'tooltip'     => __( 'Customize the email subject line for points earned notifications.', 'reward-points-and-loyalty-program' ),
				),
				'email_earned_heading' => array(
					'value'       => __( 'Points Earned', 'reward-points-and-loyalty-program' ),
					'label'       => __( 'Points Earned – Heading', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Header text inside the points earned email.', 'reward-points-and-loyalty-program' ),
					'type'        => 'text',
					'tooltip'     => __( 'Customize the heading text displayed in the points earned email body.', 'reward-points-and-loyalty-program' ),
				),
				'email_redeemed_enable' => array(
					'value'       => true,
					'label'       => __( 'Points Redeemed Email – Enable', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Send an email notification when a customer redeems points.', 'reward-points-and-loyalty-program' ),
					'type'        => 'checkbox',
					'tooltip'     => __( 'Toggle the email notification sent after a customer redeems points.', 'reward-points-and-loyalty-program' ),
				),
				'email_redeemed_subject' => array(
					'value'       => __( 'You redeemed points!', 'reward-points-and-loyalty-program' ),
					'label'       => __( 'Points Redeemed – Subject', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Subject line for the points redeemed email.', 'reward-points-and-loyalty-program' ),
					'type'        => 'text',
					'tooltip'     => __( 'Customize the email subject line for points redeemed notifications.', 'reward-points-and-loyalty-program' ),
				),
				'email_redeemed_heading' => array(
					'value'       => __( 'Points Redeemed', 'reward-points-and-loyalty-program' ),
					'label'       => __( 'Points Redeemed – Heading', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Header text inside the points redeemed email.', 'reward-points-and-loyalty-program' ),
					'type'        => 'text',
					'tooltip'     => __( 'Customize the heading text displayed in the points redeemed email body.', 'reward-points-and-loyalty-program' ),
				),
				'email_expiring_enable' => array(
					'value'       => true,
					'label'       => __( 'Points Expiring Email – Enable', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Send an email notification before points expire.', 'reward-points-and-loyalty-program' ),
					'type'        => 'checkbox',
					'tooltip'     => __( 'Toggle the warning email sent before a customer\'s points expire.', 'reward-points-and-loyalty-program' ),
				),
				'email_expiring_subject' => array(
					'value'       => __( 'Your points are expiring soon!', 'reward-points-and-loyalty-program' ),
					'label'       => __( 'Points Expiring – Subject', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Subject line for the points expiring email.', 'reward-points-and-loyalty-program' ),
					'type'        => 'text',
					'tooltip'     => __( 'Customize the email subject line for points expiry warning notifications.', 'reward-points-and-loyalty-program' ),
				),
				'email_expiring_heading' => array(
					'value'       => __( 'Points Expiring Soon', 'reward-points-and-loyalty-program' ),
					'label'       => __( 'Points Expiring – Heading', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Header text inside the points expiring email.', 'reward-points-and-loyalty-program' ),
					'type'        => 'text',
					'tooltip'     => __( 'Customize the heading text displayed in the points expiring email body.', 'reward-points-and-loyalty-program' ),
				),
				'email_sender_name' => array(
					'value'       => get_option( 'blogname', 'My Store' ),
					'label'       => __( 'Email Sender Name', 'reward-points-and-loyalty-program' ),
					'description' => __( 'The "From" name used on all point-related emails.', 'reward-points-and-loyalty-program' ),
					'type'        => 'text',
					'tooltip'     => __( 'Set the sender name that appears in the From field of outgoing emails.', 'reward-points-and-loyalty-program' ),
				),
				'email_sender_address' => array(
					'value'       => get_option( 'admin_email', '' ),
					'label'       => __( 'Email Sender Address', 'reward-points-and-loyalty-program' ),
					'description' => __( 'The "From" email address used on all point-related emails.', 'reward-points-and-loyalty-program' ),
					'type'        => 'text',
					'tooltip'     => __( 'Set the sender email address that appears in the From field of outgoing emails.', 'reward-points-and-loyalty-program' ),
				),
			),

			/*
			|--------------------------------------------------------------------------
			| Tab: Messages
			|--------------------------------------------------------------------------
			*/
			'messages' => array(

				/* ── Section: Product Page ── */
				'product_page_heading' => array(
					'type'    => 'heading',
					'heading' => __( 'Product Page', 'reward-points-and-loyalty-program' ),
				),
				'single_product_message' => array(
					'value'       => __( 'Purchase this product and earn {points} points!', 'reward-points-and-loyalty-program' ),
					'label'       => __( 'Single Product Message', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Message displayed on the product page. Use {points} as placeholder.', 'reward-points-and-loyalty-program' ),
					'type'        => 'text',
					'tooltip'     => __( 'Customize the earning message shown on single product pages. {points} will be replaced with the actual points value.', 'reward-points-and-loyalty-program' ),
				),
				'variable_product_message' => array(
					'value'       => __( 'Earn up to {points} points!', 'reward-points-and-loyalty-program' ),
					'label'       => __( 'Variable Product Message', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Message displayed for variable products showing max points. Use {points} as placeholder.', 'reward-points-and-loyalty-program' ),
					'type'        => 'text',
					'tooltip'     => __( 'Customize the message for variable products. {points} will be replaced with the maximum points value among variations.', 'reward-points-and-loyalty-program' ),
				),
				'product_message_design_heading' => array(
					'type'    => 'heading',
					'heading' => __( 'Product Message Design', 'reward-points-and-loyalty-program' ),
				),
				'product_message_background_color' => array(
					'value'       => '#f0f9ff',
					'label'       => __( 'Background Color', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Background color for the product page points message.', 'reward-points-and-loyalty-program' ),
					'type'        => 'color',
					'tooltip'     => __( 'Choose the background color for the product page points message box.', 'reward-points-and-loyalty-program' ),
				),
				'product_message_text_color' => array(
					'value'       => '#0f172a',
					'label'       => __( 'Text Color', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Text color for the product page points message.', 'reward-points-and-loyalty-program' ),
					'type'        => 'color',
					'tooltip'     => __( 'Choose the text color for the product page points message.', 'reward-points-and-loyalty-program' ),
				),
				'product_message_border_color' => array(
					'value'       => '#0ea5e9',
					'label'       => __( 'Border Color', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Border accent color for the product page points message.', 'reward-points-and-loyalty-program' ),
					'type'        => 'color',
					'tooltip'     => __( 'Choose the border accent color for the product page points message.', 'reward-points-and-loyalty-program' ),
				),
				'message_position' => array(
					'value'       => 'before_add_to_cart',
					'label'       => __( 'Message Position', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Where the earning message appears on the product page.', 'reward-points-and-loyalty-program' ),
					'type'        => 'select',
					'options'     => array(
						'before_add_to_cart' => __( 'Before Add to Cart', 'reward-points-and-loyalty-program' ),
						'after_add_to_cart'  => __( 'After Add to Cart', 'reward-points-and-loyalty-program' ),
						'after_excerpt'      => __( 'After Excerpt', 'reward-points-and-loyalty-program' ),
						'after_meta'         => __( 'After Meta', 'reward-points-and-loyalty-program' ),
					),
					'tooltip'     => __( 'Select the position on the product page where the points message is displayed.', 'reward-points-and-loyalty-program' ),
				),

				/* ── Section: Cart & Checkout ── */
				'cart_checkout_heading' => array(
					'type'    => 'heading',
					'heading' => __( 'Cart & Checkout', 'reward-points-and-loyalty-program' ),
				),
				'cart_redemption_message' => array(
					'value'       => __( 'You have {points} points worth {value}. Redeem now?', 'reward-points-and-loyalty-program' ),
					'label'       => __( 'Cart Redemption Message', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Redemption prompt on the cart page. Use {points} and {value} as placeholders.', 'reward-points-and-loyalty-program' ),
					'type'        => 'text',
					'tooltip'     => __( 'Customize the redemption prompt. {points} and {value} will be replaced with the customer\'s points balance and value equivalent.', 'reward-points-and-loyalty-program' ),
				),
				'cart_earning_message' => array(
					'value'       => __( 'Complete your purchase to earn {points} points!', 'reward-points-and-loyalty-program' ),
					'label'       => __( 'Cart Earning Message', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Points-to-earn message displayed on the cart page. Use {points} as placeholder.', 'reward-points-and-loyalty-program' ),
					'type'        => 'text',
					'tooltip'     => __( 'Customize the earning preview message shown on the cart page.', 'reward-points-and-loyalty-program' ),
				),
				'checkout_earning_message' => array(
					'value'       => __( 'Complete your order to earn {points} points!', 'reward-points-and-loyalty-program' ),
					'label'       => __( 'Checkout Earning Message', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Points-to-earn message displayed on the checkout page. Use {points} as placeholder.', 'reward-points-and-loyalty-program' ),
					'type'        => 'text',
					'tooltip'     => __( 'Customize the earning preview message shown on the checkout page.', 'reward-points-and-loyalty-program' ),
				),
				'cart_checkout_design_heading' => array(
					'type'    => 'heading',
					'heading' => __( 'Cart & Checkout Message Design', 'reward-points-and-loyalty-program' ),
				),
				'cart_checkout_message_background_color' => array(
					'value'       => '#f8fafc',
					'label'       => __( 'Background Color', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Background color for the cart and checkout points block.', 'reward-points-and-loyalty-program' ),
					'type'        => 'color',
					'tooltip'     => __( 'Choose the background color for the cart and checkout points block.', 'reward-points-and-loyalty-program' ),
				),
				'cart_checkout_message_text_color' => array(
					'value'       => '#0f172a',
					'label'       => __( 'Text Color', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Text color for the cart and checkout points blocks.', 'reward-points-and-loyalty-program' ),
					'type'        => 'color',
					'tooltip'     => __( 'Choose the text color for the cart and checkout points and redemption messages.', 'reward-points-and-loyalty-program' ),
				),
				'cart_checkout_message_border_color' => array(
					'value'       => '#e2e8f0',
					'label'       => __( 'Border Color', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Border color for the cart and checkout points block.', 'reward-points-and-loyalty-program' ),
					'type'        => 'color',
					'tooltip'     => __( 'Choose the border color for the cart and checkout points block.', 'reward-points-and-loyalty-program' ),
				),
				'cart_checkout_button_heading' => array(
					'type'    => 'heading',
					'heading' => __( 'Button Design (Redeem / Apply / Remove)', 'reward-points-and-loyalty-program' ),
				),
				'cart_checkout_button_background_color' => array(
					'value'       => '#0f172a',
					'label'       => __( 'Button Background Color', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Background color for Redeem, Apply, and Remove buttons.', 'reward-points-and-loyalty-program' ),
					'type'        => 'color',
					'tooltip'     => __( 'Choose the background color for the points block buttons.', 'reward-points-and-loyalty-program' ),
				),
				'cart_checkout_button_text_color' => array(
					'value'       => '#ffffff',
					'label'       => __( 'Button Text Color', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Text color for the points block buttons.', 'reward-points-and-loyalty-program' ),
					'type'        => 'color',
					'tooltip'     => __( 'Choose the text color for the points block buttons.', 'reward-points-and-loyalty-program' ),
				),
				'cart_checkout_button_border_radius' => array(
					'value'       => '6px',
					'label'       => __( 'Button Border Radius', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Rounded corners for the buttons (e.g. 6px or 999px for pill).', 'reward-points-and-loyalty-program' ),
					'type'        => 'text',
					'tooltip'     => __( 'Enter a CSS value like 6px or 999px for fully rounded buttons.', 'reward-points-and-loyalty-program' ),
				),

				/* ── Section: My Account ── */
				'my_account_heading' => array(
					'type'    => 'heading',
					'heading' => __( 'My Account', 'reward-points-and-loyalty-program' ),
				),
				'points_balance_message' => array(
					'value'       => __( 'You have {points} reward points.', 'reward-points-and-loyalty-program' ),
					'label'       => __( 'Points Balance Message', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Balance display message on the My Account page. Use {points} as placeholder.', 'reward-points-and-loyalty-program' ),
					'type'        => 'text',
					'tooltip'     => __( 'Customize the points balance message shown in the customer\'s My Account area.', 'reward-points-and-loyalty-program' ),
				),
				'show_points_history' => array(
					'value'       => true,
					'label'       => __( 'Show Points History Tab', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Add a Points History tab to the My Account page.', 'reward-points-and-loyalty-program' ),
					'type'        => 'checkbox',
					'tooltip'     => __( 'When enabled, a Points History tab is added to My Account showing a log of all point transactions.', 'reward-points-and-loyalty-program' ),
				),
			),

			/*
			|--------------------------------------------------------------------------
			| Tab: Manage Points
			|--------------------------------------------------------------------------
			*/
			'manage_points' => array(
				'manage_points_heading' => array(
					'type'    => 'heading',
					'heading' => __( 'Manage Points', 'reward-points-and-loyalty-program' ),
				),
				'manage_points_table' => array(
					'type'        => 'manage_points_table',
					'label'       => __( 'Points Log', 'reward-points-and-loyalty-program' ),
					'description' => __( 'Global log of all point transactions. Use filters to search by customer, date range, and transaction type.', 'reward-points-and-loyalty-program' ),
				),
			),
		);

		return $ext_saps_settings;
	}
}
