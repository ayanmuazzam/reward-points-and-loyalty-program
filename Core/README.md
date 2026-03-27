# Core Framework Documentation

This document provides comprehensive documentation for the Core framework components used in the Store and Products Sync plugin. The Core framework provides a robust foundation for WordPress plugin development with modular, reusable components.

## Table of Contents

- [Architecture Overview](#architecture-overview)
- [Core Components](#core-components)
  - [Plugin Interface](#plugin-interface)
  - [BasePlugin](#baseplugin)
  - [Autoloader](#autoloader)
  - [Plugin Configuration](#plugin-configuration)
  - [Asset Management](#asset-management)
  - [AJAX Router](#ajax-router)
  - [View System](#view-system)
  - [Resource Management](#resource-management)
  - [Block System](#block-system)
  - [WooCommerce Settings](#woocommerce-settings)
  - [WooCommerce Settings Tab](#woocommerce-settings-tab)
- [Usage Examples](#usage-examples)
- [Best Practices](#best-practices)

## Architecture Overview

The Core framework follows modern PHP development principles including:

- **Namespace-based organization** (`YourPluginPrefix\Core`)
- **Interface-driven design** for consistent implementations
- **Singleton patterns** for resource management
- **MVC-like architecture** with View system
- **Dependency injection** through constructor parameters
- **Autoloading** for automatic class loading

## Core Components

### Plugin Interface

**File:** `PluginInterface.php`

Defines the contract for plugin functionality and lifecycle hooks.

```php
// Interface methods that must be implemented
public function onPluginsLoaded();    // WordPress 'plugins_loaded' hook
public function onInit();             // WordPress 'init' hook
public function onEnqueueScripts();   // Frontend scripts
public function onAdminEnqueueScripts(); // Admin scripts
public function onWpHead();           // <head> section modifications
public function onWpFooter();         // Footer modifications
public function onAdminMenu();        // Admin menu registration
public function onAdminInit();        // Admin initialization
public function onTheContent($content); // Content filtering
public function onAjaxCustomAction(); // AJAX handling
public function onActivate();         // Plugin activation
public function onDeactivate();       // Plugin deactivation
public function uninstall();          // Plugin uninstall
```

**Use Case:** Ensures consistent plugin lifecycle management across different plugin implementations.

### BasePlugin

**File:** `BasePlugin.php`

Abstract base class that implements `PluginInterface` and provides common plugin functionality.

**Key Features:**
- Automatic WordPress hook registration
- WordPress API wrappers
- Plugin lifecycle management
- Template methods for extensibility

**Usage Example:**
```php
class MyPlugin extends BasePlugin {
    public function __construct() {
        parent::__construct('my-plugin', '1.0.0');
    }
    
    public function onInit() {
        // Custom initialization logic
        $this->registerPostType('my_post_type', $args);
        $this->addShortcode('my_shortcode', [$this, 'shortcodeCallback']);
    }
    
    public function onAdminMenu() {
        // Add admin menu pages
    }
}
```

### Autoloader

**File:** `Autoloader.php`

PSR-4 compatible autoloader for automatic class loading based on namespace structure.

**Features:**
- Automatic class loading based on file structure
- Namespace-to-directory mapping
- Support for Core and plugin-specific classes
- WordPress plugin directory integration

**Usage:**
```php
// Automatically registers when included
require_once 'Core/Autoloader.php';

// Classes are now automatically loaded:
$instance = new YourPluginPrefix\Controllers\ProductSyncController();
> **Note:** ProductSyncController will be your class name.
$coreView = new YourPluginPrefix\Core\View('template-name');
```

**Directory Mapping:**
```
YourPluginPrefix\Core\         → /Core/
YourPluginPrefix\Controllers\  → /Controllers/
YourPluginPrefix\Models\       → /Models/
YourPluginPrefix\Blocks\       → /Blocks/
```

### Plugin Configuration

**File:** `Plugin.php`

Centralized plugin configuration management using `plugin.json`.

**Key Methods:**
```php
Plugin::namespace();        // Get plugin namespace
Plugin::prefix();          // Get plugin prefix
Plugin::getConfig($key);    // Get specific config value
Plugin::getPluginName();    // Get plugin directory name
Plugin::getPluginPath();    // Get full plugin path
Plugin::getPluginUrl();     // Get plugin URL
Plugin::getVersion();       // Get plugin version
```

**Example plugin.json:**
```json
{
    "namespace": "YourPluginPrefix",
    "prefix": "saps",
    "version": "1.0.0",
    "name": "Store and Products Sync",
    "description": "Sync products and orders between stores"
}
```

**Usage Example:**
```php
$namespace = Plugin::namespace(); // Returns "YourPluginPrefix\"
$version = Plugin::getVersion();  // Returns "1.0.0"
$config = Plugin::getConfig();    // Returns full config array
```

### Asset Management

**File:** `AssetManager.php`

Comprehensive asset management system for scripts, styles, and images.

**Key Features:**
- Automatic asset registration and enqueueing
- Support for local and external (CDN) assets
- Admin and frontend asset separation
- Automatic dependency management
- Script localization with AJAX URL injection

**Directory Structure:**
```
view/
├── adminhtml/
│   ├── web/
│   │   ├── css/
│   │   ├── js/
│   │   └── images/
│   └── templates/
└── frontend/
    ├── web/
    │   ├── css/
    │   ├── js/
    │   └── images/
    └── templates/
```

**Usage Examples:**

```php
$assetManager = new \YourNamespace\Core\AssetManager();

// Set localization prefix
$assetManager->setLocalizedDataPrefix('myPlugin');

// Local Assets
$assetManager->createAdminAsset('admin.js', ['jquery'], true);
$assetManager->createFrontendAsset('frontend.css');
$assetManager->createAdminAsset('admin.css');

// External Assets (CDN)
$assetManager->createExternalAdminAsset(
    'https://cdn.jsdelivr.net/npm/chart.js',
    'chartjs',
    [],
    '3.9.1',
    true
);

// Localized Data
$assetManager->setLocalizedData('admin.js', [
    'nonce' => wp_create_nonce('my_nonce'),
    'apiUrl' => rest_url('my-plugin/v1/')
]);

// Register and enqueue
$assetManager->registerAssets();
$assetManager->enqueueAdminAssets();
$assetManager->enqueueFrontendAssets();

// Static image methods
$adminImageUrl = AssetManager::getAdminImageUrl('logo.png');
$frontImageUrl = AssetManager::getFrontendImageUrl('icon.svg');
```

### AJAX Router

**File:** `AjaxRouter.php`

Centralized AJAX request routing system.

**Features:**
- Route registration for admin and frontend
- Automatic hook registration
- Class-based request handling
- Separation of admin and public AJAX actions

**Usage Example:**
```php
$router = new AjaxRouter();

// Register routes
$router->registerAdminRoute('save_settings', SettingsController::class, 'saveSettings');
$router->registerRoute('get_products', ProductController::class, 'getProducts');
$router->registerRoute('sync_product', ProductController::class, 'syncProduct');

// Initialize (usually called in plugin init)
$router->init();
```

**Controller Example:**
```php
class ProductController {
    public function getProducts($request) {
        // Verify nonce
        if (!wp_verify_nonce($request['nonce'], 'product_nonce')) {
            wp_send_json_error('Invalid nonce');
        }
        
        // Process request
        $products = get_posts(['post_type' => 'product']);
        wp_send_json_success($products);
    }
}
```

**Frontend JavaScript:**
```javascript
// Data automatically available through localization
const ajaxUrl = myPlugin_localizedData.ajaxUrl;

jQuery.post(ajaxUrl, {
    action: 'get_products',
    nonce: myPlugin_localizedData.nonce
}, function(response) {
    if (response.success) {
        console.log(response.data);
    }
});
```

### View System

**File:** `View.php`

Template rendering system for both admin and frontend views.

**Features:**
- Separation of admin and frontend templates
- Data passing to templates
- Static and instance methods
- Dot notation for nested templates
- Exception handling for missing templates

**Template Structure:**
```
view/
├── adminhtml/templates/
│   ├── settings/
│   │   ├── general.php
│   │   └── advanced.php
│   └── dashboard.php
└── frontend/templates/
    ├── shortcodes/
    │   └── product-list.php
    └── widgets/
        └── sync-status.php
```

**Usage Examples:**

```php
// Static methods
$adminHtml = View::admin('dashboard', ['stats' => $stats]);
$frontHtml = View::front('shortcodes.product-list', ['products' => $products]);

// Echo directly
View::adminEcho('settings.advanced', ['config' => $config]);
View::frontEcho('widgets.sync-status', ['status' => $status]);
```

**Template Example (settings/general.php):**
```php
<div class="settings-section">
    <h2><?php echo esc_html($title); ?></h2>
    <?php foreach ($settings as $key => $setting): ?>
        <div class="setting-field">
            <label><?php echo esc_html($setting['label']); ?></label>
            <input type="text" name="<?php echo esc_attr($key); ?>" 
                   value="<?php echo esc_attr($setting['value']); ?>">
        </div>
    <?php endforeach; ?>
</div>
```

### Block System

**File:** `BaseBlock.php`

Abstract base class for creating reusable blocks and shortcodes.

**Features:**
- Block-to-HTML rendering
- Shortcode integration
- Parameter handling
- Extensible design

**Implementation Example:**
```php
class ProductSyncBlock extends BaseBlock {
    public function toHtml($params = []) {
        return new View('blocks.product-sync', ['params' => $params]);
    }
    
    public function renderShortcode($attrs) {
        $params = shortcode_atts([
            'limit' => 10,
            'status' => 'all'
        ], $attrs);
        
        return $this->toHtml($params);
    }
}

// Usage
$block = new ProductSyncBlock();
$block->makeShortcode('product_sync');

// Shortcode: [product_sync limit="5" status="pending"]
```

### WooCommerce Settings

**File:** `Core/Woo/WooSettings.php`

Comprehensive settings management system specifically designed for WooCommerce integration.

**Features:**
- Singleton pattern for settings management
- Default settings with fallback
- Section-based updates
- Settings validation and sanitization
- Deep array key searching
- WordPress options integration

**Usage Examples:**

```php
// Get all settings
$settings = WooSettings::getSettings();
```

### WooCommerce Settings Tab

**File:** `Core/Woo/WooSettingsTab.php`

Provides a complete WooCommerce settings tab integration system for plugins.

**Key Features:**
- Automatic WooCommerce settings tab registration
- Section-based settings organization
- Field type registration and rendering
- Built-in form handling and validation
- Support for custom field types
- Settings persistence and retrieval
- Responsive admin interface

**Settings Configuration Array Structure:**

The settings are configured using a nested array structure where each setting contains metadata about its type, label, description, and value:

```php
$settings_array = [
    'section_name' => [
        'field_name' => [
            'value' => 'default_value',           // Current/default value
            'label' => 'Field Label',             // Display label
            'description' => 'Field description', // Help text
            'type' => 'field_type',              // Input type (text, checkbox, etc.)
            'tooltip' => 'Tooltip text',         // Optional tooltip
            'options' => [                       // For select/radio fields
                'option1' => 'Option 1 Label',
                'option2' => 'Option 2 Label'
            ]
        ]
    ]
];
```

**Complete Usage Example:**

```php
// 1. Initialize the settings tab in your main plugin class
public function YourFunctionName() {
    // Initialize in your plugin's init hook
    WooSettingsTab::init('store_and_products_sync', 'Store and Products Sync');
}

// 2. Settings configuration (from Configs.php) Path will be Etc/Configs.php

// EXT_SETTINGS_KEY is used as the option key to store and retrieve the corresponding WooTabSetting settings in the WordPress options table.
const EXT_SETTINGS_KEY = 'fme_par_settings'; 

public static function getDefaults() {
    return [
        'general_settings' => [
            'sync_type' => [
                'value' => 'Manual',
                'options' => [
                    'Automatic' => __('Automatic', 'reward-points-and-loyalty-program'),
                    'Manual' => __('Manual', 'reward-points-and-loyalty-program'),
                ],
                'label' => __('Sync Type', 'reward-points-and-loyalty-program'),
                'description' => __('Choose sync method', 'reward-points-and-loyalty-program'),
                'type' => 'radio',
                'tooltip' => __('Automatic uses cron, Manual triggers on edit', 'reward-points-and-loyalty-program'),
            ],
            'enable_cron' => [
                'value' => false,
                'label' => __('Enable Cron', 'reward-points-and-loyalty-program'),
                'description' => __('Enable automatic sync via cron', 'reward-points-and-loyalty-program'),
                'type' => 'checkbox',
            ],
            'field_selection_type' => [
                'value' => '',
                'label' => __('Field Selection Type', 'reward-points-and-loyalty-program'),
                'type' => 'select',
                'options' => [
                    'all_fields' => __('All Fields', 'reward-points-and-loyalty-program'),
                    'specific_fields' => __('Specific Fields', 'reward-points-and-loyalty-program'),
                ],
            ],
            'select_product_fields' => [
                'value' => [],
                'label' => __('Select Product Fields', 'reward-points-and-loyalty-program'),
                'type' => 'multi-select',
                'options' => [
                    'name' => __('Name', 'reward-points-and-loyalty-program'),
                    'description' => __('Description', 'reward-points-and-loyalty-program'),
                    'sku' => __('SKU', 'reward-points-and-loyalty-program'),
                    'stock_quantity' => __('Stock Quantity', 'reward-points-and-loyalty-program'),
                ],
            ],
        ],
        'sync_settings' => [
            'sync_frequency' => [
                'value' => '1',
                'label' => __('Sync Frequency (hours)', 'reward-points-and-loyalty-program'),
                'type' => 'text',
            ],
        ],
    ];
}
```

**Supported Field Types:**

```php
// Built-in field types
'text'         // Text input
'textarea'     // Textarea input  
'checkbox'     // Checkbox input
'radio'        // Radio buttons
'select'       // Dropdown select
'multi-select' // Multiple selection
'color'        // Color picker
'media_image'  // Media library image selector
'button'       // Action button
'placeholder'  // content/divider

// Custom field type registration, use this in main php file 
WooSettingsTab::RegisterCustomFieldType('custom_type', new \YourNamespace\Etc\CustomFields\CustomFieldClass());
```

**Settings Tab Integration in Plugin:**

```php
class Plugin extends BasePlugin {
    public function YourFunctionName() {
        // Get current settings
        $settings = WooSettings::getSettings()['general_settings(YourKey)'];
        
        // Initialize cron if enabled
        if ($settings['enable_cron(YourKey)']['value'] && $settings['sync_type(YourKey)']['value'] === 'Automatic') {
            $cronTime = (int) $settings['cron_time']['value'] ?? 10;
        }
        
        // Register the WooCommerce settings tab
        WooSettingsTab::init('store_and_products_sync', 'Store and Products Sync');
    }
}
```

**Advanced Features:**

```php
// Custom field type example
class CustomChoiceField extends \YourNamespace\Core\Woo\IWooField {
    public function render($field_data, $field_key, $section_key) {
        // Custom field rendering logic
        return '<div class="custom-choice-field">...</div>';
    }
}

// Register custom field
WooSettingsTab::RegisterCustomFieldType('choice', new \YourNamespace\Etc\CustomFields\CustomChoiceField());
```

**Settings Persistence:**

The WooSettingsTab automatically handles:
- Form submission and validation
- Data sanitization and security
- Settings saving to WordPress options
- Section-based updates
- Nonce verification
- Error handling and user feedback

**Benefits:**
- **Zero Configuration:** Just call `init()` with your settings array
- **Automatic UI Generation:** All form fields generated automatically
- **Type Safety:** Built-in validation for different field types
- **Extensible:** Easy to add custom field types
- **WooCommerce Native:** Seamlessly integrates with WooCommerce admin
- **Responsive Design:** Mobile-friendly admin interface
- **Internationalization Ready:** Full i18n support

This component significantly reduces the time needed to create professional WooCommerce plugin settings pages while maintaining consistency with WooCommerce's native admin interface.

### Complete Plugin Setup

```php
<?php
// Main plugin file: reward-points-and-loyalty-program.php

namespace YourPluginPrefix;

require_once __DIR__ . '/Core/Autoloader.php';

class YourClassName extends Core\BasePlugin {
    private $assetManager;
    private $ajaxRouter;
    
    public function __construct() {
        parent::__construct('reward-points-and-loyalty-program', '1.0.0');
        $this->initComponents();
    }
    
    private function initComponents() {
        $this->assetManager = new Core\AssetManager();
        $this->ajaxRouter = new Core\AjaxRouter();
        
        // Setup assets and AJAX routes
        $this->setupAssets();
        $this->setupAjaxRoutes();
    }
    
    public function onInit() {
        // Register post types
        ProductsOrdersSync::registerPostType();
        
        // Initialize WooCommerce settings tab
        $this->initializeSettingsAndCron();
    }
    
    public function initializeSettingsAndCron() {
        $settings = WooSettings::getSettings()['general_settings'];
        
        // Initialize cron if enabled
        if ($settings['enable_cron']['value'] && $settings['sync_type']['value'] === 'Automatic') {
            $cronTime = (int) $settings['cron_time']['value'] ?? 10;
            new CronSchedulerController($cronTime);
        }
        
        // Register WooCommerce settings tab
        WooSettingsTab::init('store_and_products_sync', 'Store and Products Sync');
    }
    
    public function onAdminInit() {
        $this->ajaxRouter->init();
    }
    
    public function onAdminEnqueueScripts() {
        $this->assetManager->enqueueAdminAssets();
    }
    
    private function setupAssets() {
        $this->assetManager->setLocalizedDataPrefix('saps');
        $this->assetManager->createAdminAsset('admin.js', ['jquery']);
        $this->assetManager->createAdminAsset('admin.css');
        $this->assetManager->registerAssets();
    }
    
    private function setupAjaxRoutes() {
        $this->ajaxRouter->registerAdminRoute(
            'sync_products', 
            Controllers\ProductSyncController::class, 
            'syncProducts'
        );
    }
}

// Initialize plugin
new StoreProductsSync();
```

### 1. Namespace Organization
```php
// Follow consistent namespace structure
YourPluginPrefix\Core\           // Core framework components
YourPluginPrefix\Controllers\    // Business logic controllers  
YourPluginPrefix\Models\         // Data models and resources
YourPluginPrefix\Blocks\         // UI blocks and components
YourPluginPrefix\Utils\          // Utility classes and helpers
```

### 2. Configuration Management
```php
// Use plugin.json for configuration
{
    "namespace": "YourPluginPrefix",
    "prefix": "saps",
    "version": "1.0.0"
}

// Access via Plugin class
$config = Plugin::getConfig();
```

### 3. Asset Organization
```php
// Keep assets organized by context
view/adminhtml/web/js/admin.js     // Admin-specific JavaScript
view/frontend/web/js/frontend.js   // Frontend JavaScript
view/adminhtml/web/css/admin.css   // Admin styles
```

This Core framework provides a solid foundation for WordPress plugin development with enterprise-level features and maintainable code structure. Each component is designed to be modular, testable, and extensible.
