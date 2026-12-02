<?php
namespace InferenceWorks\CategoryMerchandising;
defined( 'ABSPATH' ) || exit;

/** Deterministic SQL; the final unique ID stabilizes all page boundaries. */
final class OrderSql {
    public static function order( array $settings, string $posts, string $original, array $extra = array() ): string {
        $parts = array();
        if ( ! empty( $settings['stock_last'] ) || ! empty( $settings['backorder_last'] ) ) {
            $states = array();
            if ( ! empty( $settings['stock_last'] ) ) { $states[] = "'outofstock'"; }
            if ( ! empty( $settings['backorder_last'] ) ) { $states[] = "'onbackorder'"; }
            $parts[] = 'CASE WHEN iwcat_stock.stock_status IN (' . implode( ',', $states ) . ') THEN 1 ELSE 0 END ASC';
        }
        $parts[] = 'COALESCE(iwcat_pos.pinned,0) DESC';
        $parts[] = 'CASE WHEN iwcat_pos.position IS NULL THEN 1 ELSE 0 END ASC';
        $parts[] = 'iwcat_pos.position ASC';
        $parts = array_merge( $parts, $extra );
        switch ( $settings['fallback'] ?? 'default' ) {
            case 'date': $parts[] = "$posts.post_date DESC"; break;
            case 'popularity': $parts[] = 'iwcat_stock.total_sales DESC'; break;
            case 'name': $parts[] = "$posts.post_title ASC"; break;
            default: $parts[] = $original ?: "$posts.menu_order ASC, $posts.post_title ASC";
        }
        $parts[] = "$posts.ID ASC";
        return implode( ', ', $parts );
    }
    public static function is_default( $orderby ): bool {
        return in_array( $orderby, array( '', null, 'menu_order', 'menu_order title' ), true );
    }
}
