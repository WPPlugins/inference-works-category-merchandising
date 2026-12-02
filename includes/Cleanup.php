<?php
namespace InferenceWorks\CategoryMerchandising;
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Owned positions table maintenance; mutations invalidate WP/WC query caches.

final class Cleanup {
    public static function register(): void {
        add_action( 'before_delete_post', array( __CLASS__, 'product_deleted' ) );
        add_action( 'delete_product_cat', array( __CLASS__, 'category_deleted' ) );
        add_action( 'set_object_terms', array( __CLASS__, 'terms_changed' ), 20, 6 );
        add_action( 'iwcat_cleanup', array( __CLASS__, 'run' ) );
        add_action( 'iwcat_cleanup_batch', array( __CLASS__, 'run' ) );
    }
    public static function product_deleted( int $id ): void {
        if ( get_post_type( $id ) !== 'product' ) { return; }
        global $wpdb; $wpdb->delete( $wpdb->prefix . 'iwcat_positions', array( 'product_id' => $id ), array( '%d' ) ); Repository::invalidate();
    }
    public static function category_deleted( int $term ): void {
        global $wpdb; $wpdb->delete( $wpdb->prefix . 'iwcat_positions', array( 'term_id' => $term ), array( '%d' ) ); Repository::invalidate();
    }
    public static function clean_term( int $term ): int {
        global $wpdb;
        $object = get_term( $term, 'product_cat' );
        if ( ! $object instanceof \WP_Term ) { return (int) $wpdb->delete( $wpdb->prefix . 'iwcat_positions', array( 'term_id' => $term ), array( '%d' ) ); }
        $children = get_term_children( $term, 'product_cat' );
        $terms = array_merge( array( $term ), is_wp_error( $children ) ? array() : $children );
        $list = implode( ',', array_map( 'absint', $terms ) );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $list contains only absint category identifiers; category term is prepared separately.
        return (int) $wpdb->query( $wpdb->prepare( "DELETE pos FROM {$wpdb->prefix}iwcat_positions pos LEFT JOIN {$wpdb->posts} p ON p.ID=pos.product_id WHERE pos.term_id=%d AND (p.ID IS NULL OR p.post_type<>'product' OR NOT EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id=tr.term_taxonomy_id WHERE tr.object_id=pos.product_id AND tt.taxonomy='product_cat' AND tt.term_id IN ($list)))", $term ) );
    }
    public static function run( int $after = 0 ): void {
        global $wpdb;
        $terms = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT term_id FROM {$wpdb->prefix}iwcat_positions WHERE term_id>%d ORDER BY term_id LIMIT 50", $after ) );
        foreach ( $terms as $term ) { self::clean_term( (int) $term ); }
        if ( count( $terms ) === 50 ) { wp_schedule_single_event( time() + 10, 'iwcat_cleanup_batch', array( (int) end( $terms ) ) ); }
        Repository::invalidate();
    }
    public static function terms_changed( int $id, $terms, array $tt_ids, string $taxonomy, bool $append, array $old_tt_ids ): void {
        if ( $taxonomy !== 'product_cat' || get_post_type( $id ) !== 'product' ) { return; }
        global $wpdb;
        $existing = $wpdb->get_col( $wpdb->prepare( "SELECT term_id FROM {$wpdb->prefix}iwcat_positions WHERE product_id=%d", $id ) );
        foreach ( $existing as $term ) { self::clean_term( (int) $term ); }
        $added = array_diff( $tt_ids, $old_tt_ids );
        if ( $added ) {
            $tt_list = implode( ',', array_map( 'absint', $added ) );
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $tt_list is built exclusively from absint identifiers supplied by the WordPress taxonomy hook.
            $categories = $wpdb->get_col( "SELECT term_id FROM {$wpdb->term_taxonomy} WHERE taxonomy='product_cat' AND term_taxonomy_id IN ($tt_list)" );
            $all = array();
            foreach ( $categories as $term ) { $all = array_merge( $all, array( (int) $term ), array_map( 'intval', get_ancestors( (int) $term, 'product_cat', 'taxonomy' ) ) ); }
            foreach ( array_unique( $all ) as $term ) {
                if ( Settings::get( $term )['new_products'] !== 'start' || ! Repository::rows( $term ) || in_array( $term, array_map( 'intval', $existing ), true ) ) { continue; }
                try {
                    Repository::locked( $term, Repository::revision( $term ), function ( $rows ) use ( $id ) {
                        foreach ( $rows as &$row ) { ++$row['position']; } unset( $row );
                        array_unshift( $rows, array( 'product_id' => $id, 'position' => 1, 'pinned' => 0 ) );
                        return $rows;
                    } );
                } catch ( \RuntimeException $e ) { /* Concurrent editor won; product remains in fallback. */ }
            }
        }
        Repository::invalidate();
    }
}
