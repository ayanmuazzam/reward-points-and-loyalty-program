<?php
namespace FME_PAR\Core\Woo\DefaultFields;

class Button extends \FME_PAR\Core\Woo\IWooField {

	public function renderField( $section_key, $field_key, $field ) {
		$disabled = ( isset( $field['disabled'] ) && true === $field['disabled'] && ! empty( $field['disabled'] ) ) ? 'disabled="disabled"' : '';
		$classes = isset( $field['classes'] ) ? esc_attr( $field['classes'] ) : 'button button-primary';
		$html = '<button 
					id="' . esc_attr( $section_key . '_' . $field_key ) . '" 
					class="' . $classes . '" 
					type="button" 
					' . $disabled . '>';
		$html .= esc_html( $field['label'] );
		$html .= '</button>';
		return $html;
	}
}
