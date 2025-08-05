<?php
/**
 * Admin panel class
 */

if (!defined('ABSPATH')) {
    exit;
}

class WOL_Admin {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'handle_admin_actions'));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            'گردونه شانس',
            'گردونه شانس',
            'manage_options',
            'wheel-of-luck',
            array($this, 'admin_dashboard'),
            'dashicons-games',
            30
        );
        
        add_submenu_page(
            'wheel-of-luck',
            'داشبورد',
            'داشبورد',
            'manage_options',
            'wheel-of-luck',
            array($this, 'admin_dashboard')
        );
        
        add_submenu_page(
            'wheel-of-luck',
            'مدیریت جوایز',
            'مدیریت جوایز',
            'manage_options',
            'wheel-of-luck-prizes',
            array($this, 'admin_prizes')
        );
        
        add_submenu_page(
            'wheel-of-luck',
            'شرکت‌کنندگان',
            'شرکت‌کنندگان',
            'manage_options',
            'wheel-of-luck-participants',
            array($this, 'admin_participants')
        );
        
        add_submenu_page(
            'wheel-of-luck',
            'تنظیمات',
            'تنظیمات',
            'manage_options',
            'wheel-of-luck-settings',
            array($this, 'admin_settings')
        );
    }
    
    /**
     * Handle admin actions
     */
    public function handle_admin_actions() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        // Handle prize updates
        if (isset($_POST['update_prizes']) && wp_verify_nonce($_POST['_wpnonce'], 'wol_update_prizes')) {
            for ($i = 1; $i <= 12; $i++) {
                $prize = sanitize_text_field($_POST['prize_' . $i]);
                update_option('wol_prize_' . $i, $prize);
            }
            add_action('admin_notices', function() {
                echo '<div class="notice notice-success"><p>جوایز با موفقیت بروزرسانی شدند.</p></div>';
            });
        }
        
        // Handle settings update
        if (isset($_POST['update_settings']) && wp_verify_nonce($_POST['_wpnonce'], 'wol_update_settings')) {
            $daily_limit = isset($_POST['daily_limit_enabled']) ? 1 : 0;
            update_option('wol_daily_limit_enabled', $daily_limit);
            add_action('admin_notices', function() {
                echo '<div class="notice notice-success"><p>تنظیمات با موفقیت بروزرسانی شدند.</p></div>';
            });
        }
        
        // Handle participant deletion
        if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
            if (wp_verify_nonce($_GET['_wpnonce'], 'wol_delete_participant')) {
                WOL_Database::delete_participant(intval($_GET['id']));
                wp_redirect(admin_url('admin.php?page=wheel-of-luck-participants&deleted=1'));
                exit;
            }
        }
    }
    
    /**
     * Admin dashboard
     */
    public function admin_dashboard() {
        $stats = WOL_Database::get_statistics();
        ?>
        <div class="wrap">
            <h1>داشبورد گردونه شانس</h1>
            
            <div class="wol-admin-stats">
                <div class="wol-stat-box">
                    <h3>کل شرکت‌کنندگان</h3>
                    <span class="wol-stat-number"><?php echo $stats['total']; ?></span>
                </div>
                <div class="wol-stat-box">
                    <h3>امروز</h3>
                    <span class="wol-stat-number"><?php echo $stats['today']; ?></span>
                </div>
                <div class="wol-stat-box">
                    <h3>این هفته</h3>
                    <span class="wol-stat-number"><?php echo $stats['this_week']; ?></span>
                </div>
                <div class="wol-stat-box">
                    <h3>این ماه</h3>
                    <span class="wol-stat-number"><?php echo $stats['this_month']; ?></span>
                </div>
            </div>
            
            <div class="wol-admin-info">
                <h2>راهنمای استفاده</h2>
                <p>برای نمایش گردونه شانس در صفحات وردپرس، از شورت‌کد زیر استفاده کنید:</p>
                <code>[wheel_of_luck]</code>
                
                <h3>ویژگی‌های افزونه:</h3>
                <ul>
                    <li>ثبت نام کاربران با نام و شماره موبایل</li>
                    <li>محدودیت یک بار چرخش در روز</li>
                    <li>۱۲ جایزه قابل ویرایش</li>
                    <li>ذخیره اطلاعات در دیتابیس</li>
                    <li>رابط کاربری واکنش‌گرا</li>
                </ul>
            </div>
        </div>
        <?php
    }
    
    /**
     * Admin prizes management
     */
    public function admin_prizes() {
        ?>
        <div class="wrap">
            <h1>مدیریت جوایز</h1>
            
            <div class="wol-prizes-form">
                <form method="post" action="">
                    <?php wp_nonce_field('wol_update_prizes'); ?>
                    
                    <table class="form-table">
                        <?php for ($i = 1; $i <= 12; $i++): ?>
                            <tr>
                                <th scope="row">جایزه <?php echo $i; ?></th>
                                <td>
                                    <input type="text" name="prize_<?php echo $i; ?>" 
                                           value="<?php echo esc_attr(get_option('wol_prize_' . $i, 'جایزه ' . $i)); ?>" 
                                           class="regular-text" />
                                </td>
                            </tr>
                        <?php endfor; ?>
                    </table>
                    
                    <?php submit_button('بروزرسانی جوایز', 'primary', 'update_prizes'); ?>
                </form>
            </div>
            
            <div class="wol-admin-note">
                <h3>نکات مهم:</h3>
                <ul>
                    <li>جوایز به صورت تصادفی انتخاب می‌شوند</li>
                    <li>می‌توانید متن هر جایزه را تغییر دهید</li>
                    <li>برای جایزه‌های خالی، متن پیش‌فرض نمایش داده می‌شود</li>
                </ul>
            </div>
        </div>
        <?php
    }
    
    /**
     * Admin participants list
     */
    public function admin_participants() {
        $page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
        $per_page = 20;
        $offset = ($page - 1) * $per_page;
        
        $participants = WOL_Database::get_participants($per_page, $offset, $search);
        $total = WOL_Database::get_participants_count($search);
        $total_pages = ceil($total / $per_page);
        
        if (isset($_GET['deleted'])) {
            echo '<div class="notice notice-success"><p>شرکت‌کننده با موفقیت حذف شد.</p></div>';
        }
        ?>
        <div class="wrap">
            <h1>شرکت‌کنندگان</h1>
            
            <form method="get" action="">
                <input type="hidden" name="page" value="wheel-of-luck-participants" />
                <p class="search-box">
                    <input type="search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="جستجو..." />
                    <input type="submit" class="button" value="جستجو" />
                </p>
            </form>
            
            <?php if ($participants): ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th>نام</th>
                            <th>شماره موبایل</th>
                            <th>جایزه</th>
                            <th>تاریخ و ساعت</th>
                            <th>آی‌پی</th>
                            <th>عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($participants as $participant): ?>
                            <tr>
                                <td><?php echo esc_html($participant->name); ?></td>
                                <td><?php echo esc_html($participant->mobile); ?></td>
                                <td><?php echo esc_html($participant->prize); ?></td>
                                <td><?php echo esc_html(date_i18n('Y/m/d H:i', strtotime($participant->date_time))); ?></td>
                                <td><?php echo esc_html($participant->ip_address); ?></td>
                                <td>
                                    <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=wheel-of-luck-participants&action=delete&id=' . $participant->id), 'wol_delete_participant'); ?>" 
                                       class="button button-small button-link-delete" 
                                       onclick="return confirm('آیا مطمئن هستید؟')">حذف</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php if ($total_pages > 1): ?>
                    <div class="tablenav">
                        <div class="tablenav-pages">
                            <?php
                            echo paginate_links(array(
                                'base' => add_query_arg('paged', '%#%'),
                                'format' => '',
                                'prev_text' => 'قبلی',
                                'next_text' => 'بعدی',
                                'total' => $total_pages,
                                'current' => $page
                            ));
                            ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <p>هیچ شرکت‌کننده‌ای یافت نشد.</p>
            <?php endif; ?>
        </div>
        <?php
    }
    
    /**
     * Admin settings
     */
    public function admin_settings() {
        ?>
        <div class="wrap">
            <h1>تنظیمات</h1>
            
            <div class="wol-settings-form">
                <form method="post" action="">
                    <?php wp_nonce_field('wol_update_settings'); ?>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row">محدودیت روزانه</th>
                            <td>
                                <label>
                                    <input type="checkbox" name="daily_limit_enabled" value="1" 
                                           <?php checked(get_option('wol_daily_limit_enabled', 1), 1); ?> />
                                    فعال کردن محدودیت یک بار در روز
                                </label>
                                <p class="description">
                                    اگر فعال باشد، هر کاربر فقط یک بار در روز می‌تواند گردونه را بچرخاند.
                                </p>
                            </td>
                        </tr>
                    </table>
                    
                    <?php submit_button('ذخیره تنظیمات', 'primary', 'update_settings'); ?>
                </form>
            </div>
            
            <div class="wol-admin-info">
                <h2>اطلاعات افزونه</h2>
                <p><strong>نام:</strong> Wheel of Luck - حضوری</p>
                <p><strong>نسخه:</strong> 1.0</p>
                <p><strong>نویسنده:</strong> hoseinmos</p>
                
                <h3>شورت‌کد:</h3>
                <p>برای نمایش گردونه شانس از شورت‌کد زیر استفاده کنید:</p>
                <code>[wheel_of_luck]</code>
            </div>
        </div>
        <?php
    }
}