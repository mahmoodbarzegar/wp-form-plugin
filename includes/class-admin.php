<?php
namespace CFP;
if (!defined('ABSPATH')) exit;


class Admin {
    public static function init() {
        add_action('admin_menu', [__CLASS__, 'add_menu']);
        add_action('admin_init', [__CLASS__, 'maybe_handle_delete']);
    }

    public static function add_menu() {
        add_menu_page(
            __('فرم‌های ثبت‌شده', 'cfp'),
            __('فرم‌ها', 'cfp'),
            'manage_options',
            'cfp_entries',
            [__CLASS__, 'render_page'],
            'dashicons-list-view',
            6
        );
    }


    public static function maybe_handle_delete() {
        if (!current_user_can('manage_options')) return;
        if (isset($_GET['cfp_action']) && $_GET['cfp_action'] === 'delete' && isset($_GET['id'])) {
            $id = intval($_GET['id']);
            if (!isset($_GET['_wpnonce']) || !wp_verify_nonce($_GET['_wpnonce'], 'cfp_delete_' . $id)) {
                add_action('admin_notices', function() { echo '<div class="notice notice-error"><p>' . esc_html__('خطای امنیتی. حذف انجام نشد.', 'cfp') . '</p></div>'; });
                return;
            }


            $entry = Database::get_entry($id);
            if ($entry) {
// delete file from uploads
                if (!empty($entry->image_url)) {
                    $upload_dir = wp_upload_dir();
                    $file_path = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $entry->image_url);
                    if (file_exists($file_path)) {
                        @unlink($file_path);
                    }
                }
                Database::delete_entry($id);
                add_action('admin_notices', function() { echo '<div class="notice notice-success"><p>' . esc_html__('رکورد با موفقیت حذف شد.', 'cfp') . '</p></div>'; });
            }
        }
    }


    public static function render_page() {


        $search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
        $paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $per_page = 10;
        $offset = ($paged - 1) * $per_page;


        $entries = Database::get_entries(['search' => $search, 'offset' => $offset, 'limit' => $per_page]);
        $total = Database::count_entries($search);
        $total_pages = (int) ceil($total / $per_page);


        ?>
        <div class="wrap">
            <h1><?php echo esc_html__('لیست فرم‌های ثبت‌شده', 'cfp'); ?></h1>


            <form method="get" style="margin-bottom:20px;">
                <input type="hidden" name="page" value="cfp_entries">
                <input type="text" name="s" value="<?php echo esc_attr($search); ?>" placeholder="<?php echo esc_attr__('جستجو بر اساس نام یا نام خانوادگی', 'cfp'); ?>">
                <input type="submit" class="button" value="<?php echo esc_attr__('جستجو', 'cfp'); ?>">
            </form>


            <table class="wp-list-table widefat fixed striped">
                <thead>
                <tr>
                    <th><?php echo esc_html__('نام و نام خانوادگی', 'cfp'); ?></th>
                    <th><?php echo esc_html__('عکس', 'cfp'); ?></th>
                    <th><?php echo esc_html__('زمان ارسال', 'cfp'); ?></th>
                    <th><?php echo esc_html__('عملیات', 'cfp'); ?></th>
                </tr>
                </thead>
                <tbody>
                <?php if ($entries) : ?>
                    <?php foreach ($entries as $entry) :
                        $delete_url = wp_nonce_url(add_query_arg(['page' => 'cfp_entries', 'cfp_action' => 'delete', 'id' => $entry->id]), 'cfp_delete_' . $entry->id);
                        ?>
                        <tr>
                            <td><?php echo esc_html($entry->full_name); ?></td>
                            <td>
                                <?php if ($entry->image_url): ?>
                                    <img src="<?php echo esc_url($entry->image_url); ?>" style="max-width:80px; height:auto;">
                                <?php endif; ?>
                            </td>
                            <td><?php echo esc_html($entry->submitted_at); ?></td>
                            <td><a href="<?php echo esc_url($delete_url); ?>" onclick="return confirm('<?php echo esc_js(__('آیا مطمئن هستید می‌خواهید حذف کنید؟', 'cfp')); ?>');"><?php echo esc_html__('حذف', 'cfp'); ?></a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="4"><?php echo esc_html__('هیچ رکوردی یافت نشد.', 'cfp'); ?></td></tr>
                <?php endif; ?>
                </tbody>
            </table>


            <?php if ($total_pages > 1): ?>
                <div style="margin-top:20px;">
                    <?php
                    $base_url = remove_query_arg('paged');
                    for ($i = 1; $i <= $total_pages; $i++) {
                        if ($i == $paged) {
                            echo "<strong>$i</strong> ";
                        } else {
                            echo '<a href="' . esc_url(add_query_arg('paged', $i, $base_url)) . '">' . $i . '</a> ';
                        }
                    }
                    ?>
                </div>
            <?php endif; ?>


        </div>
        <?php
    }
}