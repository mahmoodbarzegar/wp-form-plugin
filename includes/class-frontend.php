<?php
namespace CFP;

if (!defined('ABSPATH')) exit;


class Frontend
{
    public static function init()
    {
        add_shortcode('cfp_form', [__CLASS__, 'shortcode']);
        add_action('init', [__CLASS__, 'maybe_handle_post']);
    }
    public static function shortcode() {
// show messages stored in transient
        $message = get_transient('cfp_message');
        if ($message) {
            delete_transient('cfp_message');
            echo '<div class="cfp-message">' . esc_html($message) . '</div>';
        }


        ob_start();
        ?>
        <form method="post" enctype="multipart/form-data">
            <p>
                <label for="cfp_full_name"><?php echo esc_html__('نام و نام خانوادگی', 'cfp'); ?></label><br>
                <input id="cfp_full_name" type="text" name="cfp_full_name" required>
            </p>
            <p>
                <label for="cfp_image"><?php echo esc_html__('آپلود عکس', 'cfp'); ?></label><br>
                <input id="cfp_image" type="file" name="cfp_image" accept="image/*" required>
            </p>
            <?php wp_nonce_field('cfp_form_action', 'cfp_form_nonce'); ?>
            <p>
                <input type="submit" name="cfp_submit" value="<?php echo esc_attr__('ارسال', 'cfp'); ?>">
            </p>
        </form>
        <?php
        return ob_get_clean();
    }


    public static function maybe_handle_post() {
        if (isset($_POST['cfp_submit'])) {
            self::handle_submission();
// Redirect to avoid resubmission
            wp_safe_redirect(remove_query_arg('cfp_message'));
            exit;
        }
    }


    public static function handle_submission() {
        if (!isset($_POST['cfp_form_nonce']) || !wp_verify_nonce($_POST['cfp_form_nonce'], 'cfp_form_action')) {
            set_transient('cfp_message', __('خطای امنیتی. لطفاً دوباره تلاش کنید.', 'cfp'), 5);
            return;
        }


        $full_name = isset($_POST['cfp_full_name']) ? sanitize_text_field($_POST['cfp_full_name']) : '';
        if (empty($full_name)) {
            set_transient('cfp_message', __('لطفاً نام کامل خود را وارد کنید.', 'cfp'), 5);
            return;
        }


// Validate upload
        if (empty($_FILES['cfp_image']) || empty($_FILES['cfp_image']['name'])) {
            set_transient('cfp_message', __('فایل تصویری ارسال نشده است.', 'cfp'), 5);
            return;
        }


        $file = $_FILES['cfp_image'];


// size limit (example 3 MB)
        $max_size = 3 * 1024 * 1024;
        if ($file['size'] > $max_size) {
            set_transient('cfp_message', __('حجم فایل بیش از حد مجاز است (3MB).', 'cfp'), 5);
            return;
        }


// allowed mime types
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $finfo = wp_check_filetype_and_ext($file['tmp_name'], $file['name']);
        if (empty($finfo['type']) || !in_array($finfo['type'], $allowed, true)) {
            set_transient('cfp_message', __('فرمت فایل معتبر نیست.', 'cfp'), 5);
            return;
        }


        if (!function_exists('wp_handle_upload')) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }


        $upload_overrides = ['test_form' => false];
        $movefile = wp_handle_upload($file, $upload_overrides);


        if (isset($movefile['error'])) {
            set_transient('cfp_message', sprintf(__('خطا در آپلود تصویر: %s', 'cfp'), $movefile['error']), 5);
            return;
        }


        $image_url = $movefile['url'];


// Insert into DB
        $id = Database::insert_entry([
            'full_name' => $full_name,
            'image_url' => $image_url,
            'submitted_at' => current_time('mysql'),
        ]);


        if ($id) {
            set_transient('cfp_message', __('فرم با موفقیت ثبت شد.', 'cfp'), 5);
        } else {
            set_transient('cfp_message', __('خطا در ذخیره اطلاعات.', 'cfp'), 5);
        }
    }
}