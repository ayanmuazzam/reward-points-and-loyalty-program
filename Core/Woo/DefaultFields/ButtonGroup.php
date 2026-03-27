<?php
namespace FME_PAR\Core\Woo\DefaultFields;

class ButtonGroup extends \FME_PAR\Core\Woo\IWooField {

	public function renderField( $section_key, $field_key, $field ) {
		$html = '';

		// Support both single button and multiple buttons
		$buttons = isset( $field['buttons'] ) ? $field['buttons'] : array( $field );

		foreach ( $buttons as $index => $btn ) {
			$disabled = ( true === $btn['disabled'] ?? false ) ? 'disabled="disabled"' : '';
			$classes = isset( $btn['classes'] ) ? esc_attr( $btn['classes'] ) : 'button button-primary';
			$id      = esc_attr( $section_key . '_' . $field_key . '_' . $index );

			$html .= '<button 
						id="' . $id . '" 
						class="' . $classes . '" 
						type="button" 
						' . $disabled . '>';
			$html .= esc_html( $btn['label'] );
			$html .= '</button> ';
		}

		return $html;
	}
}
