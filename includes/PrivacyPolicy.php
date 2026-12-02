<?php
namespace InferenceWorks\CategoryMerchandising;
defined( 'ABSPATH' ) || exit;

final class PrivacyPolicy {
    public static function register(): void {
        add_action( 'admin_init', function () {
            if ( function_exists( 'wp_add_privacy_policy_content' ) ) { wp_add_privacy_policy_content( 'Inference Works – Category Merchandising for WooCommerce', wp_kses_post( self::text() ) ); }
        } );
    }
    public static function text(): string {
        $text = '<h2>' . esc_html__( 'Category ordering', 'inference-works-category-merchandising' ) . '</h2><p>' . esc_html__( 'The Free edition stores category and product identifiers, positions, pins and modification timestamps in the store database. It does not track customer views, clicks or purchases, set visitor cookies or transmit data outside the store. Administrator undo history is temporary (up to one hour). Data is deleted on uninstall unless the administrator chooses to keep it. Free does not use Cloud services or Freemius licensing.', 'inference-works-category-merchandising' ) . '</p>';
        return apply_filters( 'iwcat_privacy_text', $text );
    }
}
