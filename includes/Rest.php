<?php
namespace InferenceWorks\CategoryMerchandising;
defined( 'ABSPATH' ) || exit;

final class Rest {
    public static function register(): void {
        add_action( 'rest_api_init', function () {
            register_rest_route( 'iwcat/v1', '/categories/(?P<term>\d+)', array(
                array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'listing' ), 'permission_callback' => array( __CLASS__, 'permission' ) ),
                array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'edit' ), 'permission_callback' => array( __CLASS__, 'permission' ) ),
            ) );
        } );
    }
    public static function permission(): bool { return current_user_can( 'manage_woocommerce' ); }
    public static function listing( \WP_REST_Request $request ) {
        try {
            $term = absint( $request['term'] ); Repository::term( $term );
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Required category restriction; paginated at 48 products, uses core taxonomy indexes.
            $query = new \WP_Query( array( 'post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => 48, 'paged' => max( 1, (int) $request['page'] ), 's' => sanitize_text_field( (string) $request['search'] ), 'orderby' => 'menu_order title', 'order' => 'ASC', 'iwcat_term' => $term, 'tax_query' => array( array( 'taxonomy' => 'product_cat', 'terms' => $term ) ) ) );
            $rows = array_column( Repository::rows( $term ), null, 'product_id' ); $items = array();
            foreach ( $query->posts as $post ) {
                $p = wc_get_product( $post->ID ); if ( ! $p ) { continue; }
                $items[] = array( 'id' => $p->get_id(), 'name' => $p->get_name(), 'sku' => $p->get_sku(), 'price' => html_entity_decode( wp_strip_all_tags( $p->get_price_html() ), ENT_QUOTES, 'UTF-8' ), 'stock' => $p->get_stock_status(), 'image' => wp_get_attachment_image_url( absint( $p->get_image_id() ), 'woocommerce_thumbnail' ) ?: wc_placeholder_img_src(), 'pinned' => ! empty( $rows[ $p->get_id() ]['pinned'] ) );
            }
            return array( 'items' => $items, 'total' => (int) $query->found_posts, 'pages' => (int) $query->max_num_pages, 'revision' => Repository::revision( $term ) );
        } catch ( \Throwable $e ) { return new \WP_Error( 'iwcat_listing', $e->getMessage(), array( 'status' => 400 ) ); }
    }
    public static function edit( \WP_REST_Request $request ) {
        try { return Repository::edit( absint( $request['term'] ), (array) $request->get_json_params() ); }
        catch ( \Throwable $e ) { return new \WP_Error( 'iwcat_edit', $e->getMessage(), array( 'status' => $e instanceof \InvalidArgumentException ? 400 : 409 ) ); }
    }
}
