<?php
namespace FME_PAR;

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

// Core
use FME_PAR\Core\Woo\WooSettingsTab;
use FME_PAR\Core\Woo\WooSettings;
// Controllers
use FME_PAR\Controllers\BackendController;
use FME_PAR\Controllers\FrontendController;
use FME_PAR\Controllers\EarningActionsController;
use FME_PAR\Controllers\ExpirationController;
use FME_PAR\Controllers\LoyaltyTiersController;
use FME_PAR\Controllers\EmailsController;
use FME_PAR\Controllers\PointsRedemptionController;
// Utils
use FME_PAR\Utils\SettingsHelper;
use FME_PAR\Etc\CustomField\ManagePointTable;
/**
 * Main plugin class that handles core functionality and initialization.
 *
 * @package FME_PAR
 * @since 1.0.0
 */
class Plugin extends \FME_PAR\Core\BasePlugin {

	/**
	 * Singleton instance of the plugin.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Product Recommendations Model instance.
	 *
	 * @var ProductRecommendations
	 */
	protected $productRecommendationsModel;

	/**
	 * Constructor for the Plugin class.
	 *
	 * Initializes the plugin with name and version and sets up the settings tab.
	 *
	 * @param string $pluginName The name of the plugin
	 * @param string $version The version number of the plugin
	 * @since 1.0.0
	 */
	private function __construct( $pluginName, $version ) {
		add_action( 'before_woocommerce_init', array( $this, 'hposCompatibility' ) );
		parent::__construct( $pluginName, $version );

		// Initialize plugin components
		add_action( 'init', array( $this, 'initializePlugin' ), 5 );
		// Move settings and cron logic to init hook
		add_action( 'init', array( $this, 'initializeSettings' ) );
		// echo '<pre>';
		// print_r(WooSettings::getSettings() ?? array());
		// echo '</pre>';
	}

	/**
	 * Initializes plugin components.
	 *
	 * This method initializes all controllers after WordPress is fully loaded.
	 * It is called during the 'init' action hook.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function initializePlugin() {
		// Register backend controller
		BackendController::init();
		// Register frontend controller
		FrontendController::init();
		// Register earning actions controller (bonus points + restrictions)
		EarningActionsController::init();
		// Register expiration controller (expiry + refund/cancel reversals)
		ExpirationController::init();
		// Register loyalty tiers controller (VIP tiers + spend tracking)
		LoyaltyTiersController::init();
		// Register emails controller (points earned/redeemed notifications)
		EmailsController::init();

		// Flush rewrite rules if not yet done for this version
		$this->maybeFlushRewriteRules();
	}

	/**
	 * Initializes settings and cron functionality.
	 *
	 * This method sets up the WooCommerce settings tab and initializes the cron scheduler.
	 * It is called during the 'init' action hook.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function initializeSettings() {
		WooSettingsTab::init( 'points-and-rewards', 'Points and Rewards' );

		// Register the Tier Configuration Table custom field type.
		WooSettingsTab::RegisterCustomFieldType(
			'tier_config_table',
			new \FME_PAR\Etc\CustomField\TigerConfigTable()
		);

		// Register the Manage Points Log custom field type.
		WooSettingsTab::RegisterCustomFieldType(
			'manage_points_table',
			new ManagePointTable()
		);
	}


	/**
	 * Flushes rewrite rules only if not yet done for this plugin version.
	 *
	 * Uses an option to track whether rewrite rules have been flushed,
	 * preventing unnecessary flushes on every plugin initialization.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function maybeFlushRewriteRules() {
		$option_key = 'fme_par_rewrite_rules_flushed';
		$current_version = '1.0.0';

		// Get the version when rules were last flushed
		$flushed_version = get_option( $option_key, null );

		// Flush if never done or if version changed
		if ( null === $flushed_version || $flushed_version !== $current_version ) {
			flush_rewrite_rules();
			update_option( $option_key, $current_version );
		}
	}

	/**
	 * Show notice on PHP ini status
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function hposCompatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
				\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', FME_PAR_PLUGIN_DIR, true );
		}
	}

	/**
	 * Initializes and returns the singleton instance of the plugin.
	 *
	 * Creates a new instance if one doesn't exist, ensuring only one instance
	 * of the plugin is running at any time.
	 *
	 * @since 1.0.0
	 * @return Plugin The singleton instance of the plugin
	 */
	public static function boot() {
		if ( null === self::$instance ) {
			self::$instance = new self( 'Reward Points and Loyalty Program', '1.0.0' );
		}

		return self::$instance;
	}

	/**
	 * Initializes core plugin functionality.
	 *
	 * Handles initialization tasks like retrieving Facebook settings.
	 * This method is called during plugin bootstrap.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function onInit() {
		// Register AJAX routes
		$ajaxRouter = new \FME_PAR\Core\AjaxRouter();

		// Frontend AJAX for points redemption.
		$ajaxRouter->registerRoute( 'fme_par_apply_points', PointsRedemptionController::class, 'ajaxApplyPoints' );
		$ajaxRouter->registerRoute( 'fme_par_remove_points', PointsRedemptionController::class, 'ajaxRemovePoints' );

		// Admin AJAX for manual points adjustments from the Manage Points table.
		$ajaxRouter->registerAdminRoute( 'fme_par_admin_adjust_points', BackendController::class, 'ajaxAdjustPoints' );

		$ajaxRouter->init();
	}

	/**
	 * Enqueues required admin scripts.
	 *
	 * Loads jQuery and WordPress media scripts in the admin area.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function onAdminEnqueueScripts() {
		$assetManager = new \FME_PAR\Core\AssetManager();
		$assetManager->setLocalizedDataPrefix( 'FMEPAR' );
		// External CDN assets with custom handles and versions
		$assetManager->createExternalAdminAsset(
			'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js',
			'select2',
			array( 'jquery' ),
			'4.0.13',
			true
		);

		$assetManager->createExternalAdminAsset(
			'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css',
			'select2-css',
			array(),
			'4.0.13'
		);

		// WP colour picker (needed by TierConfigTable field).
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );

		// DataTables for richer admin tables (search, pagination, sorting).
		$assetManager->createExternalAdminAsset(
			'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js',
			'datatables',
			array( 'jquery' ),
			'1.13.8',
			true
		);

		$assetManager->createExternalAdminAsset(
			'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css',
			'datatables-css',
			array(),
			'1.13.8'
		);

		$assetManager->createAdminAsset( 'admin.js', array( 'jquery' ), true );
		$assetManager->createAdminAsset( 'admin.css' );
		$assetManager->createAdminAsset( 'ajax-utils.js', array( 'jquery' ), true );
		$assetManager->createAdminAsset( 'utility-functions.js', array( 'jquery' ), true );

		$assetManager->setLocalizedDataPrefix( 'FMEPAR' );

		// Set localized data with nonce for AJAX security
		$assetManager->setLocalizedData(
			'admin',
			array(
				'nonce' => wp_create_nonce( 'fme_par_admin_actions' ),
			)
		);

		$assetManager->registerAssets();
		$assetManager->enqueueAdminAssets();

		wp_enqueue_media();
	}

	/**
	 * Enqueues required frontend scripts and styles.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function onEnqueueScripts() {
		$assetManager = new \FME_PAR\Core\AssetManager();

		$assetManager->createFrontendAsset( 'front.css' );
		// ajax-utils should load before front.js (front.js uses SharedAjaxUtils)
		$assetManager->createFrontendAsset( 'ajax-utils.js', array( 'jquery' ), true );
		$assetManager->createFrontendAsset( 'front.js', array( 'jquery', 'wp-blocks', 'wp-data', 'wp-i18n' ), true );

		$assetManager->createExternalFrontendAsset(
			'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js',
			'datatables',
			array( 'jquery' ),
			'1.13.8',
			true
		);

		$assetManager->createExternalFrontendAsset(
			'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css',
			'datatables-css',
			array(),
			'1.13.8'
		);

		$assetManager->setLocalizedDataPrefix( 'FMEPAR' );
		$assetManager->setLocalizedData( 'frontend', array(
		'nonce' => wp_create_nonce( 'fme_par_frontend_actions' ),
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		) );
		$assetManager->registerAssets();
		$assetManager->enqueueFrontendAssets();

		// Cart & Checkout: print button design CSS in footer so it loads after theme (fixes overrides).
		if ( function_exists( 'is_cart' ) && function_exists( 'is_checkout' ) && ( is_cart() || is_checkout() ) ) {
			add_action( 'wp_footer', array( __CLASS__, 'printCartCheckoutButtonStyles' ), 999 );
		}
	}

	/**
	 * Prints CSS for Cart & Checkout points block buttons (Redeem / Apply / Remove).
	 * Uses only background color, text color, and border radius from settings.
	 *
	 * @since 1.0.0
	 */
	public static function printCartCheckoutButtonStyles() {
		$bg     = SettingsHelper::getMessage( 'cart_checkout_button_background_color', '#0f172a' );
		$text   = SettingsHelper::getMessage( 'cart_checkout_button_text_color', '#ffffff' );
		$radius = SettingsHelper::getMessage( 'cart_checkout_button_border_radius', '6px' );

		$radius = sanitize_text_field( $radius );
		if ( '' === $radius ) {
			$radius = '6px';
		}

		// Make Classes more specific to avoid theme overrides, and use !important as a last resort.

		$selector = '.fme-par-cart-points-block .fme-par-redeem-form .fme-par-redeem-btn, .fme-par-checkout-points-block .fme-par-redeem-form .fme-par-redeem-btn';
		$css     = sprintf(
			'%1$s{background-color:%2$s !important;color:%3$s !important;border-radius:%4$s !important;}',
			$selector,
			esc_attr( $bg ),
			esc_attr( $text ),
			esc_attr( $radius )
		);

		echo '<style id="fme-par-cart-checkout-button-styles">' . esc_html( $css ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
