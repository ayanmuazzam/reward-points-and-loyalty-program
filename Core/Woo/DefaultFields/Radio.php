<?php

namespace FME_PAR\Core\Woo\DefaultFields;

class Radio extends \FME_PAR\Core\Woo\IWooField {

	public function renderField( $section_key, $field_key, $field ) {
		$html = '<fieldset>';
		if ( isset( $field['options'] ) ) {
			foreach ( $field['options'] as $key => $option ) {
				$html .= '<label><input type="radio" 
							id="' . esc_attr( $section_key . '_' . $field_key . '_' . $option ) . '"
							name="' . esc_attr( $section_key . '[' . $field_key . ']' ) . '"
							value="' . esc_attr( strtok( $key, ' ' ) ) . '" ' .
					checked( $field['value'], strtok( $key, ' ' ), false ) . '>' .
					esc_html( $option ) . '</label>  ';
			}
		}
				$html .= '</fieldset>';
		return $html;
	}
}
