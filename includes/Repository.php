<?php
namespace InferenceWorks\CategoryMerchandising;
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Owned transactional table; revision reads must observe concurrent writers rather than a stale object cache.
// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Bounded category ID query, required for membership validation and a server-side move across pages.

final class Repository {
    public static function term( int $term ): \WP_Term {
        $object = get_term( $term, 'product_cat' );
        if ( ! $object instanceof \WP_Term ) { throw new \InvalidArgumentException( esc_html__( 'Invalid category.', 'inference-works-category-merchandising' ) ); }
        return $object;
    }
    public static function rows( int $term ): array {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare( "SELECT product_id,position,pinned FROM {$wpdb->prefix}iwcat_positions WHERE term_id=%d ORDER BY position,product_id", $term ), ARRAY_A );
    }
    public static function revision( int $term ): string { return hash( 'sha256', wp_json_encode( self::rows( $term ) ) ); }
    public static function ids( int $term ): array {
        self::term( $term );
        $q = new \WP_Query( array( 'post_type' => 'product', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => -1, 'no_found_rows' => true, 'orderby' => 'menu_order title', 'order' => 'ASC', 'iwcat_term' => $term, 'tax_query' => array( array( 'taxonomy' => 'product_cat', 'terms' => $term ) ) ) );
        return array_map( 'intval', $q->posts );
    }
    public static function invalidate(): void {
        wp_cache_set_posts_last_changed();
        if ( class_exists( '\WC_Cache_Helper' ) ) { \WC_Cache_Helper::get_transient_version( 'product', true ); }
        if ( class_exists( '\WC_Cache_Helper' ) ) { \WC_Cache_Helper::get_transient_version( 'product_query', true ); }
        do_action( 'iwcat_order_changed' );
    }
    /** Atomic replacement, with packets of at most 200 rows. Caller owns the category lock. */
    public static function replace( int $term, array $rows ): void {
        global $wpdb;
        $table = $wpdb->prefix . 'iwcat_positions';
        if ( false === $wpdb->query( 'START TRANSACTION' ) ) { throw new \RuntimeException( esc_html__( 'Could not start saving.', 'inference-works-category-merchandising' ) ); }
        try {
            if ( false === $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE term_id=%d', $table, $term ) ) ) { throw new \RuntimeException( esc_html__( 'Could not remove the previous order.', 'inference-works-category-merchandising' ) ); }
            foreach ( array_chunk( $rows, 200 ) as $chunk ) {
                $values = array(); $parameters = array( $table );
                foreach ( $chunk as $row ) { $values[] = '(%d,%d,%d,%d,%s)'; array_push( $parameters, $term, $row['product_id'], $row['position'], $row['pinned'], current_time( 'mysql', true ) ); }
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only fixed placeholders are concatenated; every value and table identifier is passed to prepare.
                if ( false === $wpdb->query( $wpdb->prepare( 'INSERT INTO %i (term_id,product_id,position,pinned,updated_at) VALUES ' . implode( ',', $values ), $parameters ) ) ) { throw new \RuntimeException( esc_html__( 'Saving failed; the previous order was restored.', 'inference-works-category-merchandising' ) ); }
            }
            if ( false === $wpdb->query( 'COMMIT' ) ) { throw new \RuntimeException( esc_html__( 'Could not commit the change.', 'inference-works-category-merchandising' ) ); }
        } catch ( \Throwable $e ) { $wpdb->query( 'ROLLBACK' ); throw $e; }
        self::invalidate();
    }
    public static function locked( int $term, string $revision, callable $callback ): array {
        self::term( $term );
        global $wpdb;
        $key = 'iwcat_' . md5( DB_NAME . $wpdb->prefix . $term );
        if ( (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s,5)', $key ) ) !== 1 ) { throw new \RuntimeException( esc_html__( 'Another save is in progress. Try again.', 'inference-works-category-merchandising' ) ); }
        try {
            if ( ! hash_equals( self::revision( $term ), $revision ) ) { throw new \RuntimeException( esc_html__( 'The order was changed in another tab. Reload the list.', 'inference-works-category-merchandising' ) ); }
            $before = self::rows( $term );
            $rows = $callback( $before );
            self::replace( $term, $rows );
            $next = self::revision( $term );
            $undo_key = 'iwcat_undo_' . get_current_user_id() . '_' . $term;
            set_transient( $undo_key, array( 'rows' => $before, 'revision' => $next ), HOUR_IN_SECONDS );
            $keys = (array) get_option( 'iwcat_undo_keys', array() ); $keys[ $undo_key ] = $undo_key;
            update_option( 'iwcat_undo_keys', $keys, false );
            return array( 'revision' => $next );
        } finally { $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $key ) ); }
    }
    public static function edit( int $term, array $data ): array {
        return self::locked( $term, (string) ( $data['revision'] ?? '' ), function ( $before ) use ( $term, $data ) {
            $action = $data['operation'] ?? 'move';
            if ( $action === 'reset' ) { return array(); }
            $ids = self::ids( $term );
            $pins = array(); foreach ( $before as $row ) { if ( $row['pinned'] ) { $pins[] = (int) $row['product_id']; } }
            if ( $action === 'undo' ) {
                $undo = get_transient( 'iwcat_undo_' . get_current_user_id() . '_' . $term );
                if ( ! is_array( $undo ) || ! hash_equals( $undo['revision'], $data['revision'] ) ) { throw new \RuntimeException( esc_html__( 'There is no change to undo.', 'inference-works-category-merchandising' ) ); }
                return array_values( array_filter( $undo['rows'], function ( $row ) use ( $ids ) { return in_array( (int) $row['product_id'], $ids, true ); } ) );
            }
            $selected = array_values( array_unique( array_map( 'absint', (array) ( $data['ids'] ?? array() ) ) ) );
            if ( array_diff( $selected, $ids ) || ! $selected || count( $selected ) > 200 ) { throw new \InvalidArgumentException( esc_html__( 'Select 1 to 200 products of this category.', 'inference-works-category-merchandising' ) ); }
            if ( $action === 'pin' ) {
                $pins = ! empty( $data['pinned'] ) ? array_unique( array_merge( $pins, $selected ) ) : array_diff( $pins, $selected );
                if ( count( $pins ) > Settings::get( $term )['pin_limit'] ) { throw new \InvalidArgumentException( esc_html__( 'The category pin limit was exceeded.', 'inference-works-category-merchandising' ) ); }
            } elseif ( $action === 'move' ) { $ids = Sequence::move( $ids, $selected, (int) ( $data['position'] ?? 1 ) ); }
            else { throw new \InvalidArgumentException( esc_html__( 'Unknown operation.', 'inference-works-category-merchandising' ) ); }
            $rows = array(); foreach ( $ids as $n => $id ) { $rows[] = array( 'product_id' => $id, 'position' => $n + 1, 'pinned' => in_array( $id, $pins, true ) ? 1 : 0 ); }
            return $rows;
        } );
    }
}
