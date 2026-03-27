<?php
namespace FME_PAR\Core\Woo\DefaultFields;

class Color extends \FME_PAR\Core\Woo\IWooField {

	public function renderField( $section_key, $field_key, $field ) {
		$html = '<input type="color" 
                    id="' . esc_attr( $section_key . '_' . $field_key ) . '"
                    name="' . esc_attr( $section_key . '[' . $field_key . ']' ) . '"
                    value="' . esc_attr( isset( $field['value'] ) ? $field['value'] : '' ) . '"
                    ' . ( isset( $field['classes'] ) ? 'class="' . esc_attr( $field['classes'] ) . '"' : '' ) . '>';
		return $html;
	}
}
