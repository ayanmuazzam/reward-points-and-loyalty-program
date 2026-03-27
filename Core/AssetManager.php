<?php

namespace FME_PAR\Core;

/**
 * Class AssetManager
 *
 * Manages assets (scripts and styles) for the Lucky Draw plugin.
 * Supports both local files and external CDN URLs.
 * Features simple global localization - set data once, access from all JS files.
 *
 * @package FME\Core
 * @version 1.0.0
 * @since 1.0.0
 */
class AssetManager {
	private $rootDir;
	private $adminJsDir;
	private $mainDirName;
	private $adminCssDir;
	private $adminImagesDir;
	private $frontendJsDir;
	private $frontendCssDir;
	private $frontendImagesDir;
	private $adminAssets = array();
	private $frontendAssets = array();
	private $globalLocalizedData = array();
	private $isGlobalDataLocalized = false;
	private $localizedDataPrefix;
	private $ajaxUrl;

	/**
	 * AssetManager constructor.
	 *
	 * Initializes the AssetManager with directory paths and AJAX URL.
	 */
	public function __construct() {
		$this->rootDir = plugin_dir_url( __DIR__ ) . 'view/';
		$this->mainDirName = basename( dirname( __DIR__, 1 ) );

		// Admin directories
		$this->adminJsDir = $this->rootDir . 'adminhtml/web/js/';
		$this->adminCssDir = $this->rootDir . 'adminhtml/web/css/';
		$this->adminImagesDir = $this->rootDir . 'adminhtml/web/images/';

		// Frontend directories
		$this->frontendJsDir = $this->rootDir . 'frontend/web/js/';
		$this->frontendCssDir = $this->rootDir . 'frontend/web/css/';
		$this->frontendImagesDir = $this->rootDir . 'frontend/web/images/';

		$this->ajaxUrl = admin_url( 'admin-ajax.php' );
	}

	/**
	 * Creates an admin asset.
	 *
	 * @param string      $src The source file of the asset or external URL.
	 * @param array       $deps An array of dependencies.
	 * @param bool        $inFooter Whether to enqueue the script in the footer.
	 * @param string|null $handle Custom handle (optional, auto-generated if not provided).
	 * @param string|null $version Custom version (optional, auto-generated if not provided).
	 */
	public function createAdminAsset( $src, $deps = array(), $inFooter = false, $handle = null, $version = null ) {
		$this->createAsset( $src, $deps, $inFooter, true, $handle, $version );
	}

	/**
	 * Creates a frontend asset.
	 *
	 * @param string      $src The source file of the asset or external URL.
	 * @param array       $deps An array of dependencies.
	 * @param bool        $inFooter Whether to enqueue the script in the footer.
	 * @param string|null $handle Custom handle (optional, auto-generated if not provided).
	 * @param string|null $version Custom version (optional, auto-generated if not provided).
	 */
	public function createFrontendAsset( $src, $deps = array(), $inFooter = false, $handle = null, $version = null ) {
		$this->createAsset( $src, $deps, $inFooter, false, $handle, $version );
	}

	/**
	 * Creates an external admin asset (CDN/external URL).
	 *
	 * @param string $src The external URL of the asset.
	 * @param string $handle The handle for the asset.
	 * @param array  $deps An array of dependencies.
	 * @param string $version The version of the asset.
	 * @param bool   $inFooter Whether to enqueue the script in the footer.
	 */
	public function createExternalAdminAsset( $src, $handle, $deps = array(), $version = '1.0.0', $inFooter = false ) {
		$this->createAsset( $src, $deps, $inFooter, true, $handle, $version );
	}

	/**
	 * Creates an external frontend asset (CDN/external URL).
	 *
	 * @param string $src The external URL of the asset.
	 * @param string $handle The handle for the asset.
	 * @param array  $deps An array of dependencies.
	 * @param string $version The version of the asset.
	 * @param bool   $inFooter Whether to enqueue the script in the footer.
	 */
	public function createExternalFrontendAsset( $src, $handle, $deps = array(), $version = '1.0.0', $inFooter = false ) {
		$this->createAsset( $src, $deps, $inFooter, false, $handle, $version );
	}

	/**
	 * Creates an asset.
	 *
	 * @param string      $src The source file of the asset or external URL.
	 * @param array       $deps An array of dependencies.
	 * @param bool        $inFooter Whether to enqueue the script in the footer.
	 * @param bool        $isAdmin Whether the asset is for admin or frontend.
	 * @param string|null $handle Custom handle (optional, auto-generated if not provided).
	 * @param string|null $version Custom version (optional, auto-generated if not provided).
	 */
	private function createAsset( $src, $deps, $inFooter, $isAdmin, $handle = null, $version = null ) {
		$type = $this->getAssetType( $src );
		$assetHandle = $handle ? $this->sanitizeHandle( $handle ) : $this->generateHandle( $src );
		$assetVersion = ( null !== $version && false !== $version ) ? $version : $this->generateVersion();
		$isExternal = $this->isExternalUrl( $src );

		$asset = (object) array(
			'type'        => $type,
			'handle'      => $assetHandle,
			'src'         => $src,
			'deps'        => $deps,
			'version'     => $assetVersion,
			'inFooter'    => $inFooter,
			'isExternal'  => $isExternal,
		);

		if ( $isAdmin ) {
			$this->adminAssets[] = $asset;
		} else {
			$this->frontendAssets[] = $asset;
		}
	}

	/**
	 * Registers all assets.
	 */
	public function registerAssets() {
		$this->registerAssetGroup( $this->adminAssets, true );
		$this->registerAssetGroup( $this->frontendAssets, false );
	}

	/**
	 * Registers a group of assets with simple global localization.
	 *
	 * @param array $assets An array of asset objects.
	 * @param bool  $isAdmin Whether the assets are for admin or frontend.
	 */
	private function registerAssetGroup( $assets, $isAdmin ) {
		foreach ( $assets as $asset ) {
			$srcUrl = $asset->isExternal ? $asset->src : $this->getAssetUrl( $asset->type, $asset->src, $isAdmin );

			if ( 'script' === $asset->type ) {
				wp_register_script(
					$asset->handle,
					$srcUrl,
					$asset->deps,
					$asset->version,
					$asset->inFooter
				);

				// Only localize data once for the first non-external script
				if ( ! $asset->isExternal && ! $this->isGlobalDataLocalized && ! empty( $this->globalLocalizedData ) ) {

					// Always include ajaxUrl with global data
					$globalData = array_merge( $this->globalLocalizedData, array( 'ajaxUrl' => $this->ajaxUrl ) );

					wp_localize_script(
						$asset->handle,
						$this->localizedDataPrefix . 'localizedData',
						$globalData
					);

					$this->isGlobalDataLocalized = true;
				}
			} elseif ( 'style' === $asset->type ) {
				wp_register_style(
					$asset->handle,
					$srcUrl,
					$asset->deps,
					$asset->version
				);
			}
		}
	}

	/**
	 * Enqueues admin assets.
	 */
	public function enqueueAdminAssets() {
		$this->enqueueAssetGroup( $this->adminAssets );
	}

	/**
	 * Enqueues frontend assets.
	 */
	public function enqueueFrontendAssets() {
		$this->enqueueAssetGroup( $this->frontendAssets );
	}

	/**
	 * Enqueues a group of assets.
	 *
	 * @param array $assets An array of asset objects.
	 */
	private function enqueueAssetGroup( $assets ) {
		foreach ( $assets as $asset ) {
			if ( 'script' === $asset->type ) {
				wp_enqueue_script( $asset->handle );
			} elseif ( 'style' === $asset->type ) {
				wp_enqueue_style( $asset->handle );
			}
		}
	}

	/**
	 * Gets the URL for an admin image.
	 *
	 * @param string $filename The filename of the image.
	 * @return string The URL of the admin image.
	 */
	public static function getAdminImageUrl( $filename ) {
		$assetManager = new self();
		return $assetManager->adminImagesDir . $filename;
	}

	/**
	 * Gets the URL for a frontend image.
	 *
	 * @param string $filename The filename of the image.
	 * @return string The URL of the frontend image.
	 */
	public static function getFrontendImageUrl( $filename ) {
		$assetManager = new self();
		return $assetManager->frontendImagesDir . $filename;
	}

	/**
	 * Checks if a URL is external.
	 *
	 * @param string $url The URL to check.
	 * @return bool True if external, false if local.
	 */
	private function isExternalUrl( $url ) {
		return filter_var( $url, FILTER_VALIDATE_URL ) !== false;
	}

	/**
	 * Gets the asset type based on file extension.
	 *
	 * @param string $src The source file of the asset.
	 * @return string|null The asset type ('script', 'style', or null).
	 */
	private function getAssetType( $src ) {
		$ext = pathinfo( $src, PATHINFO_EXTENSION );
		return 'js' === $ext ? 'script' : ( 'css' === $ext ? 'style' : null );
	}

	/**
	 * Gets the URL for an asset.
	 *
	 * @param string $type The asset type ('script' or 'style').
	 * @param string $src The source file of the asset.
	 * @param bool   $isAdmin Whether the asset is for admin or frontend.
	 * @return string The URL of the asset.
	 */
	private function getAssetUrl( $type, $src, $isAdmin ) {
		if ( $isAdmin ) {
			return 'script' === $type ? $this->adminJsDir . $src : $this->adminCssDir . $src;
		} else {
			return 'script' === $type ? $this->frontendJsDir . $src : $this->frontendCssDir . $src;
		}
	}

	/**
	 * Sets global localized data that will be accessible to all JS files.
	 * This creates ONE global JavaScript variable that all scripts can access.
	 *
	 * @param array $data The data to be made globally available
	 */
	public function setGlobalLocalizedData( $data ) {
		$this->globalLocalizedData = array_merge( $this->globalLocalizedData, $data );
	}

	/**
	 * Sets localized data (backward compatibility).
	 * Now adds data to the global store instead of per-script.
	 *
	 * @param string $handle The handle of the script (kept for compatibility, but not used for targeting).
	 * @param array  $data The data to be localized globally.
	 */
	public function setLocalizedData( $handle, $data ) {
		$this->setGlobalLocalizedData( $data );
	}

	/**
	 * Clears all global localized data.
	 */
	public function clearGlobalLocalizedData() {
		$this->globalLocalizedData = array();
		$this->isGlobalDataLocalized = false;
	}

	/**
	 * Gets the current global localized data.
	 *
	 * @return array The global localized data.
	 */
	public function getGlobalLocalizedData() {
		return $this->globalLocalizedData;
	}

	/**
	 * Sanitizes a handle.
	 *
	 * @param string $handle The handle to sanitize.
	 * @return string The sanitized handle.
	 */
	private function sanitizeHandle( $handle ) {
		// If handle doesn't already have the main dir prefix, add it
		if ( strpos( $handle, $this->mainDirName . '-' ) !== 0 ) {
			$handle = $this->mainDirName . '-' . $handle;
		}
		return sanitize_title( $handle );
	}

	/**
	 * Generates a handle for an asset.
	 *
	 * @param string $src The source file of the asset.
	 * @return string The generated handle.
	 */
	private function generateHandle( $src ) {
		// For external URLs, extract a meaningful name
		if ( $this->isExternalUrl( $src ) ) {
			$filename = basename( wp_parse_url( $src, PHP_URL_PATH ) );
			$name = pathinfo( $filename, PATHINFO_FILENAME );
			return sanitize_title( $this->mainDirName . '-' . $name );
		}

		return sanitize_title( $this->mainDirName . '-' . pathinfo( $src, PATHINFO_FILENAME ) );
	}

	/**
	 * Generates a version for an asset.
	 *
	 * @return int The generated version (current timestamp).
	 */
	private function generateVersion() {
		return time();
	}

	/**
	 * Gets the handle of an asset.
	 *
	 * @param object $asset The asset object.
	 * @return string The handle of the asset.
	 */
	public function getHandle( $asset ) {
		return $asset->handle;
	}

	/**
	 * Sets the handle of an asset.
	 *
	 * @param object $asset The asset object.
	 * @param string $handle The new handle.
	 */
	public function setHandle( $asset, $handle ) {
		$asset->handle = $handle;
	}

	/**
	 * Gets the version of an asset.
	 *
	 * @param object $asset The asset object.
	 * @return string The version of the asset.
	 */
	public function getVersion( $asset ) {
		return $asset->version;
	}

	/**
	 * Sets the version of an asset.
	 *
	 * @param object $asset The asset object.
	 * @param string $version The new version.
	 */
	public function setVersion( $asset, $version ) {
		$asset->version = $version;
	}

	/**
	 * Gets the source of an asset.
	 *
	 * @param object $asset The asset object.
	 * @return string The source of the asset.
	 */
	public function getSrc( $asset ) {
		return $asset->src;
	}

	/**
	 * Sets the source of an asset.
	 *
	 * @param object $asset The asset object.
	 * @param string $src The new source.
	 */
	public function setSrc( $asset, $src ) {
		$asset->src = $src;
	}

	/**
	 * Gets the dependencies of an asset.
	 *
	 * @param object $asset The asset object.
	 * @return array The dependencies of the asset.
	 */
	public function getDeps( $asset ) {
		return $asset->deps;
	}

	/**
	 * Sets the dependencies of an asset.
	 *
	 * @param object $asset The asset object.
	 * @param array  $deps The new dependencies.
	 */
	public function setDeps( $asset, $deps ) {
		$asset->deps = $deps;
	}

	/**
	 * Gets the in-footer status of an asset.
	 *
	 * @param object $asset The asset object.
	 * @return bool Whether the asset is enqueued in the footer.
	 */
	public function getInFooter( $asset ) {
		return $asset->inFooter;
	}

	/**
	 * Sets the in-footer status of an asset.
	 *
	 * @param object $asset The asset object.
	 * @param bool   $inFooter Whether to enqueue the asset in the footer.
	 */
	public function setInFooter( $asset, $inFooter ) {
		$asset->inFooter = $inFooter;
	}

	/**
	 * Gets the root directory.
	 *
	 * @return string The root directory.
	 */
	public function getRootDir() {
		return $this->rootDir;
	}

	/**
	 * Gets the main directory name.
	 *
	 * @return string The main directory name.
	 */
	public function getMainDirName() {
		return $this->mainDirName;
	}

	/**
	 * Sets the localized data prefix.
	 *
	 * @param string $localizePrefix The prefix for localized data.
	 */
	public function setLocalizedDataPrefix( $localizePrefix ) {
		$this->localizedDataPrefix = $localizePrefix . '_';
	}

	/**
	 * Gets the current localized data prefix.
	 *
	 * @return string The localized data prefix.
	 */
	public function getLocalizedDataPrefix() {
		return $this->localizedDataPrefix;
	}

	/**
	 * Checks if global data has been localized.
	 *
	 * @return bool True if data has been localized, false otherwise.
	 */
	public function isGlobalDataLocalized() {
		return $this->isGlobalDataLocalized;
	}
}
