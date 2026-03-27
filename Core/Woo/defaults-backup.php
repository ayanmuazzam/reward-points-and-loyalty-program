<?php
namespace FME_PAR\App;

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * Default configuration settings for the Save & Share Cart functionality
 *
 * This class contains the default configuration values, labels, descriptions
 * and input types for all settings related to the Save & Share Cart module.
 * Settings are organized into sections like general settings, button settings etc.
 *
 * @package EXT_SASC
 * @subpackage App
 * @since 1.0.0
 */
function getDefaults() {
	// echo "<br/>getDefaults called<br/>";

	$ext_sacs_settings = array(

		'general_settings' => array(

			'activate_plugin' => array(
				'value' => true,
				'label' => esc_html__( 'Activate Save & Share Cart', 'reward-points-and-loyalty-program' ),
				'description' => esc_html__( 'Enable or disable the save and share cart functionality', 'reward-points-and-loyalty-program' ),
				'type' => 'checkbox',
				'tooltip' => esc_html__( 'Toggle to enable or disable the save and share cart feature on your store', 'reward-points-and-loyalty-program' ),
				'classes' => 'fme-sacs-settings-checkbox fme-sacs-settings-checkbox-activate-save-share-cart',
			),

		),

		'save_cart_settings' => array(
			'activate_button' => array(
				'value' => true,
				'label' => esc_html__( 'Enable Save Button', 'reward-points-and-loyalty-program' ),
				'description' => esc_html__( 'Show/Hide save cart button', 'reward-points-and-loyalty-program' ),
				'type' => 'checkbox',
				'tooltip' => esc_html__( 'Enable or disable the save cart button on your store', 'reward-points-and-loyalty-program' ),
			),
			'text' => array(
				'value' => 'Save Cart',
				'label' => esc_html__( 'Button Text', 'reward-points-and-loyalty-program' ),
				'description' => esc_html__( 'Text to display on save cart button', 'reward-points-and-loyalty-program' ),
				'type' => 'text',
				'tooltip' => esc_html__( 'Enter the text you want to display on the save cart button', 'reward-points-and-loyalty-program' ),
			),
			'background_color' => array(
				'value' => '#000000',
				'label' => esc_html__( 'Background Color', 'reward-points-and-loyalty-program' ),
				'description' => esc_html__( 'Button background color', 'reward-points-and-loyalty-program' ),
				'type' => 'color',
				'tooltip' => esc_html__( 'Choose the background color for the save cart button', 'reward-points-and-loyalty-program' ),
			),

			'text_color' => array(
				'value' => '#FFFFFF',
				'label' => esc_html__( 'Text Color', 'reward-points-and-loyalty-program' ),
				'description' => esc_html__( 'Button text color', 'reward-points-and-loyalty-program' ),
				'type' => 'color',
				'tooltip' => esc_html__( 'Choose the text color for the save cart button', 'reward-points-and-loyalty-program' ),
			),

			// 'font_settings' => array(

			// 'font_size' => array(
			// 'value' => '14px',
			// 'label' => esc_html__('Font Size', 'reward-points-and-loyalty-program'),
			// 'description' => esc_html__('Button font size', 'reward-points-and-loyalty-program'),
			// 'type' => 'text',
			// 'tooltip' => esc_html__('Set the font size for the save cart button text', 'reward-points-and-loyalty-program'),
			// ),

			// 'font_weight' => array(
			// 'value' => 'normal',
			// 'label' => esc_html__('Font Weight', 'reward-points-and-loyalty-program'),
			// 'description' => esc_html__('Button font weight', 'reward-points-and-loyalty-program'),
			// 'type' => 'text',
			// 'tooltip' => esc_html__('Set the font weight (boldness) for the save cart button text', 'reward-points-and-loyalty-program'),
			// ),

			// 'color_section' => array(
			// 'background_colorrr' => array(
			// 'value' => '#FFFF00',
			// 'label' => esc_html__('Background Color', 'reward-points-and-loyalty-program'),
			// 'description' => esc_html__('Button background color', 'reward-points-and-loyalty-program'),
			// 'type' => 'color',
			// 'tooltip' => esc_html__('Choose the background color for the save cart button', 'reward-points-and-loyalty-program'),
			// ),

			// 'background_colorrr2' => array(
			// 'value' => '#0000FF',
			// 'label' => esc_html__('Background Color', 'reward-points-and-loyalty-program'),
			// 'description' => esc_html__('Button background color', 'reward-points-and-loyalty-program'),
			// 'type' => 'color',
			// 'tooltip' => esc_html__('Choose the background color for the save cart button', 'reward-points-and-loyalty-program'),
			// ),
			// )
			// ),
		),

	);

	return $ext_sacs_settings;
}


/**
 * Gets the default values from settings
 * Purpose: Extracts and returns just the values from the default settings array
 */
function getDefaultsValues() {

	/** Don't remove this code
	 * This is the format returned by extractValues()
	 */
	$sample_returned_values = array(
		'general_settings' => array(
			'activate_save_share_cart' => array(
				'value' => true,
			),
			'text3' => array(
				'value' => 'Save Cart',
			),
			'background_color3' => array(
				'value' => '#FF0000',
			),
		),
		'save_cart_button_settings' => array(
			'activate_button' => array(
				'value' => true,
			),
			'text' => array(
				'value' => 'Save Cart',
			),
			'background_color' => array(
				'value' => '#FF0000',
			),
			'hover_background_color' => array(
				'value' => '#333333',
			),
			'text_color' => array(
				'value' => '#333333',
			),
			'hover_text_color' => array(
				'value' => '#FFFFFF',
			),
			'border_radius' => array(
				'value' => true,
			),
		),
		'share_cart_button_settings' => array(
			'activate_button' => array(
				'value' => true,
			),
			'text' => array(
				'value' => 'Share Cart',
			),
			'background_color' => array(
				'value' => '#FFFFFF',
			),
			'hover_background_color' => array(
				'value' => '#333333',
			),
			'text_color' => array(
				'value' => '#333333',
			),
			'hover_text_color' => array(
				'value' => '#FFFFFF',
			),
			'border_radius' => array(
				'value' => '10px 10px 10px 10px',
			),
		),
		'popup_options' => array(
			'save_cart_popup' => array(
				'heading_text' => array(
					'value' => 'Save Your Cart',
				),
				'wrapper_background_color' => array(
					'value' => 'rgba(0,0,0,0.6)',
				),
				'header_background_color' => array(
					'value' => '#FFFFFF',
				),
				'header_text_color' => array(
					'value' => '#333333',
				),
				'body_background_color' => array(
					'value' => '#FFFFFF',
				),
				'body_text_color' => array(
					'value' => '#333333',
				),
				'border_radius' => array(
					'value' => '10px 10px 10px 10px',
				),
				'animation' => array(
					'value' => 'fade-in',
				),
			),
		),
		'share_options' => array(
			'platform_buttons' => array(
				'facebook' => array(

					'text' => array(
						'value' => 'Facebook',
					),
					'icon' => array(
						'value' => 'https://cdn.icon-icons.com/icons2/642/PNG/512/facebook_icon-icons.com_59205.png',
					),
				),

				'x' => array(
					'text' => array(
						'value' => 'X',
					),
					'icon' => array(
						'value' => 'https://upload.wikimedia.org/wikipedia/commons/5/57/X_logo_2023_%28white%29.png',
					),
				),
				'instagram' => array(
					'text' => array(
						'value' => 'Instagram',
					),
					'icon' => array(
						'value' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/a5/Instagram_icon.png/2048px-Instagram_icon.png',
					),
				),
				'whatsapp' => array(
					'text' => array(
						'value' => 'WhatsApp',
					),
					'icon' => array(
						'value' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/6b/WhatsApp.svg/767px-WhatsApp.svg.png',
					),
				),
			),

			'share_text' => array(
				'value' => 'Recover your cart',
			),
		),
	);

	$values = extractValues( getDefaults() );
	// $values = extractValuesCustom( getDefaults() );

	// echo "<br/>values called<br/>";
	// echo "<br/>values: <pre>";
	// print_r($values);
	// echo "<br/>";
	// die();

	return $values;
}

/**
 * Updates default settings with new values
 * Purpose: Takes new values and injects them into the default settings structure
 *
 * @param array $values The new values to inject
 * @return array Updated settings array
 */
function getRenderableSettings( $values ) {

	// $pathsFromValues = traverseFromValus( $values );

	/**Don't remove this code
	 * This is the format returned by traverseFromValues()
	 */
	$sample_PathsFromValues = array(
		'general_settings.activate_save_share_cart' => true,
		'save_cart_button_settings.activate_button' => true,
		'save_cart_button_settings.text' => 'Save Cart',
		'save_cart_button_settings.background_color' => '#FFFFFF',
		'save_cart_button_settings.hover_background_color' => '#333333',
		'save_cart_button_settings.text_color' => '#333333',
		'save_cart_button_settings.hover_text_color' => '#FFFFFF',
		'save_cart_button_settings.border_radius' => true,
		'share_cart_button_settings.activate_button' => true,
		'share_cart_button_settings.text' => 'Share Cart',
		'share_cart_button_settings.background_color' => '#FFFFFF',
		'share_cart_button_settings.hover_background_color' => '#333333',
		'share_cart_button_settings.text_color' => '#333333',
		'share_cart_button_settings.hover_text_color' => '#FFFFFF',
		'share_cart_button_settings.border_radius' => '10px 10px 10px 10px',
		'popup_options.save_cart_popup.heading_text' => 'Save Your Cart',
		'popup_options.save_cart_popup.wrapper_background_color' => 'rgba(0,0,0,0.6)',
		'popup_options.save_cart_popup.header_background_color' => '#FFFFFF',
		'popup_options.save_cart_popup.header_text_color' => '#333333',
		'popup_options.save_cart_popup.body_background_color' => '#FFFFFF',
		'popup_options.save_cart_popup.body_text_color' => '#333333',
		'popup_options.save_cart_popup.border_radius' => '10px 10px 10px 10px',
		'popup_options.save_cart_popup.animation' => 'fade-in',
		'share_options.platform_buttons.facebook.text' => 'Facebook',
		'share_options.platform_buttons.facebook.icon' => 'https://cdn.icon-icons.com/icons2/642/PNG/512/facebook_icon-icons.com_59205.png',
		'share_options.platform_buttons.x.text' => 'X',
		'share_options.platform_buttons.x.icon' => 'https://upload.wikimedia.org/wikipedia/commons/5/57/X_logo_2023_%28white%29.png',
		'share_options.platform_buttons.instagram.text' => 'Instagram',
		'share_options.platform_buttons.instagram.icon' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/a5/Instagram_icon.png/2048px-Instagram_icon.png',
		'share_options.platform_buttons.whatsapp.text' => 'WhatsApp',
		'share_options.platform_buttons.whatsapp.icon' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/6b/WhatsApp.svg/767px-WhatsApp.svg.png',
		'share_options.share_text' => 'Recover your cart Testtt',
	);

	$pathsFromValues = traverse( $values );

	// echo "<br/>getRenderableSettings called<br/>";
	// echo "<br/>pathsFromValues: <pre>";
	// print_r($pathsFromValues);
	// echo "<br/>";
	// die();

	/**This will return the Full default settings wiht
	 * values passed in $pathsFromValues
	 * */
	$renderableArray = injectValue( getDefaults(), $pathsFromValues, $values );

	// echo "<br/>renderableArray called<br/>";
	// echo "<br/>renderableArray: <pre>";
	// print_r($renderableArray);
	// echo "<br/>";
	// die();

	return $renderableArray;
}

/**
 * Flattens a nested array into dot notation paths
 * Purpose: Converts nested settings array into flat array with dot-separated keys
 *
 * @param array  $array The array to traverse
 * @param string $path Current path
 * @param array  $paths Reference to store paths
 * @return array Flattened array with dot notation paths
 */
function traverse( $array, $path = '', &$paths = array() ) {
	foreach ( $array as $key => $value ) {
		$currentPath = $path ? $path . '.' . $key : $key;

		if ( is_array( $value ) ) {
			if ( isset( $value['value'] ) ) {
				$paths[ $currentPath ] = $value['value'];
			} else {
				traverse( $value, $currentPath, $paths );
			}
		}
	}
	return $paths;
}

/**
 * Flattens a values array into dot notation paths
 * Purpose: Similar to traverse() but specifically for value arrays
 *
 * @param array  $array The array to traverse
 * @param string $path Current path
 * @param array  $paths Reference to store paths
 * @return array Flattened array with dot notation paths
 */
function traverseFromValus( $array, $path = '', &$paths = array() ) {
	foreach ( $array as $key => $value ) {
		$currentPath = $path ? $path . '.' . $key : $key;

		if ( is_array( $value ) ) {
			traverseFromValus( $value, $currentPath, $paths );
		} else {
			$paths[ $currentPath ] = $value;
		}
	}
	return $paths;
}

/**
 * Extracts values from settings array
 * Purpose: Creates a new array containing only the value fields from settings
 *
 * @param array $settings The settings array to extract from
 * @return array Array containing only values
 */
function extractValues( $settings ) {

	$values = array();

	$extractRecursive = function ( $array ) use ( &$extractRecursive ) {
		if ( isset( $array['value'] ) ) {
			// return $array['value'];
			return array( 'value' => $array['value'] );
		}

		$result = array();
		foreach ( $array as $key => $item ) {
			if ( is_array( $item ) ) {
				$result[ $key ] = $extractRecursive( $item );
			}
		}
		return $result;
	};

	foreach ( $settings as $section_key => $section ) {
		$values[ $section_key ] = $extractRecursive( $section );
	}

	return $values;
}



/** Works similar to extractValues and is working
 */
function extractValuesCustom( $settings ) {

	$newSettings = array();
	recurisiveSettings( $settings, $newSettings );
	return $newSettings;
}

/**Recursive methods */
function recurisiveSettings( $settings, &$newSettings ) {

	foreach ( $settings as $section_key => $section ) {

		if ( is_array( $section ) ) {

			if ( isset( $section['value'] ) ) {

				$newSettings[ $section_key ]['value'] = $section['value'];

			} else {
				$newSettings[ $section_key ] = extractValuesCustom( $section );
			}
		}
	}

	return $newSettings;
}

/**
 * Injects values into default settings
 * Purpose: Updates the default settings array with new values while maintaining structure
 *
 * @param array $defaults Original defaults array
 * @param array $paths Flattened paths array
 * @param array $values New values to inject
 * @return array Updated defaults array
 */
function injectValue( $defaults, $paths, $values ) {
	$updatedDefaults = $defaults;
	foreach ( $paths as $path => $value ) {
		$pathParts = explode( '.', $path );
		$sectionKey = $pathParts[0];

		// Only proceed if section exists in defaults
		if ( isset( $defaults[ $sectionKey ] ) ) {
			$current = &$values;

			foreach ( $pathParts as $key ) {
				if ( ! isset( $current[ $key ] ) ) {
					$current[ $key ] = array();
				}
				$current = &$current[ $key ];
			}

			$current = array( 'value' => $value );

			// Update the defaults array with the new value
			$defaultCurrent = &$updatedDefaults;

			foreach ( $pathParts as $key ) {
				if ( ! isset( $defaultCurrent[ $key ] ) ) {
					$defaultCurrent[ $key ] = array();
				}
				$defaultCurrent = &$defaultCurrent[ $key ];
			}
			$defaultCurrent['value'] = $value;
		}
	}

	return $updatedDefaults;
}


function injectValue_( $defaults, $paths, $values ) {
	// echo "<pre>";
	// echo "<br/> Defaluts: <br/>";
	// print_r($defaults);
	// echo "<br/> paths: <br/>";
	// print_r($paths);
	// echo "<br/> values: <br/>";
	// print_r($values);
	// echo "</pre>";
	// die();

	$updatedDefaults = $defaults;
	// _ with variable denotes that these are sample values
	foreach ( $paths as $path => $value ) {
		$path_ = 'share_cart_button_settings.hover_background_color';

		// what i want is that to have a key like [share_cart_button_settings][hover_background_color]
		// so i can access it like $values['share_cart_button_settings']['hover_background_color']
		// and assign this to $defaults['share_cart_button_settings']['hover_background_color']['value]

		$pathParts = explode( '.', $path );
		$current = &$values;

		foreach ( $pathParts as $key ) {
			if ( ! isset( $current[ $key ] ) ) {
				$current[ $key ] = array();
			}
			$current = &$current[ $key ];
		}

		$current = array( 'value' => $value );

		// Update the defaults array with the new value
		$defaultCurrent = &$updatedDefaults;

		foreach ( $pathParts as $key ) {
			if ( ! isset( $defaultCurrent[ $key ] ) ) {
				$defaultCurrent[ $key ] = array();
			}
			$defaultCurrent = &$defaultCurrent[ $key ];
		}
		$defaultCurrent['value'] = $value;

	}

	return $updatedDefaults;
}




function extractValues__( $settings ) {
	$values = array();

	function extractRecursive( $array ) {
		if ( isset( $array['value'] ) ) {
			// return $array['value'];
			return array( 'value' => $array['value'] );
		}

		$result = array();
		foreach ( $array as $key => $item ) {
			if ( is_array( $item ) ) {
				$result[ $key ] = extractRecursive( $item );
			}
		}
		return $result;
	}

	foreach ( $settings as $section_key => $section ) {
		$values[ $section_key ] = extractRecursive( $section );
	}

	return $values;
}


return;




function extractValues1( $settings ) {
	$values = array();

	function extractRecursive( $array ) {
		if ( isset( $array['value'] ) ) {
			return $array['value'];
		}

		$result = array();
		foreach ( $array as $key => $item ) {
			if ( is_array( $item ) ) {
				$result[ $key ] = extractRecursive( $item );
			}
		}
		return $result;
	}

	foreach ( $settings as $section_key => $section ) {
		$values[ $section_key ] = extractRecursive( $section );
	}

	return $values;
}





$sample_Values = array(
	'general_settings' =>
	array(
		'activate_save_share_cart' => true,
	),
	'save_cart_button_settings' =>
	array(
		'activate_button' => true,
		'text' => 'Save Cart',
		'background_color' => '#FFFFFF',
		'hover_background_color' => '#333333',
		'text_color' => '#333333',
		'hover_text_color' => '#FFFFFF',
		'border_radius' => true,
	),
	'share_cart_button_settings' =>
	array(
		'activate_button' => true,
		'text' => 'Share Cart',
		'background_color' => '#FFFFFF',
		'hover_background_color' => '#333333',
		'text_color' => '#333333',
		'hover_text_color' => '#FFFFFF',
		'border_radius' => '10px 10px 10px 10px',
	),
	'popup_options' =>
	array(
		'save_cart_popup' =>
		array(
			'heading_text' => 'Save Your Cart',
			'wrapper_background_color' => 'rgba(0,0,0,0.6)',
			'header_background_color' => '#FFFFFF',
			'header_text_color' => '#333333',
			'body_background_color' => '#FFFFFF',
			'body_text_color' => '#333333',
			'border_radius' => '10px 10px 10px 10px',
			'animation' => 'fade-in',
		),
	),
	'share_options' =>
	array(
		'platform_buttons' =>
		array(
			'facebook' =>
			array(
				'text' => 'Facebook',
				'icon' => 'https://cdn.icon-icons.com/icons2/642/PNG/512/facebook_icon-icons.com_59205.png',
			),
			'x' =>
			array(
				'text' => 'X',
				'icon' => 'https://upload.wikimedia.org/wikipedia/commons/5/57/X_logo_2023_%28white%29.png',
			),
			'instagram' =>
			array(
				'text' => 'Instagram',
				'icon' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/a5/Instagram_icon.png/2048px-Instagram_icon.png',
			),
			'whatsapp' =>
			array(
				'text' => 'WhatsApp',
				'icon' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/6b/WhatsApp.svg/767px-WhatsApp.svg.png',
			),
		),
		'share_text' => 'Recover your cart Testtt',
	),
);

$values = extractValues( getDefaults() );



$paths = traverse( getDefaults() );
$pathsFromValues = traverseFromValus( $sample_Values );


$sample_Paths = array(
	'general_settings.activate_save_share_cart' => true,
	'save_cart_button_settings.activate_button' => true,
	'save_cart_button_settings.text' => 'Save Cart',
	'save_cart_button_settings.background_color' => '#FF00FF',
	'save_cart_button_settings.hover_background_color' => '#333333',
	'save_cart_button_settings.text_color' => '#333333',
	'save_cart_button_settings.hover_text_color' => '#FFFFFF',
	'save_cart_button_settings.border_radius' => true,
	'share_cart_button_settings.activate_button' => true,
	'share_cart_button_settings.text' => 'Share Cart',
	'share_cart_button_settings.background_color' => '#FFFFFF',
	'share_cart_button_settings.hover_background_color' => '#333333',
	'share_cart_button_settings.text_color' => '#333333',
	'share_cart_button_settings.hover_text_color' => '#FFFFFF',
	'share_cart_button_settings.border_radius' => '10px 10px 10px 10px',
	'popup_options.save_cart_popup.heading_text' => 'Save Your Cart',
	'popup_options.save_cart_popup.wrapper_background_color' => 'rgba(0,0,0,0.6)',
	'popup_options.save_cart_popup.header_background_color' => '#FFFFFF',
	'popup_options.save_cart_popup.header_text_color' => '#333333',
	'popup_options.save_cart_popup.body_background_color' => '#FFFFFF',
	'popup_options.save_cart_popup.body_text_color' => '#333333',
	'popup_options.save_cart_popup.border_radius' => '10px 10px 10px 10px',
	'popup_options.save_cart_popup.animation' => 'fade-in',
	'share_options.platform_buttons.facebook.text' => 'Facebook',
	'share_options.platform_buttons.facebook.icon' => 'https://cdn.icon-icons.com/icons2/642/PNG/512/facebook_icon-icons.com_59205.png',
	'share_options.platform_buttons.x.text' => 'X',
	'share_options.platform_buttons.x.icon' => 'https://upload.wikimedia.org/wikipedia/commons/5/57/X_logo_2023_%28white%29.png',
	'share_options.platform_buttons.instagram.text' => 'Instagram',
	'share_options.platform_buttons.instagram.icon' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/a5/Instagram_icon.png/2048px-Instagram_icon.png',
	'share_options.platform_buttons.whatsapp.text' => 'WhatsApp',
	'share_options.platform_buttons.whatsapp.icon' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/6b/WhatsApp.svg/767px-WhatsApp.svg.png',
	'share_options.share_text' => 'Recover your cart Test path',
);

$sample_PathsFromValues = array(
	'general_settings.activate_save_share_cart' => true,
	'save_cart_button_settings.activate_button' => true,
	'save_cart_button_settings.text' => 'Save Cart',
	'save_cart_button_settings.background_color' => '#FFFFFF',
	'save_cart_button_settings.hover_background_color' => '#333333',
	'save_cart_button_settings.text_color' => '#333333',
	'save_cart_button_settings.hover_text_color' => '#FFFFFF',
	'save_cart_button_settings.border_radius' => true,
	'share_cart_button_settings.activate_button' => true,
	'share_cart_button_settings.text' => 'Share Cart',
	'share_cart_button_settings.background_color' => '#FFFFFF',
	'share_cart_button_settings.hover_background_color' => '#333333',
	'share_cart_button_settings.text_color' => '#333333',
	'share_cart_button_settings.hover_text_color' => '#FFFFFF',
	'share_cart_button_settings.border_radius' => '10px 10px 10px 10px',
	'popup_options.save_cart_popup.heading_text' => 'Save Your Cart',
	'popup_options.save_cart_popup.wrapper_background_color' => 'rgba(0,0,0,0.6)',
	'popup_options.save_cart_popup.header_background_color' => '#FFFFFF',
	'popup_options.save_cart_popup.header_text_color' => '#333333',
	'popup_options.save_cart_popup.body_background_color' => '#FFFFFF',
	'popup_options.save_cart_popup.body_text_color' => '#333333',
	'popup_options.save_cart_popup.border_radius' => '10px 10px 10px 10px',
	'popup_options.save_cart_popup.animation' => 'fade-in',
	'share_options.platform_buttons.facebook.text' => 'Facebook',
	'share_options.platform_buttons.facebook.icon' => 'https://cdn.icon-icons.com/icons2/642/PNG/512/facebook_icon-icons.com_59205.png',
	'share_options.platform_buttons.x.text' => 'X',
	'share_options.platform_buttons.x.icon' => 'https://upload.wikimedia.org/wikipedia/commons/5/57/X_logo_2023_%28white%29.png',
	'share_options.platform_buttons.instagram.text' => 'Instagram',
	'share_options.platform_buttons.instagram.icon' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/a5/Instagram_icon.png/2048px-Instagram_icon.png',
	'share_options.platform_buttons.whatsapp.text' => 'WhatsApp',
	'share_options.platform_buttons.whatsapp.icon' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/6b/WhatsApp.svg/767px-WhatsApp.svg.png',
	'share_options.share_text' => 'Recover your cart Testtt',
);


$injectedValues = injectValue( getDefaults(), $sample_PathsFromValues, $sample_Values );


// $embedded_settings = array_replace_recursive(getDefaults(), $sample_Values);

// echo '<pre>';
// // print_r(getDefaults());
// print_r($sample_Values);
// echo '<br/>pathsFromValues<br/>';
// var_export($pathsFromValues);

// echo '<br/>-----------------------------------------------------------------';
// echo '<br/>-----------------------------------------------------------------';
// echo '<br/>-----------------------------------------------------------------';

// print_r($injectedValues);
// echo '</pre>';

// die();






$paths = traverse( getDefaults() );


function assignValuesToDefaults( $paths ) {
	$defaults = getDefaults();
	$values = array();

	foreach ( $paths as $path => $value ) {
		$pathParts = explode( '.', $path );
		$current = &$values;

		foreach ( $pathParts as $key ) {
			if ( ! isset( $current[ $key ] ) ) {
				$current[ $key ] = array();
			}
			$current = &$current[ $key ];
		}

		$current = array( 'value' => $value );
	}

	$embedded_settings = array_replace_recursive( $defaults, $values );
	return $embedded_settings;
}

// $values = assignValuesToDefaults($samplePaths);
