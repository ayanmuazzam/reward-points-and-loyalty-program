<?php
namespace FME_PAR\Utils;

use FME_PAR\Models\ProductRecommendations;
use FME_PAR\Utils\ProductProvider;
/**
 * Shared Utilities
 *
 * Provides shared utility functions for various components
 *
 * @package FME_PAR
 * @subpackage Utils
 * @since 1.0.0
 */
class SharedUtils {

	/**
	 * Product Recommendations Model
	 *
	 * @var ProductRecommendations
	 */
	private $productRecommendationsModel;

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->productRecommendationsModel = ProductRecommendations::boot();
	}
	
	/**
	 * Detect user country from IP (basic implementation)
	 */
	public static function detectUserCountry(): string {
		if ( class_exists( 'WC_Geolocation' ) ) {
			$location = \WC_Geolocation::geolocate_ip();
			return $location['country'] ?? 'Unknown';
		}

		return isset( $_SERVER['HTTP_CF_IPCOUNTRY'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_IPCOUNTRY'] ) ) : 'Unknown';
	}

	/**
	 * Detect current month
	 */
	public static function detectCurrentMonth(): string {
		return gmdate( 'F' );
	}

	/**
	 * Get user's purchase history - returns category names from recent orders
	 *
	 * @return array Array of unique category names
	 */
	public static function getUserPurchaseHistory( $userId = 0, $limit = 5 ): array {

		$userId = $userId ?? get_current_user_id();
		$limit = $limit ?? 5;

		if ( ! function_exists( 'wc_get_orders' ) ) {
			return array();
		}

		if ( ! $userId ) {
			return array();
		}

		// Get recent orders
		$orders = wc_get_orders(
			array(
				'customer_id' => $userId,
				'limit' => $limit,
				'orderby' => 'date',
				'order' => 'DESC',
				'status' => 'any',
			)
		);

		$categories = array();

		foreach ( $orders as $order ) {
			foreach ( $order->get_items() as $item ) {
				$product = $item->get_product();
				if ( ! $product ) {
					continue;
				}

				// Get product categories
				$terms = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'names' ) );
				if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
					$categories = array_merge( $categories, $terms );
				}
			}
		}

		return array_values( array_unique( $categories ) );
	}

	/**
	 * Get categories from user's cart items
	 *
	 * @return array Array of category names
	 */
	public static function getUserCartCategories(): array {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return array();
		}

		$categories = array();
		$cart = WC()->cart->get_cart();

		foreach ( $cart as $cart_item ) {
			$product = $cart_item['data'];
			if ( ! $product ) {
				continue;
			}

			// Get product categories
			$productCategories = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'names' ) );
			if ( ! is_wp_error( $productCategories ) && ! empty( $productCategories ) ) {
				$categories = array_merge( $categories, $productCategories );
			}
		}

		return array_values( array_unique( $categories ) );
	}

	/**
	 * Get user's cart items - returns product names/titles
	 *
	 * @return array Array of product names in cart
	 */
	public static function getUserCartItems(): array {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return array();
		}

		$cartItems = array();
		$cart = WC()->cart->get_cart();

		foreach ( $cart as $cart_item ) {
			$product = $cart_item['data'];
			if ( $product ) {
				$cartItems[] = $product->get_name();
			}
		}

		return $cartItems;
	}

	/**
	 * Get current page placement
	 *
	 * @return string Current page placement identifier
	 */
	public static function get_current_placement() {
		if ( is_front_page() || is_home() ) {
			return array(
				'placement' => 'home_page',
				'hook' => 'loop_start',
			);
		}

		if ( is_product() ) {
			return array(
				'placement' => 'product_page',
				'hook' => 'woocommerce_after_single_product_summary',
			);
		}

		if ( is_cart() ) {
			// Check if cart block exists on the page
			$hook = has_block('woocommerce/cart') ? 'fme_par_after_woocommerce/cart' : 'woocommerce_cart_collaterals';
			return array(
				'placement' => 'cart_page',
				'hook' => $hook,
			);
		}

		if ( is_checkout() && ! is_wc_endpoint_url( 'order-received' ) ) {
			// Check if checkout block exists on the page
			$hook = has_block('woocommerce/checkout') ? 'fme_par_after_woocommerce/checkout' : 'woocommerce_after_checkout_form';
			return array(
				'placement' => 'checkout_page',
				'hook' => $hook,
			);
		}

		if ( is_wc_endpoint_url( 'order-received' ) ) {
			return array(
				'placement' => 'thank_you_page',
				'hook' => 'woocommerce_thankyou',
			);
		}

		return '';
	}
}
