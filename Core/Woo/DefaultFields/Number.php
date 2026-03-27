<?php

namespace FME_PAR\Core\Woo\DefaultFields;

class Number extends \FME_PAR\Core\Woo\IWooField {

	public function renderField( $section_key, $field_key, $field ) {
		$min   = isset( $field['min'] ) ? ' min="' . esc_attr( $field['min'] ) . '"' : '';
		$max   = isset( $field['max'] ) ? ' max="' . esc_attr( $field['max'] ) . '"' : '';
		$step  = isset( $field['step'] ) ? ' step="' . esc_attr( $field['step'] ) . '"' : '';
		$html  = '<input type="number"';
		$html .= $min;
		$html .= $max;
		$html .= $step;
		$html .= ' id="' . esc_attr( $section_key . '_' . $field_key ) . '"';
		$html .= ' name="' . esc_attr( $section_key . '[' . $field_key . ']' ) . '"';
		$html .= ' value="' . esc_attr( $field['value'] ?? '' ) . '"';
		$html .= '/>';
		return $html;
	}
}
