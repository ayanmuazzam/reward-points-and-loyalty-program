<?php
namespace FME_PAR\Core\Woo;

class WooSettingsRenderer {

	private $fieldTypes = array();

	/**
	 * Field types that should render in div containers instead of table rows
	 */
	private $containerFieldTypes = array(
		'custom-type',
		'custom-store',
		'custom-html',
		'datatable',
		'render-products-columns',
		'heading',
		'tier_config_table',
		'manage_points_table',
		// Add more custom types as needed
	);

	/**
	 * Plugin settings configuration array
	 * Contains all settings fields with their default values, labels, descriptions and types
	 *
	 * @var array
	 */
	private $plugin_settings = array(
		// ... [existing settings array remains unchanged]
	);


	/**
	 * Singleton instance of this class
	 *
	 * @var WooSettingsRenderer|null
	 */
	private static $instance = null;

	/**
	 * Gets singleton instance of WooSettingsRenderer class
	 * Creates new instance if one doesn't exist yet
	 *
	 * @return WooSettingsRenderer Singleton instance
	 */
	public static function getInstance() {

		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Renders a complete section of settings fields
	 *
	 * @param string $section_key The key identifier for the section
	 * @param array  $section_fields Array of fields to be rendered in the section
	 * @return string HTML output of the rendered section
	 */
	public function renderSection( $section_key, $section_fields ) {
		if ( ! is_array( $section_fields ) ) {
			return '';
		}

		$html = '';
		$table_open = false;

		foreach ( $section_fields as $field_key => $field ) {
			if ( ! is_array( $field ) ) {
				continue;
			}

			// Handle section descriptions
			if ( isset( $field['section_desc'] ) ) {
				if ( $table_open ) {
					$html .= '</table>';
					$table_open = false;
				}
				$html .= '<div class="section-description">' . filter_var( $this->parseLink( $field['section_desc'] ) ) . '</div>';
				continue;
			}

			if ( isset( $field['type'] ) ) {
				$type = $field['type'];

				if ( ! isset( $this->fieldTypes[ $type ] ) ) {
					if ( $table_open ) {
						$html .= '</table>';
						$table_open = false;
					}
					$html .= '<div class="error-message" style="color: #E74C3C; padding: 12px; margin: 8px 0; border-left: 4px solid #C0392B; background: #FADBD8; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, sans-serif;"><span style="font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">FME ERROR:</span> Field type "<strong style="color: #922B21;">' . esc_html( $type ) . '</strong>" is not supported</div>';
					continue;
				}

				// Check if field type should use container
				if ( $this->isContainerFieldType( $type ) ) {
					if ( $table_open ) {
						$html .= '</table>';
						$table_open = false;
					}
					$html .= $this->fieldTypes[ $type ]->renderFieldRow( $section_key, $field_key, $field );
				} else {
					if ( ! $table_open ) {
						$html .= '<table class="form-table">';
						$table_open = true;
					}
					$html .= $this->fieldTypes[ $type ]->renderFieldRow( $section_key, $field_key, $field );
				}
			} else {
				// Handle nested fields
				$field_path = $section_key . '[' . $field_key . ']';
				foreach ( $field as $nested_key => $nested_field ) {
					if ( ! is_array( $nested_field ) ) {
						continue;
					}

					if ( isset( $nested_field['type'] ) ) {
						$type = $nested_field['type'];

						if ( ! isset( $this->fieldTypes[ $type ] ) ) {
							if ( $table_open ) {
								$html .= '</table>';
								$table_open = false;
							}
							$html .= '<div class="error-message" style="color: #E74C3C; padding: 12px; margin: 8px 0; border-left: 4px solid #C0392B; background: #FADBD8; border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, sans-serif;"><span style="font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">FME ERROR:</span> Field type "<strong style="color: #922B21;">' . esc_html( $type ) . '</strong>" is not supported</div>';
							continue;
						}

						if ( $this->isContainerFieldType( $type ) ) {
							if ( $table_open ) {
								$html .= '</table>';
								$table_open = false;
							}
							$html .= $this->fieldTypes[ $type ]->renderFieldRow( $field_path, $nested_key, $nested_field );
						} else {
							if ( ! $table_open ) {
								$html .= '<table class="form-table">';
								$table_open = true;
							}
							$html .= $this->fieldTypes[ $type ]->renderFieldRow( $field_path, $nested_key, $nested_field );
						}
					} elseif ( ! empty( $nested_field ) ) {
						if ( $table_open ) {
							$html .= '</table>';
							$table_open = false;
						}
						$html .= $this->renderSection( $field_path . '[' . $nested_key . ']', $nested_field );
					}
				}
			}
		}

		if ( $table_open ) {
			$html .= '</table>';
		}

		return $html;
	}

	/**
	 * Check if a field type should use container rendering
	 *
	 * @param string $type The field type to check
	 * @return bool True if field should use container
	 */
	private function isContainerFieldType( $type ) {
		return in_array( $type, $this->containerFieldTypes );
	}

	/**
	 * Add a field type to the container types list
	 *
	 * @param string $type The field type to add
	 */
	public function addContainerFieldType( $type ) {
		if ( ! in_array( $type, $this->containerFieldTypes ) ) {
			$this->containerFieldTypes[] = $type;
		}
	}

	/**
	 * Remove a field type from the container types list
	 *
	 * @param string $type The field type to remove
	 */
	public function removeContainerFieldType( $type ) {
		$key = array_search( $type, $this->containerFieldTypes );
		if ( false !== $key ) {
			unset( $this->containerFieldTypes[ $key ] );
		}
	}

	public function parseLink( $text ) {
		$sampleText = 'Settings Descripton, go to [settings](https://fmeplugins.com/)';

		return preg_replace_callback(
			'/\[([^\]]+)\]\(([^\)]+)\)/',
			function ( $matches ) {
				return '<a href="' . $matches[2] . '" target="_blank">' . $matches[1] . '</a>';
			},
			$text
		);
	}

	/**
	 * Renders a single row containing a field label and input
	 *
	 * @param string $section_key The section identifier
	 * @param string $field_key The field identifier
	 * @param array  $field Field configuration array
	 * @return string HTML output of the rendered field row
	 */
	private function renderFieldRow( $section_key, $field_key, $field ) {
		if ( ! isset( $field['label'] ) ) {
			return '';
		}

		$html  = '<tr valign="top">';
		$html .= '<th scope="row">';
		$html .= '<label for="' . esc_attr( $section_key . '_' . $field_key ) . '">' . esc_html( $field['label'] ) . '</label>';
		$html .= '<span class="woocommerce-help-tip" data-tip="' . esc_attr( $field['tooltip'] ) . '"></span>';
		$html .= '</th>';
		$html .= '<td>';
		$html .= '<div class="field-wrapper field-wrapper-' . esc_attr( $field['type'] ) . '">';
		$html .= $this->renderField( $section_key, $field_key, $field );

		if ( ! empty( $field['description'] ) ) {
			$html .= '<p class="description">' . esc_html( $field['description'] ) . '</p>';
		}
		$html .= '</div>';
		$html .= '</td></tr>';
		return $html;
	}

	public function regsiterField( $type, IWooField $field ) {
		$this->fieldTypes[ $type ] = $field;
	}
}
