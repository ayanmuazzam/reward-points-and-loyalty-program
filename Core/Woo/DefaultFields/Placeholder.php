<?php
namespace FME_PAR\Core\Woo\DefaultFields;

use FME_PAR\Core\View;

class Placeholder extends \FME_PAR\Core\Woo\IWooField {

	public function renderField( $section_key, $field_key, $field ) {

		return View::admin( $field['value'] );
	}
}
