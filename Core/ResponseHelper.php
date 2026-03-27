<?php
namespace FME_PAR\Core;

/**
 * Class ResponseHelper
 *
 * Centralizes AJAX response patterns and error handling
 * Eliminates redundancy across different AJAX methods
 *
 * @package FME_PAR
 * @subpackage Core
 * @since 1.0.0
 */
class ResponseHelper {

	/**
	 * Send standardized success response
	 *
	 * @param string $message Success message
	 * @param array  $data Additional data to include
	 * @return void (calls wp_send_json_success and exits)
	 */
	public static function sendSuccess( $message, $data = array() ) {
		$response = array_merge( array( 'message' => $message ), $data );
		wp_send_json_success( $response );
	}

	/**
	 * Send standardized error response
	 *
	 * @param string $message Error message
	 * @param array  $data Additional data to include
	 * @return void (calls wp_send_json_error and exits)
	 */
	public static function sendError( $message, $data = array() ) {
		$response = array_merge( array( 'message' => $message ), $data );
		wp_send_json_error( $response );
	}

	/**
	 * Check user capabilities with standardized error response
	 *
	 * @param string|array $capability Capability to check
	 * @param string       $action_name Action name for error message
	 * @return bool True if user has capability, sends error and exits if not
	 */
	public static function checkCapability( $capability, $action_name = 'perform this action' ) {
		if ( ! current_user_can( $capability ) ) {
			self::sendError(
				sprintf(
				/* translators: %s: action name */
					__( 'You do not have sufficient permissions to %s.', 'reward-points-and-loyalty-program' ),
					$action_name
				)
			);
		}
		return true;
	}

	/**
	 * Validate required parameter with standardized error response
	 *
	 * @param mixed  $value Parameter value
	 * @param string $param_name Parameter name for error message
	 * @return bool True if valid, sends error and exits if not
	 */
	public static function validateRequired( $value, $param_name ) {
		if ( empty( $value ) ) {
			self::sendError(
				sprintf(
				/* translators: %s: parameter name */
					__( 'Invalid %s.', 'reward-points-and-loyalty-program' ),
					$param_name
				)
			);
		}
		return true;
	}

	/**
	 * Validate nonce with standardized error response
	 *
	 * @param string $nonce Nonce value
	 * @param string $action Nonce action
	 * @return bool True if valid, sends error and exits if not
	 */
	public static function validateNonce( $nonceKey, $action ) {
		$nonce = isset( $_REQUEST[ $nonceKey ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ $nonceKey ] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, $action ) ) {
			self::sendError( __( 'Security check failed. Please refresh the page and try again.', 'reward-points-and-loyalty-program' ) );
		}
		return true;
	}

	/**
	 * Handle bulk operation results with standardized messaging
	 *
	 * @param array  $results Results array with 'success', 'errors', 'skipped' counts
	 * @param string $operation_name Operation name (e.g., 'Barcode generation')
	 * @param string $item_type Item type (e.g., 'product', 'order')
	 * @return void (calls wp_send_json_success and exits)
	 */
	public static function sendBulkResults( $results, $operation_name, $item_type = 'item' ) {
		// Prepare success message
		$message = sprintf(
			/* translators: 1: operation name, 2: success count, 3: error count, 4: skipped count */
			__( '%1$s completed! Success: %2$d, Errors: %3$d, Skipped: %4$d', 'reward-points-and-loyalty-program' ),
			$operation_name,
			$results['success'],
			$results['errors'],
			$results['skipped']
		);

		$response = array(
			'message' => $message,
			'results' => $results,
		);

		if ( $results['errors'] > 0 ) {
			$response['warning'] = sprintf(
				/* translators: %s: item type plural */
				__( 'Some %s could not be processed. Check the error log for details.', 'reward-points-and-loyalty-program' ),
				$item_type . 's'
			);
			if ( ! empty( $results['messages'] ) ) {
				$response['error_messages'] = $results['messages'];
			}
		}

		wp_send_json_success( $response );
	}

	/**
	 * Handle search results with custom HTML response
	 *
	 * @param string $html HTML content to return
	 * @param string $search_term Search term
	 * @param string $item_type Item type (e.g., 'product', 'order')
	 * @return void (calls wp_send_json_success or wp_send_json_error and exits)
	 */
	public static function sendSearchResultsHtml( $html, $search_term, $item_type = 'item' ) {
		if ( ! empty( $html ) ) {
			self::sendSuccess(
				sprintf(
					/* translators: 1: item type, 2: search term */
					__( 'Results for %1$s: %2$s', 'reward-points-and-loyalty-program' ),
					$item_type,
					$search_term
				),
				array(
					$item_type   => $html,
					'search_term' => $search_term,
				)
			);
		} else {
			self::sendError(
				sprintf(
					/* translators: 1: item type, 2: search term */
					__( 'No %1$ss found with barcode: %2$s', 'reward-points-and-loyalty-program' ),
					$item_type,
					$search_term
				),
				array(
					'search_term' => $search_term,
					'item_type'   => $item_type,
				)
			);
		}
	}

	/**
	 * Handle exceptions with standardized error logging and response
	 *
	 * @param \Exception $e Exception object
	 * @param string     $operation_name Operation name for error message
	 * @param string     $log_context Context for error logging
	 * @return void (calls wp_send_json_error and exits)
	 */
	public static function handleException( $e, $operation_name, $log_context = '' ) {
		$log_message = $operation_name . ' error';
		if ( ! empty( $log_context ) ) {
			$log_message .= " ({$log_context})";
		}
		$log_message .= ': ' . $e->getMessage();

		wc_get_logger()->error( $log_message, array( 'source' => 'fme-baqc' ) );

		self::sendError(
			sprintf(
			/* translators: %s: operation name */
				__( 'An error occurred while %s. Please check the error log.', 'reward-points-and-loyalty-program' ),
				strtolower( $operation_name )
			)
		);
	}

	/**
	 * Validate nonce and get sanitized request data
	 *
	 * @param array  $requestedData Array of keys and their sanitize types
	 * @param string $nonceKey Nonce parameter key
	 * @param string $nonceAction Nonce action
	 * @return array Sanitized data array
	 */
	public static function getValidatedRequestData( $requestedData, $nonceKey = '', $nonceAction = '', $nested_key = '' ) {
		$nonce = isset( $_REQUEST[ $nonceKey ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ $nonceKey ] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, $nonceAction ) && ! empty( $nonceKey ) && ! empty( $nonceAction ) ) {
			self::sendError( __( 'Security check failed. Please refresh the page and try again.', 'reward-points-and-loyalty-program' ) );
		}

		$sanitizedData = array();
		foreach ( $requestedData as $key => $type ) {
			$value = isset( $_REQUEST[ $key ] ) ? wc_clean( sanitize_text_field( wp_unslash( $_REQUEST[ $key ] ) ) ) : '';

			switch ( $type ) {
				case 'int':
					$sanitizedData[ $key ] = absint( $value );
					break;
				case 'text':
					$sanitizedData[ $key ] = sanitize_text_field( wp_unslash( $value ) );
					break;
				case 'email':
					$sanitizedData[ $key ] = sanitize_email( $value );
					break;
				case 'url':
					$sanitizedData[ $key ] = esc_url_raw( $value );
					break;
				case 'bool':
					$sanitizedData[ $key ] = filter_var( $value, FILTER_VALIDATE_BOOLEAN );
					break;
				case 'array':
					$sanitizedData[ $key ] = is_array( $value ) ? array_map( 'sanitize_text_field', wp_unslash( $value ) ) : array();
					break;
				case 'float':
					$sanitizedData[ $key ] = floatval( $value );
					break;
				case 'nested':
					$sanitizedData[ $key ] = is_array( $_REQUEST[ $key ] ) && isset( $_REQUEST[ $key ][ $nested_key ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ $key ][ $nested_key ] ) ) : '';
					break;
				default:
					$sanitizedData[ $key ] = sanitize_text_field( wp_unslash( $value ) );
			}
		}

		return $sanitizedData;
	}

	/**
	 * Validate and get search term from request
	 *
	 * @param string $param_name Parameter name (default: 'id')
	 * @return string Sanitized search term (sends error and exits if empty)
	 */
	public static function getSearchTerm( $param_name = 'id' ) {
		$search_term = self::getValidatedRequestData(
			array( $param_name => 'text' )
		);

		if ( empty( $search_term[ $param_name ] ) ) {
			self::sendError( __( 'Please enter a valid search term to search.', 'reward-points-and-loyalty-program' ) );
		}

		return $search_term[ $param_name ];
	}

	/**
	 * Send response for single item generation/regeneration
	 *
	 * @param bool|mixed $result Operation result
	 * @param string     $item_type Item type (e.g., 'product', 'order')
	 * @param int        $item_id Item ID
	 * @param string     $operation Operation name (e.g., 'generated', 'regenerated')
	 * @return void (calls wp_send_json_success or wp_send_json_error and exits)
	 */
	public static function sendSingleItemResult( $result, $item_type, $item_id, $operation = 'generated', $errorMessage = '' ) {
		if ( false !== $result && ! empty( $result ) ) {
			self::sendSuccess(
				sprintf(
				/* translators: 1: item type, 2: operation (generated/regenerated) */
					__( '%1$s barcode %2$s successfully!', 'reward-points-and-loyalty-program' ),
					ucfirst( $item_type ),
					$operation
				),
				array(
					$item_type . '_id' => $item_id,
				)
			);
		} else {
			$error_msg = ! empty( $errorMessage ) ? $errorMessage : sprintf(
				/* translators: 1: item type, 2: operation (generated/regenerated) */
				__( 'Failed to %2$s %1$s barcode. Empty or invalid data.', 'reward-points-and-loyalty-program' ),
				$item_type,
				$operation
			);
			self::sendError(
				$error_msg,
				array(
					$item_type . '_id' => $item_id,
				)
			);
		}
	}
}
