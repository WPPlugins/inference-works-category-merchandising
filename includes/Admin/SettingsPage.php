<?php
namespace InferenceWorks\CategoryMerchandising\Admin;
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- GET values select read-only tabs, category and pagination. All writes use nonce-protected POST or REST.
final class SettingsPage {
    public static function register(): void {
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
        add_action( 'admin_post_iwcat_settings', array( __CLASS__, 'save' ) );
    }
    public static function assets( string $hook ): void {
        if ( $hook !== SharedMenu::hook_suffix() ) { return; }
        wp_enqueue_style( 'iwcat-editor', plugins_url( 'assets/editor.css', IWCAT_FILE ), array(), IWCAT_VERSION );
        wp_enqueue_script( 'iwcat-editor', plugins_url( 'assets/editor.js', IWCAT_FILE ), array( 'jquery', 'jquery-ui-sortable', 'wp-i18n' ), IWCAT_VERSION, true );
        \InferenceWorks\CategoryMerchandising\I18n::script( 'iwcat-editor' );
        wp_localize_script( 'iwcat-editor', 'iwcatEditor', array( 'url' => rest_url( 'iwcat/v1/categories/' ), 'nonce' => wp_create_nonce( 'wp_rest' ) ) );
    }
    public static function save(): void {
        if ( ! current_user_can( 'manage_woocommerce' ) ) { wp_die( esc_html__( 'You do not have permission to do this.', 'inference-works-category-merchandising' ) ); }
        check_admin_referer( 'iwcat_settings' );
        $term = isset( $_POST['term'] ) ? absint( $_POST['term'] ) : 0;
        $data = \InferenceWorks\CategoryMerchandising\Settings::sanitize( (array) wp_unslash( $_POST ) );
        if ( $term ) {
            \InferenceWorks\CategoryMerchandising\Repository::term( $term );
            if ( ! empty( $_POST['inherit'] ) ) { delete_term_meta( $term, 'iwcat_settings' ); }
            else { update_term_meta( $term, 'iwcat_settings', $data ); }
        } else {
            update_option( 'iwcat_settings', $data, false );
            update_option( 'iwcat_keep_data', ! empty( $_POST['keep_data'] ), false );
        }
        \InferenceWorks\CategoryMerchandising\Repository::invalidate();
        wp_safe_redirect( add_query_arg( array( 'tab' => 'settings', 'term' => $term, 'saved' => 1 ), SharedMenu::settings_url() ) ); exit;
    }
    public static function render(): void {
        if ( ! current_user_can( 'manage_woocommerce' ) ) { return; }
        // Read-only navigation; actions are nonce-protected POST/REST requests.
        $tab = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'categories';
        $term = isset( $_GET['term'] ) ? absint( $_GET['term'] ) : 0;
        $edition = \InferenceWorks\CategoryMerchandising\Licensing::state()['edition'];
        echo '<div class="wrap iwcat"><h1>Category Merchandising <small>' . esc_html( ucfirst( $edition ) ) . '</small></h1><nav class="nav-tab-wrapper" aria-label="' . esc_attr__( 'Tabs', 'inference-works-category-merchandising' ) . '">';
        $tabs = apply_filters( 'iwcat_admin_tabs', array( 'categories' => __( 'Categories', 'inference-works-category-merchandising' ), 'settings' => __( 'Settings', 'inference-works-category-merchandising' ), 'tools' => __( 'Tools', 'inference-works-category-merchandising' ), 'pro' => 'Pro', 'license' => __( 'License', 'inference-works-category-merchandising' ) ) );
        foreach ( $tabs as $key => $label ) {
            echo '<a class="nav-tab ' . ( $tab === $key ? 'nav-tab-active' : '' ) . '" href="' . esc_url( add_query_arg( 'tab', $key, SharedMenu::settings_url() ) ) . '">' . esc_html( $label ) . '</a>';
        }
        echo '</nav>';
        echo '<div class="notice notice-info inline"><p>' . esc_html__( 'The order applies to the default sorting of category archives, to Product Collection inheriting the template query and to the products shortcode with a single category. When a customer chooses price, popularity or latest sorting, this order is not used. Custom block queries, hand-picked collections, the Store API and shortcodes with several categories are not supported. In the site editor set Product Collection to inherit the query / Default. After changing the order, clear any full-page cache used by the store.', 'inference-works-category-merchandising' ) . '</p></div>';
        if ( $tab === 'categories' ) { self::categories( $term ); }
        elseif ( $tab === 'settings' ) { self::settings( $term ); }
        elseif ( $tab === 'license' ) {
            $state = \InferenceWorks\CategoryMerchandising\Licensing::state();
            echo '<h2>' . esc_html__( 'License', 'inference-works-category-merchandising' ) . '</h2><p>' . esc_html( ucfirst( $state['edition'] ) . ( $state['plan'] ? ' · ' . $state['plan'] : '' ) ) . '</p><p>' . esc_html__( 'The free edition requires no account or license key. Pro features require an active license or trial.', 'inference-works-category-merchandising' ) . '</p>';
        } elseif ( $tab === 'pro' ) {
            echo '<h2>' . esc_html__( 'Pro extension', 'inference-works-category-merchandising' ) . '</h2><p>' . esc_html__( 'Automatic sorting, campaigns, rules, revenue measurement and the weekly report require the Source/Pro edition and an active entitlement. Free keeps the complete set of manual category arrangement features.', 'inference-works-category-merchandising' ) . '</p>';
        } elseif ( $tab === 'tools' && class_exists( '\InferenceWorks\CategoryMerchandising\Csv' ) ) { \InferenceWorks\CategoryMerchandising\Csv::render(); }
        else { do_action( 'iwcat_admin_render', $tab, $term ); }
        echo '<p><a href="https://inferenceworks.eu/terms/">' . esc_html__( 'Terms', 'inference-works-category-merchandising' ) . '</a> · <a href="https://inferenceworks.eu/en/privacy/">' . esc_html__( 'Privacy', 'inference-works-category-merchandising' ) . '</a></p></div>';
    }
    private static function categories( int $term ): void {
        if ( $term ) {
            $category = get_term( $term, 'product_cat' );
            if ( ! $category instanceof \WP_Term ) { echo '<p>' . esc_html__( 'Category not found.', 'inference-works-category-merchandising' ) . '</p>'; return; }
            echo '<h2>' . esc_html( $category->name ) . '</h2><p>' . esc_html__( 'Order: unavailable last → pinned → position → fallback. Moving a product does not change its stock status or pin. Search filters the list; position N refers to the whole category.', 'inference-works-category-merchandising' ) . '</p>';
            do_action( 'iwcat_editor_notice', $term );
            echo '<p><a class="button" href="' . esc_url( add_query_arg( array( 'tab' => 'settings', 'term' => $term ), SharedMenu::settings_url() ) ) . '">' . esc_html__( 'Category settings', 'inference-works-category-merchandising' ) . '</a> ';
            /* translators: %d: archive page number. */
            for ( $page = 1; $page <= 3; ++$page ) { echo '<a class="button" target="_blank" rel="noopener" href="' . esc_url( add_query_arg( 'paged', $page, get_term_link( $category ) ) ) . '">' . esc_html( sprintf( __( 'Preview %d', 'inference-works-category-merchandising' ), $page ) ) . '</a> '; }
            echo '</p><section id="iwcat-editor" data-term="' . esc_attr( (string) $term ) . '"><div class="iwcat-toolbar"><label>' . esc_html__( 'Search by name', 'inference-works-category-merchandising' ) . ' <input id="iwcat-search" type="search"></label><button type="button" class="button" id="iwcat-find">' . esc_html__( 'Search', 'inference-works-category-merchandising' ) . '</button><label>' . esc_html__( 'Move selected to position', 'inference-works-category-merchandising' ) . ' <input id="iwcat-position" type="number" min="1" value="1"></label><button type="button" class="button button-primary" id="iwcat-move">' . esc_html__( 'Move', 'inference-works-category-merchandising' ) . '</button><button type="button" class="button" id="iwcat-pin">' . esc_html__( 'Pin', 'inference-works-category-merchandising' ) . '</button><button type="button" class="button" id="iwcat-unpin">' . esc_html__( 'Unpin', 'inference-works-category-merchandising' ) . '</button><button type="button" class="button" id="iwcat-undo" disabled>' . esc_html__( 'Undo', 'inference-works-category-merchandising' ) . '</button></div><p id="iwcat-status" role="status" aria-live="polite">' . esc_html__( 'Loading…', 'inference-works-category-merchandising' ) . '</p><button type="button" id="iwcat-retry" class="button" hidden>' . esc_html__( 'Retry', 'inference-works-category-merchandising' ) . '</button><p>' . esc_html__( 'Keyboard: focus a product checkbox; Alt + Up/Down arrow moves it by one position. On a phone, use position N.', 'inference-works-category-merchandising' ) . '</p><ul id="iwcat-products" class="iwcat-grid" aria-label="' . esc_attr__( 'Category products', 'inference-works-category-merchandising' ) . '"></ul><div class="iwcat-toolbar"><button type="button" class="button" id="iwcat-prev">' . esc_html__( 'Previous', 'inference-works-category-merchandising' ) . '</button><span id="iwcat-page"></span><button type="button" class="button" id="iwcat-next">' . esc_html__( 'Next', 'inference-works-category-merchandising' ) . '</button></div></section>';
            return;
        }
        $page = isset( $_GET['cat_page'] ) ? max( 1, absint( $_GET['cat_page'] ) ) : 1;
        $categories = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'number' => 50, 'offset' => ( $page - 1 ) * 50 ) );
        echo '<h2>' . esc_html__( 'Categories', 'inference-works-category-merchandising' ) . '</h2><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Category', 'inference-works-category-merchandising' ) . '</th><th>' . esc_html__( 'Products (without subcategories)', 'inference-works-category-merchandising' ) . '</th><th>' . esc_html__( 'Status', 'inference-works-category-merchandising' ) . '</th><th></th></tr></thead><tbody>';
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read current state of owned table for a privileged admin list; no remote request.
        $arranged = array_map( 'intval', $wpdb->get_col( "SELECT DISTINCT term_id FROM {$wpdb->prefix}iwcat_positions" ) );
        if ( ! is_wp_error( $categories ) ) { foreach ( $categories as $category ) {
            echo '<tr><td>' . esc_html( $category->name ) . '</td><td>' . esc_html( (string) $category->count ) . '</td><td>' . esc_html( in_array( $category->term_id, $arranged, true ) ? __( 'Arranged manually', 'inference-works-category-merchandising' ) : __( 'Default', 'inference-works-category-merchandising' ) ) . '</td><td><a class="button" href="' . esc_url( add_query_arg( 'term', $category->term_id, SharedMenu::settings_url() ) ) . '">' . esc_html__( 'Arrange products', 'inference-works-category-merchandising' ) . '</a></td></tr>';
        } }
        echo '</tbody></table><p>';
        if ( $page > 1 ) { echo '<a class="button" href="' . esc_url( add_query_arg( 'cat_page', $page - 1, SharedMenu::settings_url() ) ) . '">' . esc_html__( 'Previous', 'inference-works-category-merchandising' ) . '</a> '; }
        if ( count( $categories ) === 50 ) { echo '<a class="button" href="' . esc_url( add_query_arg( 'cat_page', $page + 1, SharedMenu::settings_url() ) ) . '">' . esc_html__( 'Next', 'inference-works-category-merchandising' ) . '</a>'; }
        echo '</p>';
    }
    private static function settings( int $term ): void {
        $s = \InferenceWorks\CategoryMerchandising\Settings::get( $term );
        /* translators: %d: category ID. */
        echo '<h2>' . esc_html( $term ? sprintf( __( 'Category settings #%d', 'inference-works-category-merchandising' ), $term ) : __( 'Global settings', 'inference-works-category-merchandising' ) ) . '</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="iwcat_settings"><input type="hidden" name="term" value="' . esc_attr( (string) $term ) . '">';
        wp_nonce_field( 'iwcat_settings' );
        if ( $term ) { echo '<p><label><input type="checkbox" name="inherit" value="1" ' . checked( ! is_array( get_term_meta( $term, 'iwcat_settings', true ) ), true, false ) . '> ' . esc_html__( 'Inherit all global settings (uncheck to save your own)', 'inference-works-category-merchandising' ) . '</label></p>'; }
        foreach ( array( 'stock_last' => __( 'Out of stock last', 'inference-works-category-merchandising' ), 'backorder_last' => __( 'On backorder last', 'inference-works-category-merchandising' ) ) as $key => $label ) { echo '<p><label><input type="checkbox" name="' . esc_attr( $key ) . '" value="1" ' . checked( $s[ $key ], true, false ) . '> ' . esc_html( $label ) . '</label></p>'; }
        echo '<p><label>' . esc_html__( 'Fallback', 'inference-works-category-merchandising' ) . ' <select name="fallback">';
        foreach ( array( 'default' => __( 'Default WooCommerce order', 'inference-works-category-merchandising' ), 'date' => __( 'Latest', 'inference-works-category-merchandising' ), 'popularity' => __( 'Popularity', 'inference-works-category-merchandising' ), 'name' => __( 'Name', 'inference-works-category-merchandising' ) ) as $key => $label ) { echo '<option value="' . esc_attr( $key ) . '" ' . selected( $s['fallback'], $key, false ) . '>' . esc_html( $label ) . '</option>'; }
        echo '</select></label></p><p><label>' . esc_html__( 'New products', 'inference-works-category-merchandising' ) . ' <select name="new_products"><option value="end" ' . selected( $s['new_products'], 'end', false ) . '>' . esc_html__( 'At the end of the arranged list', 'inference-works-category-merchandising' ) . '</option><option value="start" ' . selected( $s['new_products'], 'start', false ) . '>' . esc_html__( 'At the start of the arranged list', 'inference-works-category-merchandising' ) . '</option></select></label></p><p><label>' . esc_html__( 'Pin limit', 'inference-works-category-merchandising' ) . ' <input type="number" name="pin_limit" min="1" max="100" value="' . esc_attr( (string) $s['pin_limit'] ) . '"></label></p>';
        if ( ! $term ) { echo '<p><label><input type="checkbox" name="keep_data" value="1" ' . checked( get_option( 'iwcat_keep_data', false ), true, false ) . '> ' . esc_html__( 'Keep data when uninstalling', 'inference-works-category-merchandising' ) . '</label></p>'; }
        echo '<p>' . esc_html__( 'Order statuses and sorting by sales are configured in the Automation tab of the Pro edition.', 'inference-works-category-merchandising' ) . '</p>';
        do_action( 'iwcat_global_settings_extra', $term );
        submit_button(); echo '</form>';
    }
}
