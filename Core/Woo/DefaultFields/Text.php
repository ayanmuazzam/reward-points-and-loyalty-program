<?php
namespace FME_PAR\Core\Woo\DefaultFields;

class Text extends \FME_PAR\Core\Woo\IWooField {

	public function renderField( $section_key, $field_key, $field ) {
		$html = '<input type="text" 
                    id="' . esc_attr( $section_key . '_' . $field_key ) . '"
                    name="' . esc_attr( $section_key . '[' . $field_key . ']' ) . '"
                    value="' . esc_attr( isset( $field['value'] ) ? $field['value'] : '' ) . '"
                    class="regular-text' . ( isset( $field['classes'] ) ? ' ' . esc_attr( $field['classes'] ) : '' ) . '">';
		return $html;
	}
}
