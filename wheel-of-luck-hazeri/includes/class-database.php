<?php
/**
 * Database operations class
 */

if (!defined('ABSPATH')) {
    exit;
}

class WOL_Database {
    
    private static $table_name = 'wol_participants';
    
    public function __construct() {
        // Constructor can be used for hooks if needed
    }
    
    /**
     * Create database tables on plugin activation
     */
    public static function create_tables() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . self::$table_name;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            mobile varchar(15) NOT NULL,
            prize varchar(255) NOT NULL,
            date_time datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
            ip_address varchar(45) NOT NULL,
            PRIMARY KEY (id),
            KEY mobile (mobile),
            KEY date_time (date_time),
            KEY ip_address (ip_address)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Check if user already played today
     */
    public static function has_played_today($mobile, $ip_address) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . self::$table_name;
        $today = date('Y-m-d');
        
        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_name 
             WHERE (mobile = %s OR ip_address = %s) 
             AND DATE(date_time) = %s",
            $mobile, $ip_address, $today
        ));
        
        return $count > 0;
    }
    
    /**
     * Save participant data
     */
    public static function save_participant($name, $mobile, $prize, $ip_address) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . self::$table_name;
        
        $result = $wpdb->insert(
            $table_name,
            array(
                'name' => sanitize_text_field($name),
                'mobile' => sanitize_text_field($mobile),
                'prize' => sanitize_text_field($prize),
                'ip_address' => sanitize_text_field($ip_address),
                'date_time' => current_time('mysql')
            ),
            array('%s', '%s', '%s', '%s', '%s')
        );
        
        return $result !== false;
    }
    
    /**
     * Get all participants with pagination
     */
    public static function get_participants($limit = 20, $offset = 0, $search = '') {
        global $wpdb;
        
        $table_name = $wpdb->prefix . self::$table_name;
        
        $where_clause = '';
        if (!empty($search)) {
            $search = '%' . $wpdb->esc_like($search) . '%';
            $where_clause = $wpdb->prepare(" WHERE name LIKE %s OR mobile LIKE %s OR prize LIKE %s", $search, $search, $search);
        }
        
        $sql = "SELECT * FROM $table_name $where_clause ORDER BY date_time DESC LIMIT %d OFFSET %d";
        
        return $wpdb->get_results($wpdb->prepare($sql, $limit, $offset));
    }
    
    /**
     * Get total participants count
     */
    public static function get_participants_count($search = '') {
        global $wpdb;
        
        $table_name = $wpdb->prefix . self::$table_name;
        
        $where_clause = '';
        if (!empty($search)) {
            $search = '%' . $wpdb->esc_like($search) . '%';
            $where_clause = $wpdb->prepare(" WHERE name LIKE %s OR mobile LIKE %s OR prize LIKE %s", $search, $search, $search);
        }
        
        $sql = "SELECT COUNT(*) FROM $table_name $where_clause";
        
        return $wpdb->get_var($sql);
    }
    
    /**
     * Delete participant by ID
     */
    public static function delete_participant($id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . self::$table_name;
        
        return $wpdb->delete(
            $table_name,
            array('id' => $id),
            array('%d')
        );
    }
    
    /**
     * Get participant by ID
     */
    public static function get_participant($id) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . self::$table_name;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE id = %d",
            $id
        ));
    }
    
    /**
     * Get statistics
     */
    public static function get_statistics() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . self::$table_name;
        
        $stats = array();
        
        // Total participants
        $stats['total'] = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
        
        // Today's participants
        $today = date('Y-m-d');
        $stats['today'] = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_name WHERE DATE(date_time) = %s",
            $today
        ));
        
        // This week's participants
        $week_start = date('Y-m-d', strtotime('monday this week'));
        $stats['this_week'] = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_name WHERE DATE(date_time) >= %s",
            $week_start
        ));
        
        // This month's participants
        $month_start = date('Y-m-01');
        $stats['this_month'] = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_name WHERE DATE(date_time) >= %s",
            $month_start
        ));
        
        return $stats;
    }
}