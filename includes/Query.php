<?php
namespace InferenceWorks\CategoryMerchandising;
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only catalogue sorting selected by visitors. No mutation or privileged action uses these GET values.

final class Query {
    public static function register(): void {
        add_action( 'pre_get_posts', array( __CLASS__, 'mark' ), 99 );
        add_filter( 'posts_clauses', array( __CLASS__, 'clauses' ), 999, 2 );
        add_filter( 'woocommerce_shortcode_products_query', array( __CLASS__, 'shortcode' ), 99, 3 );
        add_filter( 'query_loop_block_query_vars', array( __CLASS__, 'block' ), 999, 3 );
    }
    public static function shortcode( array $args, array $attributes, string $type ): array {
        if ( $type !== 'products' || ! OrderSql::is_default( $attributes['orderby'] ?? '' ) ) { return $args; }
        $selected = isset( $_GET['orderby'] ) && is_string( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : '';
        if ( ! OrderSql::is_default( $selected ?: get_option( 'woocommerce_default_catalog_orderby', 'menu_order' ) ) ) { return $args; }
        $categories = array_filter( array_map( 'trim', explode( ',', $attributes['category'] ?? '' ) ) );
        if ( count( $categories ) !== 1 || strtoupper( $attributes['cat_operator'] ?? 'IN' ) !== 'IN' ) { return $args; }
        $term = get_term_by( 'slug', sanitize_title( reset( $categories ) ), 'product_cat' );
        if ( $term ) { $args['iwcat_term'] = $term->term_id; }
        return $args;
    }
    public static function block( array $args, \WP_Block $block, int $page ): array {
        $context = $block->context['query'] ?? array();
        // Explicitly remove inherited plugin markers from custom collections.
        unset( $args['iwcat_term'] );
        if ( empty( $context['isProductCollectionBlock'] ) || empty( $context['inherit'] ) || ! is_tax( 'product_cat' ) ) { return $args; }
        $selected = isset( $_GET['orderby'] ) && is_string( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : '';
        if ( ! OrderSql::is_default( $selected ?: get_option( 'woocommerce_default_catalog_orderby', 'menu_order' ) ) || ! OrderSql::is_default( $args['orderby'] ?? '' ) ) { return $args; }
        $term = get_queried_object();
        if ( $term instanceof \WP_Term && $term->taxonomy === 'product_cat' ) { $args['iwcat_term'] = $term->term_id; }
        return $args;
    }
    public static function mark( \WP_Query $query ): void {
        if ( is_admin() || ! $query->is_main_query() || ! $query->is_tax( 'product_cat' ) ) { return; }
        // Navigation only: this read never performs a write.
        $selected = isset( $_GET['orderby'] ) && is_string( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : '';
        $default = (string) get_option( 'woocommerce_default_catalog_orderby', 'menu_order' );
        if ( ! OrderSql::is_default( $selected ?: $default ) || ! OrderSql::is_default( $query->get( 'orderby' ) ) ) { return; }
        $term = $query->get_queried_object();
        if ( $term instanceof \WP_Term && $term->taxonomy === 'product_cat' ) { $query->set( 'iwcat_term', $term->term_id ); }
    }
    public static function clauses( array $clauses, \WP_Query $query ): array {
        $term = absint( $query->get( 'iwcat_term' ) );
        if ( ! $term ) { return $clauses; }
        global $wpdb;
        $settings = Settings::get( $term );
        $clauses['join'] .= $wpdb->prepare( " LEFT JOIN {$wpdb->prefix}iwcat_positions iwcat_pos ON iwcat_pos.product_id={$wpdb->posts}.ID AND iwcat_pos.term_id=%d", $term );
        if ( $settings['stock_last'] || $settings['backorder_last'] || $settings['fallback'] === 'popularity' ) {
            $clauses['join'] .= " LEFT JOIN {$wpdb->wc_product_meta_lookup} iwcat_stock ON iwcat_stock.product_id={$wpdb->posts}.ID";
        }
        $original = $clauses['orderby'];
        $clauses['orderby'] = OrderSql::order( $settings, $wpdb->posts, $original );
        return apply_filters( 'iwcat_category_clauses', $clauses, $query, $term, $original );
    }
}
