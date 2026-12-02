<?php
namespace InferenceWorks\CategoryMerchandising;
defined( 'ABSPATH' ) || exit;
final class Installer {
    public static function install(): void {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( "CREATE TABLE {$wpdb->prefix}iwcat_positions (
            term_id bigint(20) unsigned NOT NULL,
            product_id bigint(20) unsigned NOT NULL,
            position int(10) unsigned NOT NULL,
            pinned tinyint(1) NOT NULL DEFAULT 0,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (term_id,product_id),
            KEY term_order (term_id,pinned,position)
        ) {$wpdb->get_charset_collate()};" );
        update_option( 'iwcat_db_version', IWCAT_VERSION, false );
        if ( ! wp_next_scheduled( 'iwcat_cleanup' ) ) { wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', 'iwcat_cleanup' ); }
    }
}
