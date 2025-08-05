<?php
/**
 * Plugin Name: Wheel of Luck - حضوری
 * Plugin URI: https://github.com/hoseinmos/wheel-of-luck-hazeri
 * Description: گردونه شانس برای فروشگاه حضوری با قابلیت ثبت نام و برندگی روزانه
 * Version: 1.0
 * Author: hoseinmos
 * Author URI: https://github.com/hoseinmos
 * Text Domain: wheel-of-luck-hazeri
 * Domain Path: /languages
 * License: GPL v2 or later
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('WOL_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WOL_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('WOL_VERSION', '1.0');

class WheelOfLuckHazeri {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    public function init() {
        // Load text domain for translations
        load_plugin_textdomain('wheel-of-luck-hazeri', false, dirname(plugin_basename(__FILE__)) . '/languages');
        
        // Initialize components
        $this->includes();
        $this->init_hooks();
    }
    
    private function includes() {
        require_once WOL_PLUGIN_PATH . 'includes/class-database.php';
        require_once WOL_PLUGIN_PATH . 'includes/class-shortcode.php';
        require_once WOL_PLUGIN_PATH . 'includes/class-admin.php';
        require_once WOL_PLUGIN_PATH . 'includes/class-ajax.php';
    }
    
    private function init_hooks() {
        // Enqueue scripts and styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        
        // Initialize classes
        new WOL_Database();
        new WOL_Shortcode();
        new WOL_Admin();
        new WOL_Ajax();
    }
    
    public function enqueue_scripts() {
        wp_enqueue_script('wol-winwheel', WOL_PLUGIN_URL . 'assets/js/Winwheel.js', array('jquery'), WOL_VERSION, true);
        wp_enqueue_script('wol-tweenmax', WOL_PLUGIN_URL . 'assets/js/TweenMax.min.js', array(), WOL_VERSION, true);
        wp_enqueue_script('wol-main', WOL_PLUGIN_URL . 'assets/js/main.js', array('jquery', 'wol-winwheel', 'wol-tweenmax'), WOL_VERSION, true);
        wp_enqueue_style('wol-style', WOL_PLUGIN_URL . 'assets/css/style.css', array(), WOL_VERSION);
        
        // Localize script for AJAX
        wp_localize_script('wol-main', 'wol_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wol_nonce'),
            'messages' => array(
                'name_required' => 'لطفاً نام خود را وارد کنید',
                'mobile_required' => 'لطفاً شماره موبایل خود را وارد کنید',
                'mobile_invalid' => 'شماره موبایل باید با فرمت 09xxxxxxxxx باشد',
                'already_played' => 'شما امروز قبلاً گردونه را چرخانده‌اید!',
                'error_occurred' => 'خطایی رخ داده است. لطفاً دوباره تلاش کنید.',
                'congratulations' => 'تبریک! شما برنده شدید:'
            )
        ));
    }
    
    public function admin_enqueue_scripts($hook) {
        if (strpos($hook, 'wheel-of-luck') !== false) {
            wp_enqueue_style('wol-admin-style', WOL_PLUGIN_URL . 'assets/css/admin.css', array(), WOL_VERSION);
            wp_enqueue_script('wol-admin-script', WOL_PLUGIN_URL . 'assets/js/admin.js', array('jquery'), WOL_VERSION, true);
        }
    }
    
    public function activate() {
        // Create database tables
        WOL_Database::create_tables();
        
        // Set default prizes
        $this->set_default_prizes();
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    public function deactivate() {
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    private function set_default_prizes() {
        $default_prizes = array(
            'جایزه ۱۰۰ هزار تومانی',
            'تخفیف ۵۰ درصد',
            'جایزه ۵۰ هزار تومانی',
            'تخفیف ۳۰ درصد',
            'جایزه ۲۰ هزار تومانی',
            'تخفیف ۲۰ درصد',
            'جایزه ۱۰ هزار تومانی',
            'تخفیف ۱۰ درصد',
            'جایزه ۵ هزار تومانی',
            'هدیه ویژه',
            'امتیاز طلایی',
            'متأسفانه برنده نشدید'
        );
        
        foreach ($default_prizes as $index => $prize) {
            update_option('wol_prize_' . ($index + 1), $prize);
        }
        
        // Set daily limit as enabled by default
        update_option('wol_daily_limit_enabled', 1);
    }
}

// Initialize the plugin
new WheelOfLuckHazeri();