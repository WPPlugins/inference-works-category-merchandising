<?php
namespace InferenceWorks\CategoryMerchandising;
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Uninstall removes only this plugin's records, by exact name or strict format; deletions use WP APIs to invalidate persistent caches.
/**
 * Only data the plugin owns is removed: exact names, or generated names checked against a strict
 * whole-name format. No prefix/LIKE matching: a site's table prefix may itself start with "iwcat_"
 * (e.g. "iwcat_test_"), which puts core rows such as "{prefix}user_roles" inside any "iwcat_*" pattern.
 */
final class Uninstaller {
    /** Options of Free and Pro, by exact name. */
    const OPTIONS = array(
        'iwcat_settings', 'iwcat_keep_data', 'iwcat_db_version', 'iwcat_owned_tables', 'iwcat_task_hooks', 'iwcat_undo_keys',
        'iwcat_pro_settings', 'iwcat_pro_profiles', 'iwcat_pro_schema', 'iwcat_rules_schema', 'iwcat_campaign_schema', 'iwcat_campaign_terms',
        'iwcat_analytics_enabled', 'iwcat_analytics_schema', 'iwcat_attribution_days', 'iwcat_cloud_suggestions', 'iwcat_status_sync_page',
        'iwcat_weekly_enabled', 'iwcat_weekly_last', 'iwcat_weekly_lock', 'iwcat_weekly_scheduled_for', 'iwcat_weekly_sent', 'iwcat_weekly_state', 'iwcat_weekly_timezone',
    );
    /** Generated options (per category term); each pattern matches the whole name. */
    const OPTION_FORMATS = array( '/^iwcat_rebuild_(?:lock_)?[1-9][0-9]{0,19}$/D' );
    /** Undo history transient: iwcat_undo_{user id}_{term id}. */
    const UNDO_FORMAT = '/^iwcat_undo_(?:0|[1-9][0-9]{0,19})_[1-9][0-9]{0,19}$/D';
    /** Tables of Free and Pro without the WordPress prefix; Free also drops Pro tables after a downgrade. */
    const OWNED_TABLES = array( 'iwcat_positions', 'iwcat_scores', 'iwcat_rules', 'iwcat_campaigns', 'iwcat_campaign_items', 'iwcat_stats_daily', 'iwcat_revenue' );
    /** Scheduled hooks (WP-Cron and Action Scheduler group "iwcat"). */
    const TASK_HOOKS = array(
        'iwcat_cleanup', 'iwcat_cleanup_batch', 'iwcat_score_batch', 'iwcat_pro_daily', 'iwcat_campaign_boundary', 'iwcat_status_sync',
        'iwcat_attribution_order', 'iwcat_weekly_start', 'iwcat_weekly_batch',
    );
    /** Term meta keys, by exact name. */
    const TERM_META = array( 'iwcat_settings' );

    /**
     * Both Free installation paths and Pro share their data.
     */
    public static function other_edition_installed( string $main_file ): bool {
        if ( ! defined( 'WP_PLUGIN_DIR' ) ) {
            return false;
        }
        $dir = basename( dirname( $main_file ) );
        $paired = '-pro' === substr( $dir, -4 ) ? substr( $dir, 0, -4 ) : $dir . '-pro';
        foreach ( array_unique( array( $paired, 'inference-works-category-merchandising', 'inference-works-category-merchandising-for-woocommerce', 'inference-works-category-merchandising-for-woocommerce-pro' ) ) as $other ) {
            if ( $other !== $dir && is_file( WP_PLUGIN_DIR . '/' . $other . '/' . basename( $main_file ) ) ) {
                return true;
            }
        }
        return false;
    }

    public static function run(): void {
        $main_file = defined( 'WP_UNINSTALL_PLUGIN' ) ? WP_UNINSTALL_PLUGIN : ( defined( 'IWCAT_FILE' ) ? IWCAT_FILE : '' );
        if ( preg_match( '/^uninstall_(.+\.php)$/D', (string) current_filter(), $matches ) ) {
            $main_file = $matches[1];
        }
        if ( '' !== $main_file && self::other_edition_installed( $main_file ) ) {
            return;
        }
        foreach ( self::TASK_HOOKS as $hook ) {
            wp_clear_scheduled_hook( $hook );
            if ( function_exists( 'as_unschedule_all_actions' ) ) { as_unschedule_all_actions( $hook, null, 'iwcat' ); }
        }
        $names = self::stored_names();
        // Undo history is temporary and always removed; listed keys are trusted only in the exact format.
        $undo = array_merge( self::undo_keys( (array) get_option( 'iwcat_undo_keys', array() ) ), self::undo_keys( self::transient_keys( $names ) ) );
        foreach ( array_unique( $undo ) as $key ) { delete_transient( $key ); }
        delete_option( 'iwcat_undo_keys' );
        if ( get_option( 'iwcat_keep_data', false ) ) { return; }
        global $wpdb;
        foreach ( self::OWNED_TABLES as $table ) { $wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . $table ) ); }
        foreach ( array_merge( self::OPTIONS, self::generated_options( $names ) ) as $name ) { delete_option( $name ); }
        foreach ( self::TERM_META as $key ) { delete_metadata( 'term', 0, $key, '', true ); }
    }

    /**
     * Candidate option names. The anchored SQL pattern only preselects; every name is checked again in PHP.
     *
     * @return string[]
     */
    private static function stored_names(): array {
        global $wpdb;
        return (array) $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name REGEXP %s", '^(_transient_)?iwcat_(undo|rebuild)_[0-9a-z_]+$' ) );
    }

    /**
     * @param string[] $names Option names.
     * @return string[] Transient keys (without "_transient_").
     */
    private static function transient_keys( array $names ): array {
        $keys = array();
        foreach ( $names as $name ) { if ( 0 === strpos( (string) $name, '_transient_' ) ) { $keys[] = substr( (string) $name, 11 ); } }
        return $keys;
    }

    /**
     * Undo transient keys in the exact format (others, e.g. a foreign transient listed by mistake, are ignored).
     *
     * @param array $keys Candidate keys.
     * @return string[]
     */
    public static function undo_keys( array $keys ): array {
        return array_values( array_filter( array_map( 'strval', array_filter( $keys, 'is_string' ) ), static function ( $key ) { return (bool) preg_match( self::UNDO_FORMAT, $key ); } ) );
    }

    /**
     * Generated options in an owned format.
     *
     * @param string[] $names Option names.
     * @return string[]
     */
    public static function generated_options( array $names ): array {
        $out = array();
        foreach ( $names as $name ) {
            foreach ( self::OPTION_FORMATS as $format ) { if ( preg_match( $format, (string) $name ) ) { $out[] = (string) $name; break; } }
        }
        return array_values( array_unique( $out ) );
    }
}
