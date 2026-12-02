<?php
namespace InferenceWorks\CategoryMerchandising;

defined( 'ABSPATH' ) || exit;

/**
 * Translations. Sources are English. The WordPress.org version ships without translation files and receives them
 * from translate.wordpress.org; Pro/Source bundle pl_PL in /languages (loaded in includes/freemius.php).
 */
final class I18n {
    public const DOMAIN = 'inference-works-category-merchandising';

    /** Script translations: WordPress.org JSON first; bundled JSON only when the folder exists and the site has none. */
    public static function script( string $handle ): void {
        $wporg = glob( WP_LANG_DIR . '/plugins/' . self::DOMAIN . '-' . determine_locale() . '-*.json' );
        $own   = dirname( IWCAT_FILE ) . '/languages';
        wp_set_script_translations( $handle, self::DOMAIN, $wporg || ! is_dir( $own ) ? '' : $own );
    }
}
