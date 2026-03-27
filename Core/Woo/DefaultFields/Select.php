<?php
namespace FME_PAR\Core\Woo\DefaultFields;

class Select extends \FME_PAR\Core\Woo\IWooField {

	public function renderField( $section_key, $field_key, $field ) {
		$html = '<select 
                    id="' . esc_attr( $section_key . '_' . $field_key ) . '"
					' . ( ! isset( $field['settings_saved'] ) || false !== $field['settings_saved'] ? 'name="' . esc_attr( $section_key . '[' . $field_key . ']' ) . '"' : '' ) . '
                    ' . ( isset( $field['classes'] ) ? 'class="' . esc_attr( $field['classes'] ) . '"' : '' ) . '>';
		if ( isset( $field['options'] ) ) {
			foreach ( $field['options'] as $key => $option ) {
				$html .= '<option value="' . esc_attr( $key ) . '" ' .
					selected( $field['value'], $key, false ) . '>' .
					esc_html( $option ) . '</option>';
			}
		}
		if ( isset( $field['ajaxbased'] ) && $field['ajaxbased'] && isset( $field['data_type'] ) && ! empty( $field['data_type'] ) ) {
			if ( 'products' === $field['data_type'] && ! empty( $field['value'] ) && is_numeric( $field['value'] ) ) {
				$html .= '<option value="' . esc_attr( $field['value'] ) . '" selected="selected">' . esc_html( get_the_title( $field['value'] ) ) . '</option>';
			} elseif ( 'orders' === $field['data_type'] && ! empty( $field['value'] ) && is_numeric( $field['value'] ) ) {
				$html .= '<option value="' . esc_attr( $field['value'] ) . '" selected="selected">' . esc_html( '#' . $field['value'] ) . '</option>';
			}
		}
		$html .= '</select>';
		return $html;
	}
}
