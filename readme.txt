=== Reward Points and Loyalty Program ===

Contributors: Extendons
Tags: woocommerce, points, rewards, loyalty
Requires at least: 5.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Enhance your WooCommerce store with a comprehensive points and rewards system to increase customer engagement and loyalty.

== Description ==

Reward Points and Loyalty Program adds a full loyalty program to your store. Customers earn points for purchases and other actions, and can redeem points for discounts at cart and checkout. The plugin is configurable via a dedicated tab under WooCommerce → Settings and supports expiration, refund/cancellation handling, loyalty tiers, and email notifications.

= Key Features =

* **Points Earning**
  * Configurable earning rate (e.g. spend $1 = 1 point)
  * Rounding mode: floor, ceil, or round
  * Calculate points on: subtotal, subtotal + tax, or total
  * Optional bonus points: account registration, product review (with max per product), daily login
  * Restrict earning by user role; optionally exclude sale items from earning

* **Points Redemption**
  * Configurable redemption rate (e.g. 100 points = $1 discount)
  * Partial redemption (let customers choose how many points to use) or redeem all
  * Minimum cart subtotal to redeem
  * Maximum discount per order (percentage or fixed amount)

* **Expiration**
  * Optional point expiration (duration in days, months, or years; FIFO)
  * Optional expiry warning email (days before expiry)
  * Refund: deduct earned points and/or restore redeemed points
  * Cancellation: deduct earned points

* **Loyalty Tiers**
  * Optional VIP tiers with name, minimum threshold, earning multiplier, and badge color
  * Tier basis: lifetime earned points, current balance, or total spent

* **Emails**
  * Points earned, points redeemed, and points expiring notifications
  * Customizable subject and heading per email; configurable sender name and address

* **Storefront**
  * Product page: “Earn X points” message (single and variable products; configurable position)
  * Cart: earning preview and redemption form (apply/remove points via AJAX)
  * Checkout: earning preview and redemption
  * My Account: points balance and optional “Points History” tab with full transaction log

* **Admin**
  * All settings under WooCommerce → Settings → Reward Points and Loyalty Program (General, Earning Actions, Expiration, Loyalty Tiers, Emails, Messages, Manage Points)
  * Manage Points tab: global points log with filters (customer, date, type) and manual points adjustment per user

= Technical Notes =

* Declares compatibility with WooCommerce High-Performance Order Storage (HPOS).
* Creates custom database tables for points history and history meta.
* Uses a daily cron for point expiration and expiry warnings.
* Requires WooCommerce 4.0+ (tested up to 9.x).

== Installation ==

1. Ensure WooCommerce is installed and activated.
2. Upload the plugin folder to `/wp-content/plugins/` or install via WordPress admin.
3. Activate “Points and Rewards for WooCommerce” from the Plugins screen.
4. Go to WooCommerce → Settings → Reward Points and Loyalty Program to configure earning rates, redemption, expiration, tiers, emails, and messages.
5. Optionally use the “Manage Points” tab to view the points log and adjust user points manually.

= After Activation =

* The plugin creates points history tables and adds a “Points History” endpoint to the My Account area (if enabled in Messages). If the new My Account tab does not appear, go to Settings → Permalinks and click Save to flush rewrite rules.

== Frequently Asked Questions ==

= Do customers earn points on sale items? =

By default, yes. In Earning Actions you can enable “Exclude Sale Items” so points are not earned on sale products.

= Can I limit who can earn points? =

Yes. In Earning Actions enable “Restrict by User Role” and select the roles that are allowed to earn points.

= What happens to points when an order is refunded or cancelled? =

In the Expiration tab you can enable: deduct earned points on refund, deduct earned points on cancellation, and restore redeemed points on refund. When enabled, the plugin reverses points accordingly.

= How does point expiration work? =

If expiration is enabled, points expire after the configured period (e.g. 12 months). Expiration is applied in FIFO order (oldest first). A daily cron runs to expire points and send optional warning emails.

== Changelog ==

= 1.0.0 =
* Initial release.
* Points earning and redemption with configurable rates and rounding.
* Bonus points: registration, product review, daily login.
* Role restrictions and optional exclusion of sale items.
* Point expiration with optional warning emails.
* Refund and cancellation handling (deduct earned, restore redeemed).
* Loyalty tiers with configurable basis and multipliers.
* Email notifications for earned, redeemed, and expiring points.
* Product, cart, checkout, and My Account integration.
* Admin Manage Points log and manual points adjustment.
* WooCommerce HPOS compatible.

== Upgrade Notice ==

= 1.0.0 =
Initial release of Reward Points and Loyalty Program for WooCommerce.
