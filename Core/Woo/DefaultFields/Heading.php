<?php
namespace FME_PAR\Core\Woo\DefaultFields;

class Heading extends \FME_PAR\Core\Woo\IWooField {

	public function renderField( $section_key, $field_key, $field ) {
		$html = '<h2 class="fme-baqc-heading">' . esc_html( $field['heading'] ) . '</h2>';
		return $html;
	}
}
