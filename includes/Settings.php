<?php
namespace InferenceWorks\CategoryMerchandising;
defined( 'ABSPATH' ) || exit;

final class Settings {
    public static function defaults(): array {
        return array( 'stock_last' => true, 'backorder_last' => false, 'fallback' => 'default', 'new_products' => 'end', 'pin_limit' => 12 );
    }
    public static function get( int $term = 0 ): array {
        $settings = array_merge( self::defaults(), (array) get_option( 'iwcat_settings', array() ) );
        if ( $term ) {
            $local = get_term_meta( $term, 'iwcat_settings', true );
            if ( is_array( $local ) ) { $settings = array_merge( $settings, $local ); }
        }
        return $settings;
    }
    public static function sanitize( array $data ): array {
        return array(
            'stock_last' => ! empty( $data['stock_last'] ),
            'backorder_last' => ! empty( $data['backorder_last'] ),
            'fallback' => in_array( $data['fallback'] ?? '', array( 'default', 'date', 'popularity', 'name' ), true ) ? $data['fallback'] : 'default',
            'new_products' => ( $data['new_products'] ?? '' ) === 'start' ? 'start' : 'end',
            'pin_limit' => max( 1, min( 100, (int) ( $data['pin_limit'] ?? 12 ) ) ),
        );
    }
}
