<?php
/*
Plugin Name: Custom Form Plugin
Description: یک فرم ساده با نام و تصویر و ذخیره در جدول اختصاصی.
Version: 1.0
Author: Mahmood barzegar
*/

use CFP\Admin;
use CFP\Frontend;

if (!defined('ABSPATH')) exit; // جلوگیری از دسترسی مستقیم



// Plugin constants
define('CFP_VERSION', '1.0.0');
define('CFP_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('CFP_PLUGIN_URL', plugin_dir_url(__FILE__));


require_once plugin_dir_path(__FILE__) . 'includes/class-database.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-frontend.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-admin.php';

// فعال‌سازی
register_activation_hook(__FILE__, ['CFP\Database', 'install']);



add_action('plugins_loaded', function () {
    Frontend::init();
    if (is_admin()) {
        Admin::init();
    }
});


// Activation / Deactivation hooks
register_activation_hook(__FILE__, ['CFP\\Database', 'install']);
register_deactivation_hook(__FILE__, ['CFP\\Database', 'maybe_flush_rewrites']);

