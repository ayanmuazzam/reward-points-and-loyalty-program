<?php
namespace FME_PAR\Core\Woo\DefaultFields;

class Checkbox extends \FME_PAR\Core\Woo\IWooField {

	public function renderField( $section_key, $field_key, $field ) {
		$html = '<input type="checkbox"  
								id="' . esc_attr( $section_key . '_' . $field_key ) . '" 
								name="' . esc_attr( $section_key . '[' . $field_key . ']' ) . '" 
								' . checked( $this->normalizeBoolean( isset( $field['value'] ) ? $field['value'] : false ), true, false ) . ' 
								' . ( isset( $field['classes'] ) ? 'class="' . esc_attr( $field['classes'] ) . '"' : '' ) . '>';
							$html .= '<input type="hidden"  
								id="' . esc_attr( $section_key . '_' . $field_key ) . '_hidden"  
								name="' . esc_attr( $section_key . '[' . $field_key . ']' ) . '"  
								value="' . ( $this->normalizeBoolean( isset( $field['value'] ) ? $field['value'] : false ) ? '1' : '0' ) . '">';

							$html .= '<script>
								jQuery(document).ready(function($) {
									$("#' . esc_attr( $section_key . '_' . $field_key ) . '").on("change", function() {
										var hiddenField = $("#' . esc_attr( $section_key . '_' . $field_key ) . '_hidden");
										if($(this).is(":checked")) {
											hiddenField.val("on");
										} else {
											hiddenField.val("off");
										}
									});
								});
							</script>';

		return $html;
	}

	private function normalizeBoolean( $value ) {
		if ( empty( $value ) ) {
			return false;
		}
		if ( is_bool( $value ) ) {
			return $value;
		}
		return in_array( strtolower( $value ), array( '1', 'true', 'on', 'yes' ), true );
	}
}
