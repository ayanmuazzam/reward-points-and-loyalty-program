<?php 
namespace FME_PAR\Core;

require_once 'Plugin.php';
/**
 * Autoloader class for automatically loading classes.
 *
 * This class provides methods to register an autoloader and load classes
 * based on their namespace and file structure.
 *
 * @package FME\Core
 * @since 1.0.0
 */
class Autoloader {

	/**
	 * Register the autoloader.
	 *
	 * @since 1.0.0
	 * @return void
	 */ 
	public static function register() {
		spl_autoload_register(array( self::class, 'autoload' ));
	}

	/**
	 * Autoload the given class.
	 * Detects the operating system and calls the appropriate autoload method.
	 *
	 * @since 1.0.0
	 * @param string $class The fully-qualified class name.
	 * @return void
	 */
	public static function autoload( $class ) {
		// Detect the operating system
		if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
			// Windows OS detected
			self::autoloadWindows($class);
		} else {
			// Unix/Linux/Mac OS detected
			self::autoloadLinux($class);
		}
	}

	/**
	 * Autoload classes for Windows operating systems.
	 *
	 * @since 1.0.0
	 * @param string $class The fully-qualified class name.
	 * @return void
	 */
	private static function autoloadWindows( $class ) {
		// Normalize the directory path to use forward slashes for consistency
		$normalized_dir = str_replace('\\', '/', __DIR__);
		
		// Extract plugin name from path (works with both forward and backward slashes)
		$plugin_path = explode('/plugins/', $normalized_dir);
		$plugin_name = explode('/', end($plugin_path))[0];

		// Determine the prefix and base directory based on the class namespace
		if (strpos($class, 'EXT_QBNB\\Core\\') === 0) {
			$prefix = 'EXT_QBNB\\Core\\';
			$base_dir = WP_PLUGIN_DIR . DIRECTORY_SEPARATOR . $plugin_name . DIRECTORY_SEPARATOR . 'Core' . DIRECTORY_SEPARATOR;
		} else {
			$prefix = '' . Plugin::namespace();
			$base_dir = WP_PLUGIN_DIR . DIRECTORY_SEPARATOR . $plugin_name . DIRECTORY_SEPARATOR;
		}

		// Check if the class uses the determined prefix
		$len = strlen($prefix);
		if (strncmp($prefix, $class, $len) !== 0) {
			return;
		}

		// Get the relative class name and convert namespace separators to directory separators
		$relative_class = substr($class, $len);
		$relative_class = str_replace('\\', DIRECTORY_SEPARATOR, $relative_class);
		
		// Sanitize the path to prevent directory traversal attacks
		$relative_class = preg_replace('/[^A-Za-z0-9_' . preg_quote(DIRECTORY_SEPARATOR, '/') . ']/', '', $relative_class);
		
		// Build the full file path
		$file = $base_dir . $relative_class . '.php';

		// Verify the file exists and is within the expected base directory (security check)
		if (file_exists($file) && strpos(realpath($file), realpath($base_dir)) === 0) {
			require $file;
		}
	}

	/**
	 * Autoload classes for Linux/Unix operating systems.
	 *
	 * @since 1.0.0
	 * @param string $class The fully-qualified class name.
	 * @return void
	 */
	private static function autoloadLinux( $class ) {
		$base_dir = __DIR__ . '/';
		$plugin_path = explode('/plugins/', __DIR__);
		$plugin_name = explode('/', end($plugin_path))[0];
	
		if (strpos($class, 'EXT_QBNB\\Core\\') === 0) {
			$prefix = 'EXT_QBNB\\Core\\';
			$base_dir = WP_PLUGIN_DIR . '/' . $plugin_name . '/Core/';
		} else {
			$prefix = '' . Plugin::namespace();
			$base_dir = WP_PLUGIN_DIR . '/' . $plugin_name . '/';
		}
	
		$len = strlen($prefix);
		if (strncmp($prefix, $class, $len) !== 0) {
			return;
		}
	
		$relative_class = substr($class, $len);
		$relative_class = preg_replace('/[^A-Za-z0-9_\/]/', '', str_replace('\\', '/', $relative_class));
		$file = $base_dir . $relative_class . '.php';
	
		if (file_exists($file) && strpos(realpath($file), realpath($base_dir)) === 0) {
			require $file;
		}
	}
}
// Register the autoloader
Autoloader::register();
