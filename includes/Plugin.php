<?php
namespace InferenceWorks\CategoryMerchandising;
defined( 'ABSPATH' ) || exit;
final class Plugin {
    public static function init(): void {
        if ( get_option( 'iwcat_db_version' ) !== IWCAT_VERSION ) { Installer::install(); }
        Admin\SharedMenu::register();
        Query::register();
        Rest::register();
        Cleanup::register();
        Csv::register();
        PrivacyPolicy::register();
        Admin\SettingsPage::register();
    }
}
