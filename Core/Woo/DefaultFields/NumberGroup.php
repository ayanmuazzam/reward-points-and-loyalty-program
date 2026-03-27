<?php
namespace FME_PAR\Core\Woo\DefaultFields;

class NumberGroup extends \FME_PAR\Core\Woo\IWooField {

	public function renderField( $section_key, $field_key, $field ) {
		$html = '';
		$numbers = isset( $field['numbers'] ) ? $field['numbers'] : array( $field );
		foreach ( $numbers as $index => $num ) {
			$min_value = isset( $num['min'] ) ? $num['min'] : 1;
			$min = 'min="' . esc_attr( $min_value ) . '"';
			$max = isset( $num['max'] ) ? 'max="' . esc_attr( $num['max'] ) . '"' : '';
			$id = esc_attr( $section_key . '_' . $field_key . '_' . $index );
			$html .= '<label for="' . $id . '" style="vertical-align: sub; margin: 5px 5px; display: block">' . esc_html( $num['label'] ?? '' ) . '</label>';
			$html .= '<input 
                        type="number" 
                        ' . $min . ' 
                        ' . $max . '
                        id="' . $id . '" 
                        name="' . esc_attr( $section_key . '[' . $field_key . '][' . $index . ']' ) . '" 
                        value="' . esc_attr( $field['value'][ $index ]['value'] ?? '' ) . '" ';
			$html .= '/> ';
		}
		return $html;
	}
}
