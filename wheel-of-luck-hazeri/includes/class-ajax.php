<?php
/**
 * AJAX handler class
 */

if (!defined('ABSPATH')) {
    exit;
}

class WOL_Ajax {
    
    public function __construct() {
        add_action('wp_ajax_wol_register', array($this, 'handle_registration'));
        add_action('wp_ajax_nopriv_wol_register', array($this, 'handle_registration'));
        
        add_action('wp_ajax_wol_spin', array($this, 'handle_spin'));
        add_action('wp_ajax_nopriv_wol_spin', array($this, 'handle_spin'));
        
        add_action('wp_ajax_wol_get_prizes', array($this, 'get_prizes'));
        add_action('wp_ajax_nopriv_wol_get_prizes', array($this, 'get_prizes'));
    }
    
    /**
     * Handle user registration
     */
    public function handle_registration() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'wol_nonce')) {
            wp_die('Security check failed');
        }
        
        $name = sanitize_text_field($_POST['name']);
        $mobile = sanitize_text_field($_POST['mobile']);
        $ip_address = $this->get_client_ip();
        
        // Validate input
        $validation = $this->validate_registration($name, $mobile);
        if (!$validation['valid']) {
            wp_send_json_error($validation['message']);
        }
        
        // Check if daily limit is enabled and user already played today
        $daily_limit_enabled = get_option('wol_daily_limit_enabled', 1);
        if ($daily_limit_enabled && WOL_Database::has_played_today($mobile, $ip_address)) {
            wp_send_json_error('شما امروز قبلاً گردونه را چرخانده‌اید! فردا دوباره تلاش کنید.');
        }
        
        // Store user data in session/transient for later use
        set_transient('wol_user_' . md5($ip_address), array(
            'name' => $name,
            'mobile' => $mobile,
            'ip_address' => $ip_address
        ), 3600); // 1 hour expiration
        
        wp_send_json_success(array(
            'message' => 'ثبت نام موفقیت‌آمیز بود',
            'name' => $name
        ));
    }
    
    /**
     * Handle wheel spin
     */
    public function handle_spin() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'wol_nonce')) {
            wp_die('Security check failed');
        }
        
        $ip_address = $this->get_client_ip();
        $user_data = get_transient('wol_user_' . md5($ip_address));
        
        if (!$user_data) {
            wp_send_json_error('اطلاعات کاربری یافت نشد. لطفاً دوباره ثبت نام کنید.');
        }
        
        // Check daily limit again
        $daily_limit_enabled = get_option('wol_daily_limit_enabled', 1);
        if ($daily_limit_enabled && WOL_Database::has_played_today($user_data['mobile'], $ip_address)) {
            wp_send_json_error('شما امروز قبلاً گردونه را چرخانده‌اید!');
        }
        
        // Get random prize
        $prize_number = rand(1, 12);
        $prize_text = get_option('wol_prize_' . $prize_number, 'جایزه ' . $prize_number);
        
        // Save to database
        $saved = WOL_Database::save_participant(
            $user_data['name'],
            $user_data['mobile'],
            $prize_text,
            $ip_address
        );
        
        if (!$saved) {
            wp_send_json_error('خطا در ذخیره اطلاعات. لطفاً دوباره تلاش کنید.');
        }
        
        // Delete transient data
        delete_transient('wol_user_' . md5($ip_address));
        
        wp_send_json_success(array(
            'prize_number' => $prize_number,
            'prize_text' => $prize_text,
            'message' => 'تبریک! شما برنده شدید: ' . $prize_text
        ));
    }
    
    /**
     * Get prizes for wheel
     */
    public function get_prizes() {
        $prizes = WOL_Shortcode::get_prizes_for_js();
        wp_send_json_success($prizes);
    }
    
    /**
     * Validate registration data
     */
    private function validate_registration($name, $mobile) {
        if (empty($name)) {
            return array('valid' => false, 'message' => 'لطفاً نام خود را وارد کنید');
        }
        
        if (empty($mobile)) {
            return array('valid' => false, 'message' => 'لطفاً شماره موبایل خود را وارد کنید');
        }
        
        // Validate mobile format (09xxxxxxxxx)
        if (!preg_match('/^09\d{9}$/', $mobile)) {
            return array('valid' => false, 'message' => 'شماره موبایل باید با فرمت 09xxxxxxxxx باشد');
        }
        
        return array('valid' => true);
    }
    
    /**
     * Get client IP address
     */
    private function get_client_ip() {
        $ip_keys = array('HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR');
        
        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }
        
        return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
    }
}