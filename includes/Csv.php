<?php
namespace InferenceWorks\CategoryMerchandising;
defined( 'ABSPATH' ) || exit;

final class Csv {
    public static function register(): void { add_action( 'admin_post_iwcat_tools', array( __CLASS__, 'handle' ) ); }
    /** Strict numeric CSV prevents formula injection and cross-category imports. */
    public static function parse( string $csv, int $term, array $allowed, int $pin_limit ): array {
        if ( strlen( $csv ) > 5 * 1024 * 1024 ) { throw new \InvalidArgumentException( esc_html__( 'The CSV file exceeds 5 MB.', 'inference-works-category-merchandising' ) ); }
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen, WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- In-memory CSV stream, no filesystem persistence or credentials.
        $stream = fopen( 'php://temp', 'r+' ); fwrite( $stream, $csv ); rewind( $stream );
        try {
            $header = fgetcsv( $stream, 0, ',', '"', '' );
            if ( $header !== array( 'term_id', 'product_id', 'position', 'pinned' ) ) { throw new \InvalidArgumentException( esc_html__( 'Invalid CSV header.', 'inference-works-category-merchandising' ) ); }
            $rows = array(); $seen = array(); $positions = array(); $pins = 0;
            while ( false !== ( $row = fgetcsv( $stream, 0, ',', '"', '' ) ) ) {
                if ( $row === array( null ) ) { continue; }
                if ( count( $row ) !== 4 || count( array_filter( $row, function ( $v ) { return is_string( $v ) && preg_match( '/^\d+$/D', $v ) && strlen( $v ) <= 10; } ) ) !== 4 ) { throw new \InvalidArgumentException( esc_html__( 'The CSV file contains an invalid row.', 'inference-works-category-merchandising' ) ); }
                list( $category, $id, $position, $pinned ) = array_map( 'intval', $row );
                if ( $category !== $term || ! in_array( $id, $allowed, true ) || $position < 1 || $position > 4294967295 || $pinned > 1 || isset( $seen[ $id ] ) || isset( $positions[ $position ] ) ) { throw new \InvalidArgumentException( esc_html__( 'Invalid category, product, position, pin or duplicate.', 'inference-works-category-merchandising' ) ); }
                $seen[ $id ] = true; $positions[ $position ] = true; $pins += $pinned;
                $rows[] = array( 'product_id' => $id, 'position' => $position, 'pinned' => $pinned );
                if ( count( $rows ) > 20000 || $pins > $pin_limit ) { throw new \InvalidArgumentException( esc_html__( 'The import or pin limit was exceeded.', 'inference-works-category-merchandising' ) ); }
            }
            usort( $rows, function ( $a, $b ) { return $a['position'] <=> $b['position']; } );
            return $rows;
        } finally { fclose( $stream ); } // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the in-memory stream.
    }
    public static function handle(): void {
        if ( ! current_user_can( 'manage_woocommerce' ) ) { wp_die( esc_html__( 'You do not have permission to do this.', 'inference-works-category-merchandising' ) ); }
        check_admin_referer( 'iwcat_tools' );
        $term = isset( $_POST['term'] ) ? absint( $_POST['term'] ) : 0;
        $op = isset( $_POST['operation'] ) ? sanitize_key( wp_unslash( $_POST['operation'] ) ) : '';
        try {
            Repository::term( $term );
            if ( $op === 'export' ) {
                nocache_headers(); header( 'Content-Type: text/csv; charset=utf-8' ); header( 'Content-Disposition: attachment; filename="iwcat-' . $term . '.csv"' );
                $file = fopen( 'php://output', 'w' );
                fputcsv( $file, array( 'term_id', 'product_id', 'position', 'pinned' ), ',', '"', '' );
                foreach ( Repository::rows( $term ) as $row ) { fputcsv( $file, array( $term, (int) $row['product_id'], (int) $row['position'], (int) $row['pinned'] ), ',', '"', '' ); }
                fclose( $file ); exit; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close php://output, not a filesystem file.
            }
            $revision = isset( $_POST['revision'] ) ? sanitize_text_field( wp_unslash( $_POST['revision'] ) ) : '';
            if ( $op === 'cleanup' ) { Cleanup::clean_term( $term ); Repository::invalidate(); }
            elseif ( $op === 'reset' ) {
                if ( empty( $_POST['confirmed'] ) ) { throw new \InvalidArgumentException( esc_html__( 'Confirm the reset after making a CSV backup.', 'inference-works-category-merchandising' ) ); }
                Repository::edit( $term, array( 'operation' => 'reset', 'revision' => $revision ) );
            } elseif ( $op === 'import' ) {
                if ( empty( $_POST['confirmed'] ) ) { throw new \InvalidArgumentException( esc_html__( 'Confirm replacing the order after making a CSV backup.', 'inference-works-category-merchandising' ) ); }
                if ( ! isset( $_FILES['csv']['tmp_name'], $_FILES['csv']['error'], $_FILES['csv']['size'] ) || (int) $_FILES['csv']['error'] !== UPLOAD_ERR_OK || (int) $_FILES['csv']['size'] > 5 * 1024 * 1024 ) { throw new \InvalidArgumentException( esc_html__( 'Choose a valid CSV file up to 5 MB.', 'inference-works-category-merchandising' ) ); }
                // PHP upload paths are not slashed by wp_magic_quotes; unslashing would corrupt Windows paths.
                $upload = sanitize_text_field( $_FILES['csv']['tmp_name'] );
                if ( ! is_uploaded_file( $upload ) ) { throw new \InvalidArgumentException( esc_html__( 'Invalid upload.', 'inference-works-category-merchandising' ) ); }
                $csv = file_get_contents( $upload );
                Repository::locked( $term, $revision, function () use ( $csv, $term ) { return self::parse( $csv, $term, Repository::ids( $term ), Settings::get( $term )['pin_limit'] ); } );
            } else { throw new \InvalidArgumentException( esc_html__( 'Unknown operation.', 'inference-works-category-merchandising' ) ); }
            wp_safe_redirect( add_query_arg( array( 'tab' => 'tools', 'term' => $term, 'done' => 1 ), Admin\SharedMenu::settings_url() ) ); exit;
        } catch ( \Throwable $e ) { wp_die( esc_html( $e->getMessage() ) ); }
    }
    public static function render(): void {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only tools category and result message; actions are nonce-protected POST in handle().
        $term = isset( $_GET['term'] ) ? absint( $_GET['term'] ) : 0;
        echo '<h2>' . esc_html__( 'Tools', 'inference-works-category-merchandising' ) . '</h2><p>' . esc_html__( 'Download a CSV backup before importing or resetting. An import replaces the saved positions of one category only. Other products return to the fallback. Limit: 5 MB / 20,000 positions. The export contains only manual positions and pins.', 'inference-works-category-merchandising' ) . '</p><form method="get"><input type="hidden" name="page" value="iw-category-merchandising"><input type="hidden" name="tab" value="tools">';
        wp_dropdown_categories( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'name' => 'term', 'selected' => $term, 'show_option_none' => __( 'Choose a category', 'inference-works-category-merchandising' ) ) );
        submit_button( __( 'Select', 'inference-works-category-merchandising' ), 'secondary', '', false ); echo '</form>';
        if ( $term < 1 || ! get_term( $term, 'product_cat' ) instanceof \WP_Term ) { return; }
        echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="iwcat_tools"><input type="hidden" name="term" value="' . esc_attr( (string) $term ) . '"><input type="hidden" name="revision" value="' . esc_attr( Repository::revision( $term ) ) . '">';
        wp_nonce_field( 'iwcat_tools' );
        echo '<p><button class="button" name="operation" value="export">' . esc_html__( 'Export CSV', 'inference-works-category-merchandising' ) . '</button></p><p><label>' . esc_html__( 'Import CSV', 'inference-works-category-merchandising' ) . ' <input type="file" name="csv" accept=".csv,text/csv"></label></p><p><label><input type="checkbox" name="confirmed" value="1"> ' . esc_html__( 'I have a backup and confirm replacing or resetting the order', 'inference-works-category-merchandising' ) . '</label></p><button class="button" name="operation" value="import">' . esc_html__( 'Import CSV', 'inference-works-category-merchandising' ) . '</button> <button class="button" name="operation" value="reset">' . esc_html__( 'Reset order', 'inference-works-category-merchandising' ) . '</button> <button class="button" name="operation" value="cleanup">' . esc_html__( 'Check category consistency', 'inference-works-category-merchandising' ) . '</button></form>';
        if ( isset( $_GET['done'] ) ) { echo '<p role="status">' . esc_html__( 'Operation completed.', 'inference-works-category-merchandising' ) . '</p>'; }
    }
}
