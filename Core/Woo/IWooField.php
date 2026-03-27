<?php
namespace FME_PAR\Core\Woo;

/**
 * Interface for handling WooCommerce field rendering
 */
abstract class IWooField {

	/**
	 * Renders a complete field row including label and field content
	 *
	 * @param string $section_key The section identifier where the field belongs
	 * @param string $field_key   The unique identifier for the field
	 * @param array  $field       The field configuration array
	 * @return void
	 */
	public function renderFieldRow( $section_key, $field_key, $field ) {

		if ( ! isset( $field['custom_style'] ) ) {
			$html  = '<tr valign="top" id="' . esc_attr( $section_key . '_' . $field_key ) . '_row">';
			$html .= '<th scope="row">';
			if ( isset( $field['label'] ) && 'group_field' !== $field['type'] ) {
				$html .= '<label for="' . esc_attr( $section_key . '_' . $field_key ) . '">' . esc_html( $field['label'] ) . '</label>';
			}
			if ( ! empty( $field['tooltip'] ) && 'group_field' !== $field['type'] ) {
				$html .= '<span class="woocommerce-help-tip" data-tip="' . esc_attr( $field['tooltip'] ) . '"></span>';
			}
			$html .= '</th>';
			$html .= '<td>';
			$html .= '<div class="field-wrapper field-wrapper-' . esc_attr( $field['type'] ) . '"' . ( 'checkbox' === $field['type'] ? ' style="display:flex; align-items:center;"' : '' ) . '>';
			$html .= $this->renderField( $section_key, $field_key, $field );

			if ( ! empty( $field['description'] ) ) {
				$html .= '<p class="description"' . ( 'checkbox' === $field['type'] ? ' style="margin: 0px"' : '' ) . '>' . esc_html( $field['description'] ) . '</p>';
			}
			$html .= '</div>';
			$html .= '</td></tr>';
			return $html;
		}
	}

	public function renderCustomField( $section_key, $field_key, $field ) {

		if ( array_key_exists( 'custom_style', $field ) && true === $field['custom_style'] ) {
			$html = '<h2><label for="' . esc_attr( $section_key . '_' . $field_key ) . '">' . esc_html( $field['label'] ) . '</label></h2>';
			$html .= $this->renderField( $section_key, $field_key, $field );
			return $html;
		}
	}

	/**
	 * Renders only the field input element
	 *
	 * @param string $section_key The section identifier where the field belongs
	 * @param string $field_key   The unique identifier for the field
	 * @param array  $field       The field configuration array
	 * @return void
	 */
	abstract public function renderField( $section_key, $field_key, $field );
}
