<?php
/*
 * Plugin Name: Reward Points and Loyalty Program
 * Description: Enhance your WooCommerce store with a comprehensive points and rewards system to increase customer engagement and loyalty.
  This plugin allows you to create a dynamic points system where customers can earn points for various actions and redeem them for discounts or other benefits.
  Key features include customizable point rules, reward redemption options, and detailed analytics to track customer behavior and program performance.
 * Author: FME Addons
 * Version: 1.0.0
 * TextDomain: reward-points-and-loyalty-program
 * Domain Path: /languages
 * Requires Plugins: woocommerce
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * WC requires at least: 4.0.0
 * WC tested up to: 9.*.*
 * Requires PHP: 7.4
 * Requires at least: 5.0
 * Tested up to: 6.9
*/

namespace FME_PAR;

require_once 'Core/Autoloader.php';

use FME_PAR\Models\PointsAndRewards;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
* Plugin Constants Definition
* These constants are used throughout the plugin for file paths and URLs
*/
if ( ! defined( 'FME_PAR_VERSION' ) ) {
	define( 'FME_PAR_VERSION', '1.0.0' ); // Current plugin version
}
if ( ! defined( 'FME_PAR_FILE' ) ) {
	define( 'FME_PAR_FILE', __FILE__ ); // Main plugin file path
}
if ( ! defined( 'FME_PAR_PLUGIN_DIR' ) ) {
	define( 'FME_PAR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) ); // Plugin directory path
}
if ( ! defined( 'FME_PAR_PLUGIN_URL' ) ) {
	define( 'FME_PAR_PLUGIN_URL', plugin_dir_url( __FILE__ ) ); // Plugin directory URL
}
if ( ! defined( 'FME_PAR_PLUGIN_BASENAME' ) ) {
	define( 'FME_PAR_PLUGIN_BASENAME', plugin_basename( __FILE__ ) ); // Plugin base name
}
if ( ! defined( 'FME_PAR_ASSETS_DIR' ) ) {
	define( 'FME_PAR_ASSETS_DIR', FME_PAR_PLUGIN_DIR . 'assets/' ); // Assets directory path
}
if ( ! defined( 'FME_PAR_ASSETS_URL' ) ) {
	define( 'FME_PAR_ASSETS_URL', FME_PAR_PLUGIN_URL . 'assets/' ); // Assets directory URL
}
if ( ! defined( 'FME_PAR_TEMPLATES_DIR' ) ) {
	define( 'FME_PAR_TEMPLATES_DIR', FME_PAR_PLUGIN_DIR . 'templates/' ); // Templates directory path
}
if ( ! defined( 'FME_PAR_INCLUDES_DIR' ) ) {
	define( 'FME_PAR_INCLUDES_DIR', FME_PAR_PLUGIN_DIR . 'includes/' ); // Includes directory path
}
if ( ! defined( 'FME_PAR_LANG_DIR' ) ) {
	define( 'FME_PAR_LANG_DIR', basename( FME_PAR_PLUGIN_DIR ) . '/languages/' ); // Language files directory
}
if ( ! defined( 'FME_PAR_TEXT_DOMAIN' ) ) {
	define( 'FME_PAR_TEXT_DOMAIN', 'reward-points-and-loyalty-program' ); // Text domain for translations
}
if ( ! defined( 'FME_PAR_DEBUG_MODE' ) ) {
	define( 'FME_PAR_DEBUG_MODE', false ); // Debug mode flag
}

/**
 * Convert various truthy values to boolean
 *
 * @param mixed $value Value to convert
 * @return bool
 */
if ( ! function_exists( __NAMESPACE__ . '\isTruthy' ) ) {
	/**
	 * Convert various truthy values to boolean
	 *
	 * @param mixed $value Value to convert
	 * @return bool
	 */
	function isTruthy( $value ) {
		if ( is_bool( $value ) ) {
			return $value;
		}

		if ( is_string( $value ) ) {
			return in_array( strtolower( $value ), array( 'on', 1, true, 'yes', 'true', '1' ), true );
		}

		return (bool) $value;
	}
}

/**
 * Plugin Activation Handler
 *
 * Performs necessary setup when the plugin is activated:
 * - Creates required database tables
 * - Sets default options
 *
 * @since 1.0.0
 * @return void
 */
function fme_par_activate() {

	// Check if WooCommerce is installed and activated
	if ( ! class_exists( 'WooCommerce' ) ) {
		deactivate_plugins( plugin_basename( __FILE__ ) );
		wp_die( 'This plugin requires WooCommerce to be installed and activated.', 'Plugin Dependency Error', array( 'back_link' => true ) );
	}

	// Ensure points history table exists via model
	PointsAndRewards::installHistoryTable();

	// Flush rewrite rules for My Account points-history endpoint
	flush_rewrite_rules();
}

// Register WordPress hooks for plugin lifecycle management
register_activation_hook( __FILE__, 'FME_PAR\\fme_par_activate' );
// register_deactivation_hook(__FILE__, 'FME_PAR\\fme_par_deactivate');

/**
 * Plugin Deactivation Handler
 *
 * Cleanup operations when the plugin is deactivated:
 * - Removes scheduled tasks
 * - Performs cleanup operations
 *
 * @since 1.0.0
 * @return void
 */
function fme_par_deactivate() {
	// Clear any scheduled hooks
}

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'FME_PAR\\fme_par_settings_link' );

/**
 * Function to add custom columns in plugin action links (i.e. Activate or Delete)
 *
 * @return array of links
 */
function fme_par_settings_link( $links ) {
	$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=reward-points-and-loyalty-program' ) ) . '">Settings</a>';
	array_unshift( $links, $settings_link );
	return $links;
}

/**
* Initialize the plugin
* Boot the main plugin class and start the application
*/

// $exp = new \EXT_SASC\App\Backend\SettingsExp();
// die();

$fme_par_plugin = \FME_PAR\Plugin::boot();
