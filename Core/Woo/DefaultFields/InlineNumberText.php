<?php
namespace FME_PAR\Core\Woo\DefaultFields;

/**
 * InlineNumberText field type
 *
 * Renders a row of alternating static text labels and number inputs on a single line.
 *
 * Field config example:
 *
 *   'earning_rate' => array(
 *       'label'       => 'Earning Rate',
 *       'type'        => 'inline_number_text',
 *       'description' => 'Set the global earning rate for points.',
 *       'tooltip'     => 'Set the global earning rate for points.',
 *       'parts'       => array(
 *           array( 'type' => 'text',   'content' => 'Earn' ),
 *           array( 'type' => 'number', 'min' => 1, 'default' => 1 ),
 *           array( 'type' => 'text',   'content' => 'point(s) for every' ),
 *           array( 'type' => 'number', 'min' => 1, 'default' => 2 ),
 *           array( 'type' => 'text',   'content' => '$ spent' ),
 *       ),
 *       'value' => array( 1, 2 ),
 *   ),
 *
 * Saved value is an ordered array whose indices correspond to the `number` parts:
 *   array( 0 => <points>, 1 => <amount> )
 */
class InlineNumberText extends \FME_PAR\Core\Woo\IWooField {

	/**
	 * Renders the inline number-text field HTML.
	 *
	 * @param string $section_key The section identifier.
	 * @param string $field_key   The field identifier.
	 * @param array  $field       The field configuration array.
	 * @return string
	 */
	public function renderField( $section_key, $field_key, $field ) {

		$parts  = isset( $field['parts'] ) ? $field['parts'] : array();
		$values = isset( $field['value'] ) ? (array) $field['value'] : array();

		$html = '<span class="fme-inline-number-text" style="display:inline-flex; align-items:center; flex-wrap:wrap; gap:6px;">';

		$input_index = 0;

		foreach ( $parts as $part ) {

			$part_type = isset( $part['type'] ) ? $part['type'] : 'text';

			if ( 'text' === $part_type ) {

				$html .= '<span class="fme-inline-label" style="white-space:nowrap;">'
					. esc_html( isset( $part['content'] ) ? $part['content'] : '' )
					. '</span>';

			} elseif ( 'number' === $part_type ) {

				$min   = isset( $part['min'] )     ? $part['min']     : 0;
				$max   = isset( $part['max'] )     ? $part['max']     : '';
				$step  = isset( $part['step'] )    ? $part['step']    : 1;
				$width = isset( $part['width'] )   ? $part['width']   : '70px';

				$default_val = isset( $part['default'] ) ? $part['default'] : '';
				$raw         = isset( $values[ $input_index ] ) ? $values[ $input_index ] : $default_val;
				// changeIntoValueKey() wraps saved sub-arrays as array('value' => ...), unwrap if needed.
				$value       = is_array( $raw ) && isset( $raw['value'] ) ? $raw['value'] : $raw;

				$id   = esc_attr( $section_key . '_' . $field_key . '_' . $input_index );
				$name = esc_attr( $section_key . '[' . $field_key . '][' . $input_index . ']' );

				$html .= '<input'
					. ' type="number"'
					. ' id="' . $id . '"'
					. ' name="' . $name . '"'
					. ' value="' . esc_attr( $value ) . '"'
					. ' min="' . esc_attr( $min ) . '"'
					. ( '' !== $max ? ' max="' . esc_attr( $max ) . '"' : '' )
					. ' step="' . esc_attr( $step ) . '"'
					. ' style="width:' . esc_attr( $width ) . ';"'
					. ' />';

				++$input_index;
			}
		}

		$html .= '</span>';

		return $html;
	}
}
