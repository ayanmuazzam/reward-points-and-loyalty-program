<?php
namespace FME_PAR\Core\Woo\DefaultFields;

class Textarea extends \FME_PAR\Core\Woo\IWooField {

	public function renderField( $section_key, $field_key, $field ) {
		$html = '<textarea 
                    id="' . esc_attr( $section_key . '_' . $field_key ) . '"
                    name="' . esc_attr( $section_key . '[' . $field_key . ']' ) . '"
                    class="large-text' . ( isset( $field['classes'] ) ? ' ' . esc_attr( $field['classes'] ) : '' ) . '">' . esc_textarea( isset( $field['value'] ) ? $field['value'] : '' ) . '</textarea>';
		return $html;
	}
}
