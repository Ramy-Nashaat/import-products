<?php
/**
 * Plugin Name: Products Import AI
 * Description: استيراد المنتجات من ملفات Excel وتوليد صور بالذكاء الاصطناعي وعرضها بشكل احترافي
 * Version: 1.0.4
 * Author: LetsBot
 * Text Domain: products-import-ai
 * Domain Path: /languages
 * Requires PHP: 8.0
 */

defined('ABSPATH') || exit;

define('PAI_VERSION', '1.0.4');
define('PAI_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('PAI_PLUGIN_URL', plugin_dir_url(__FILE__));
define('PAI_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Composer autoload.
if (file_exists(PAI_PLUGIN_DIR . 'vendor/autoload.php')) {
    require_once PAI_PLUGIN_DIR . 'vendor/autoload.php';
}

require_once PAI_PLUGIN_DIR . 'includes/class-product-cpt.php';
require_once PAI_PLUGIN_DIR . 'includes/class-excel-reader.php';
require_once PAI_PLUGIN_DIR . 'includes/class-ai-generator.php';
require_once PAI_PLUGIN_DIR . 'includes/class-admin.php';
require_once PAI_PLUGIN_DIR . 'includes/class-shortcode.php';

/**
 * Boot the plugin.
 */
function pai_init(): void
{
    PAI\Product_CPT::register();
    PAI\Admin::init();
    PAI\Shortcode::init();
}
add_action('init', 'pai_init');

/**
 * Enqueue admin assets.
 */
function pai_admin_assets(string $hook): void
{
    if (strpos($hook, 'products-import-ai') === false) {
        return;
    }
    wp_enqueue_media();
    wp_enqueue_style('pai-admin', PAI_PLUGIN_URL . 'assets/css/admin.css', [], PAI_VERSION);
    wp_enqueue_script('pai-admin', PAI_PLUGIN_URL . 'assets/js/admin.js', ['jquery'], PAI_VERSION, true);
    wp_localize_script('pai-admin', 'PAI', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('pai_nonce'),
        'strings'  => [
            'uploading'   => __('جاري رفع الملف...', 'products-import-ai'),
            'parsing'     => __('جاري قراءة الملف...', 'products-import-ai'),
            'generating'  => __('جاري توليد الصور...', 'products-import-ai'),
            'done'        => __('تم بنجاح!', 'products-import-ai'),
            'error'       => __('حدث خطأ', 'products-import-ai'),
            'confirm'     => __('هل تريد استيراد هذه المنتجات؟', 'products-import-ai'),
        ],
    ]);
}
add_action('admin_enqueue_scripts', 'pai_admin_assets');

/**
 * Enqueue frontend assets.
 */
function pai_frontend_assets(): void
{
    if (!is_singular() && !has_shortcode(get_post()->post_content ?? '', 'pai_products')) {
        return;
    }
    wp_enqueue_style('pai-frontend', PAI_PLUGIN_URL . 'assets/css/frontend.css', [], PAI_VERSION);
    wp_enqueue_script('pai-frontend', PAI_PLUGIN_URL . 'assets/js/frontend.js', [], PAI_VERSION, true);
}
add_action('wp_enqueue_scripts', 'pai_frontend_assets');

/**
 * Activation hook – flush rewrite rules.
 */
function pai_activate(): void
{
    PAI\Product_CPT::register();
    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'pai_activate');
