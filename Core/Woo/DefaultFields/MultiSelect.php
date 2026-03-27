<?php

namespace FME_PAR\Core\Woo\DefaultFields;

class MultiSelect extends \FME_PAR\Core\Woo\IWooField {

	public function renderField( $section_key, $field_key, $field ) {
		$field_id = esc_attr( $section_key . '_' . $field_key );
		$field_name = esc_attr( $section_key . '[' . $field_key . '][]' );

		// Check if this is an AJAX-based field
		if ( isset( $field['ajaxbased'] ) && $field['ajaxbased'] ) {
			return $this->renderAjaxBasedField( $field_id, $field_name, $field );
		} else {
			return $this->renderStaticField( $field_id, $field_name, $field );
		}
	}

	/**
	 * Render static multi-select field (original functionality)
	 */
	private function renderStaticField( $field_id, $field_name, $field ) {
		$html = '<select id="' . $field_id . '" name="' . $field_name . '" multiple>';

		if ( isset( $field['options'] ) ) {
			foreach ( $field['options'] as $optionID => $optionName ) {
				$selected = '';
				if ( isset( $field['value'] ) && in_array( $optionID, $field['value'] ) ) {
					$selected = 'selected';
				}
				$html .= '<option value="' . esc_attr( $optionID ) . '" ' . $selected . '>' . esc_html( $optionName ) . '</option>';
			}
		}

		$html .= '</select>';
		return $html;
	}

	/**
	 * Render AJAX-based multi-select field with Select2
	 */
	private function renderAjaxBasedField( $field_id, $field_name, $field ) {
		$html = '<select id="' . $field_id . '" name="' . $field_name . '" class="ajax-select2" multiple>';

		// Pre-populate selected options
		if ( isset( $field['value'] ) && ! empty( $field['value'] ) ) {
			foreach ( $field['value'] as $item ) {
				if ( isset( $item['value'] ) ) {
					$option_id = $item['value'];
					$option_label = $this->getOptionLabel( $option_id, $field );
					if ( $option_label ) {
						$html .= '<option value="' . esc_attr( $option_id ) . '" selected="selected">' . esc_html( $option_label ) . '</option>';
					}
				}
			}
		}

		$html .= '</select>';

		// Add the JavaScript for Select2 initialization
		$html .= $this->generateSelect2Script( $field_id, $field );

		return $html;
	}

	/**
	 * Get option label based on data type
	 */
	private function getOptionLabel( $option_id, $field ) {
		$data_type = isset( $field['data_type'] ) ? $field['data_type'] : 'products';

		switch ( $data_type ) {
			case 'products':
				$product = wc_get_product( $option_id );
				if ( $product ) {
					return sprintf( '#%d - %s', $option_id, $product->get_name() );
				}
				break;

			case 'orders':
				$order = wc_get_order( $option_id );
				if ( $order ) {
					/*
					 * translators: %1$d: order number, %2$s: billing full name
					 */
					return sprintf(
						/* translators: %1$d: order number, %2$s: billing full name */
						__( 'Order #%1$d – %2$s', 'reward-points-and-loyalty-program' ),
						$order->get_order_number(),
						$order->get_formatted_billing_full_name()
					);
				}
				break;

			case 'categories':
				$term = get_term( $option_id, 'product_cat' );
				if ( $term && ! is_wp_error( $term ) ) {
					return $term->name;
				}
				break;

			// Add more data types as needed
			default:
				// Generic fallback
				return $option_id;
		}

		return false;
	}

	/**
	 * Generate Select2 initialization script
	 */
	private function generateSelect2Script( $field_id, $field ) {
		$action = isset( $field['action'] ) ? $field['action'] : 'fme_par_get_data';
		$data_type = isset( $field['data_type'] ) ? $field['data_type'] : 'products';
		$placeholder = isset( $field['placeholder'] ) ? $field['placeholder'] : 'Type to search...';

		$script = '
		<script type="text/javascript">
		jQuery(document).ready(function($) {
			$("#' . $field_id . '").select2({
				ajax: {
					url: ajaxurl || (typeof FMEBAQC_localizedData !== "undefined" ? FMEBAQC_localizedData.ajaxUrl : ""),
					dataType: "json",
					delay: 250,
					data: function (params) {
						return {
							action: "' . esc_js( $action ) . '",
							term: params.term,
							page: params.page || 1,
							data_type: "' . esc_js( $data_type ) . '",
						};
					},
					processResults: function (response) {
						if (response.success) {
							return { 
								results: response.data.results || response.data,
								pagination: response.data.pagination || false
							};
						} else {
							return { results: [] };
						}
					},
					cache: true
				},
				minimumInputLength: 2,
				placeholder: "' . esc_js( $placeholder ) . '",
				allowClear: true,
				width: "100%"
			});
		});
		</script>';

		return $script;
	}
}
