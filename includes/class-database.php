<?php
namespace CFP;
class Database {
    protected static $table_name;
    public static function get_table_name() {
        global $wpdb;
        if (!self::$table_name) {
            self::$table_name = $wpdb->prefix . 'cfp_entries';
        }
        return self::$table_name;
    }

    public static function install() {

        global $wpdb;
        $table_name = self::get_table_name();
        $charset_collate = $wpdb->get_charset_collate();


        $sql = "CREATE TABLE $table_name (
id mediumint(9) NOT NULL AUTO_INCREMENT,
full_name varchar(255) NOT NULL,
image_url varchar(255) NOT NULL,
submitted_at datetime NOT NULL,
PRIMARY KEY (id)
) $charset_collate;";


        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    public static function drop_table() {
        global $wpdb;
        $wpdb->query('DROP TABLE IF EXISTS ' . self::get_table_name());
    }


    public static function insert_entry($data = []) {
        global $wpdb;
        $table = self::get_table_name();
        $defaults = [
            'full_name' => '',
            'image_url' => '',
            'submitted_at' => current_time('mysql'),
        ];
        $data = wp_parse_args($data, $defaults);
        $wpdb->insert($table, $data);
        return $wpdb->insert_id;
    }

    public static function delete_entry($id) {
        global $wpdb;
        $table = self::get_table_name();
        return $wpdb->delete($table, ['id' => intval($id)]);
    }


    public static function get_entry($id) {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::get_table_name() . ' WHERE id = %d', intval($id)));
    }

    public static function get_entries($args = []) {
        global $wpdb;
        $defaults = [
            'search' => '',
            'offset' => 0,
            'limit' => 10,
        ];
        $args = wp_parse_args($args, $defaults);


        $where = '';
        $params = [];
        if (!empty($args['search'])) {
            $where = "WHERE full_name LIKE %s";
            $params[] = '%' . $wpdb->esc_like($args['search']) . '%';
        }


        $sql = $wpdb->prepare('SELECT * FROM ' . self::get_table_name() . " $where ORDER BY submitted_at DESC LIMIT %d, %d", array_merge($params, [intval($args['offset']), intval($args['limit'])]));
        return $wpdb->get_results($sql);
    }


    public static function count_entries($search = '') {
        global $wpdb;
        $where = '';
        $params = [];
        if (!empty($search)) {
            $where = 'WHERE full_name LIKE %s';
            $params[] = '%' . $wpdb->esc_like($search) . '%';
        }
        if ($where) {
            return intval($wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . self::get_table_name() . ' ' . $where, $params)));
        }
        return intval($wpdb->get_var('SELECT COUNT(*) FROM ' . self::get_table_name()));
    }

    // Optional: called on deactivation if needed
    public static function maybe_flush_rewrites() {
// placeholder if you used custom rewrite rules
    }
}