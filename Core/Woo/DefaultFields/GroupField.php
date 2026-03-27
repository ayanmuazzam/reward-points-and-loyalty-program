<?php
namespace FME_PAR\Core\Woo\DefaultFields;

class GroupField extends \FME_PAR\Core\Woo\IWooField {

	public function renderField( $section_key, $field_key, $field ) {
		$html  = '<tr valign="top" id="' . esc_attr( $section_key . '_' . $field_key ) . '_row">';
		$html .= '<th scope="row" class="titledesc">';

		// Group Label
		if ( isset( $field['label'] ) ) {
			$html .= '<label>' . esc_html( $field['label'] ) . '</label>';
		}

		// Group Tooltip
		if ( ! empty( $field['tooltip'] ) ) {
			$html .= '<span class="woocommerce-help-tip" data-tip="' . esc_attr( $field['tooltip'] ) . '"></span>';
		}

		$html .= '</th><td class="forminp forminp-group">';

		// Description
		if ( ! empty( $field['description'] ) ) {
			$html .= '<p class="description">' . esc_html( $field['description'] ) . '</p>';
		}

		// Group fields
		if ( ! empty( $field['fields'] ) && is_array( $field['fields'] ) ) {
			$html .= '<table class="form-table group-fields"><tbody>';

			foreach ( $field['fields'] as $child_field_key => $child_field ) {
				$field_type = $child_field['type'] ?? '';
				$class_name = $this->getFieldClassName( $field_type );
				$full_class_name = __NAMESPACE__ . '\\' . $class_name;

				$nested_field_key = $field_key . '_' . $child_field_key;

				if ( class_exists( $full_class_name ) ) {
					$field_instance = new $full_class_name();

					$html .= '<tr valign="top" class="group-field-row">';
					$html .= '<th scope="row" class="titledesc">';

					// Label
					if ( ! in_array( $field_type, array( 'button', 'button_group' ) ) && isset( $child_field['label'] ) ) {
						$html .= '<label for="' . esc_attr( $section_key . '_' . $nested_field_key ) . '">' . esc_html( $child_field['label'] ) . '</label>';
					}

					// Tooltip
					if ( ! empty( $child_field['tooltip'] ) ) {
						$html .= '<span class="woocommerce-help-tip" data-tip="' . esc_attr( $child_field['tooltip'] ) . '"></span>';
					}

					$html .= '</th><td class="forminp forminp-' . esc_attr( $field_type ) . '">';

					// Actual field HTML
					$html .= '<div class="field-wrapper">';
					$html .= $field_instance->renderField( $section_key, $nested_field_key, $child_field );

					// Description
					if ( ! empty( $child_field['description'] ) && ! in_array( $field_type, array( 'button', 'button_group' ) ) ) {
						$html .= '<p class="description">' . esc_html( $child_field['description'] ) . '</p>';
					}

					$html .= '</div>';
					$html .= '</td></tr>';
				} else {
					// Unknown field type fallback
					$html .= '<tr><td colspan="2"><p class="description">Unknown field type: ' . esc_html( $field_type ) . '</p></td></tr>';
				}
			}

			$html .= '</tbody></table>';
		}

		$html .= '</td></tr>';

		return $html;
	}

	/**
	 * Converts snake_case type name to PascalCase class name
	 */
	private function getFieldClassName( $field_type ) {
		$parts = explode( '_', $field_type );
		return implode( '', array_map( 'ucfirst', array_map( 'strtolower', $parts ) ) );
	}
}
