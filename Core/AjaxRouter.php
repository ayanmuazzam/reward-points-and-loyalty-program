<?php
/**
 * AjaxRouter Class
 *
 * @package FME_PAR\Core
 */
namespace FME_PAR\Core;

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * Class AjaxRouter
 *
 * Handles routing of AJAX requests to appropriate callbacks.
 *
 * @since 1.0.0
 */
class AjaxRouter {
	/**
	 * Array of registered admin AJAX actions
	 *
	 * @var array
	 */
	private $adminActions = array();

	/**
	 * Array of registered frontend AJAX actions
	 *
	 * @var array
	 */
	private $frontActions = array();

	/**
	 * Register an admin AJAX route
	 *
	 * @param string $action The AJAX action name
	 * @param string $class The class name to handle the request
	 * @param string $method The method name to call
	 * @return void
	 */
	public function registerAdminRoute( $action, $class, $method ) {
		$this->adminActions[ $action ] = array(
			'class' => $class,
			'method' => $method,
		);
	}

	/**
	 * Register a frontend AJAX route
	 *
	 * @param string $action The AJAX action name
	 * @param string $class The class name to handle the request
	 * @param string $method The method name to call
	 * @return void
	 */
	public function registerRoute( $action, $class, $method ) {
		$this->frontActions[ $action ] = array(
			'class' => $class,
			'method' => $method,
		);
	}

	/**
	 * Initialize AJAX hooks
	 *
	 * @return void
	 */
	public function init() {
		foreach ( $this->adminActions as $action => $handler ) {
			add_action( 'wp_ajax_' . $action, array( $this, 'handleAdminAjaxRequest' ) );
		}

		foreach ( $this->frontActions as $action => $handler ) {
			add_action( 'wp_ajax_' . $action, array( $this, 'handleFrontAjaxRequest' ) );
			add_action( 'wp_ajax_nopriv_' . $action, array( $this, 'handleFrontAjaxRequest' ) );
		}
	}

	/**
	 * Handle admin AJAX requests
	 *
	 * @return void
	 */
	public function handleAdminAjaxRequest() {
		$action = isset($_REQUEST['action']) ? sanitize_text_field($_REQUEST['action']) : ''; // phpcs:ignore

		if ( isset( $this->adminActions[ $action ] ) ) {
			$class = $this->adminActions[ $action ]['class'];
			$method = $this->adminActions[ $action ]['method'];

			if ( method_exists( $class, $method ) ) {
				// Check if the class has an init method (singleton pattern)
				if ( method_exists( $class, 'init' ) ) {
					$instance = $class::init();
				} else {
					$instance = new $class();
				}
				$instance->$method($_REQUEST); // phpcs:ignore
			}
		}
		wp_die();
	}

	/**
	 * Handle frontend AJAX requests
	 *
	 * @return void
	 */
	public function handleFrontAjaxRequest() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$action = isset( $_REQUEST['action'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $this->frontActions[ $action ] ) ) {
			$class = $this->frontActions[ $action ]['class'];
			$method = $this->frontActions[ $action ]['method'];
			if ( method_exists( $class, $method ) ) {
				// Check if the class has an init method (singleton pattern)
				if ( method_exists( $class, 'init' ) ) {
					$instance = $class::init();
				} else {
					$instance = new $class();
				}
				$instance->$method( $_REQUEST );
			}
		}
		wp_die();
			// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}
}
