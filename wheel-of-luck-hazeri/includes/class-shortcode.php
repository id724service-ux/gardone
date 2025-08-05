<?php
/**
 * Shortcode handler class
 */

if (!defined('ABSPATH')) {
    exit;
}

class WOL_Shortcode {
    
    public function __construct() {
        add_shortcode('wheel_of_luck', array($this, 'render_shortcode'));
    }
    
    /**
     * Render the wheel of luck shortcode
     */
    public function render_shortcode($atts) {
        $atts = shortcode_atts(array(
            'class' => 'wol-container'
        ), $atts);
        
        ob_start();
        ?>
        <div class="<?php echo esc_attr($atts['class']); ?>" id="wol-main-container">
            <!-- Registration Form -->
            <div id="wol-registration-form" class="wol-form-container">
                <div class="wol-form-header">
                    <h2>گردونه شانس</h2>
                    <p>برای شرکت در قرعه‌کشی، اطلاعات خود را وارد کنید</p>
                </div>
                
                <form id="wol-register-form" class="wol-form">
                    <div class="wol-form-group">
                        <label for="wol-name">نام *</label>
                        <input type="text" id="wol-name" name="name" required placeholder="نام خود را وارد کنید">
                    </div>
                    
                    <div class="wol-form-group">
                        <label for="wol-mobile">شماره موبایل *</label>
                        <input type="tel" id="wol-mobile" name="mobile" required placeholder="09xxxxxxxxx" maxlength="11">
                    </div>
                    
                    <div class="wol-form-group">
                        <button type="submit" class="wol-btn wol-btn-primary">
                            <span class="wol-btn-text">شروع بازی</span>
                            <span class="wol-btn-loading" style="display: none;">در حال بررسی...</span>
                        </button>
                    </div>
                    
                    <div id="wol-form-message" class="wol-message" style="display: none;"></div>
                </form>
            </div>
            
            <!-- Wheel Container -->
            <div id="wol-wheel-container" class="wol-wheel-container" style="display: none;">
                <div class="wol-wheel-header">
                    <h2>گردونه شانس</h2>
                    <p id="wol-welcome-message">خوش آمدید! روی دکمه چرخش کلیک کنید</p>
                </div>
                
                <div class="wol-wheel-wrapper">
                    <canvas id="wol-canvas" width="400" height="400"></canvas>
                    <div class="wol-wheel-pointer"></div>
                </div>
                
                <div class="wol-wheel-controls">
                    <button id="wol-spin-btn" class="wol-btn wol-btn-spin">
                        <span class="wol-btn-text">چرخش گردونه</span>
                        <span class="wol-btn-loading" style="display: none;">در حال چرخش...</span>
                    </button>
                </div>
                
                <div id="wol-result-container" class="wol-result-container" style="display: none;">
                    <div class="wol-result-content">
                        <h3>نتیجه قرعه‌کشی</h3>
                        <div id="wol-prize-display" class="wol-prize-display"></div>
                        <p class="wol-result-note">لطفاً این صفحه را به فروشنده نشان دهید</p>
                        <button id="wol-reset-btn" class="wol-btn wol-btn-secondary">بازی مجدد فردا</button>
                    </div>
                </div>
            </div>
            
            <!-- Loading Overlay -->
            <div id="wol-loading-overlay" class="wol-loading-overlay" style="display: none;">
                <div class="wol-spinner"></div>
                <p>در حال بارگذاری...</p>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Get prizes for JavaScript
     */
    public static function get_prizes_for_js() {
        $prizes = array();
        $colors = array(
            '#FF6B6B', '#4ECDC4', '#45B7D1', '#96CEB4', 
            '#FECA57', '#FF9FF3', '#54A0FF', '#5F27CD',
            '#00D2D3', '#FF9F43', '#EE5A24', '#0ABDE3'
        );
        
        for ($i = 1; $i <= 12; $i++) {
            $prize_text = get_option('wol_prize_' . $i, 'جایزه ' . $i);
            $prizes[] = array(
                'fillStyle' => $colors[($i - 1) % count($colors)],
                'text' => $prize_text,
                'textFillStyle' => '#FFFFFF',
                'textFontSize' => 14
            );
        }
        
        return $prizes;
    }
}