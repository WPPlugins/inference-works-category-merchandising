<?php
/**
 * Inference Works shared menu contract, version 1.
 *
 * @package InferenceWorks\CategoryMerchandising
 */

namespace InferenceWorks\CategoryMerchandising\Admin;




// phpcs:disable WordPress.Files.FileName -- File path follows the existing namespace autoloader.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Independent implementation of IW_MENU_CONTRACT = 1.
 * Coordination uses only the parent slug and inference_works_plugins filter.
 */
final class SharedMenu {
	const PARENT_SLUG = 'inference-works';
	const PAGE_SLUG   = 'iw-category-merchandising';
	const LEGACY_SLUG = 'iws-search';
	const CAPABILITY  = 'manage_woocommerce';

	/**
	 * Hook suffix of this plugin's page (rule 7: load assets only there).
	 *
	 * @return string
	 */
	public static function hook_suffix() {
		return self::PARENT_SLUG . '_page_' . self::PAGE_SLUG;
	}

	/** Register this module and its admin hooks. */
	public static function register() {
		add_filter( 'inference_works_plugins', array( __CLASS__, 'register_self' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( IWCAT_FILE ), array( __CLASS__, 'action_links' ) );
		add_action( 'admin_menu', array( __CLASS__, 'add_parent' ), 9 );
		add_action( 'admin_menu', array( __CLASS__, 'add_pages' ), 10 );
		add_action( 'admin_menu', array( __CLASS__, 'rename_overview' ), 999 );
	}

	/** Register the parent exactly once, regardless of plugin load order. */
	public static function add_parent() {
		global $admin_page_hooks;
		if ( ! empty( $admin_page_hooks[ self::PARENT_SLUG ] ) ) {
			return;
		}
		add_menu_page(
			'Inference Works',
			'Inference Works',
			self::CAPABILITY,
			self::PARENT_SLUG,
			array( __CLASS__, 'render_overview' ),
			self::icon_data_uri(),
			56
		);
		add_submenu_page(
			self::PARENT_SLUG,
			'Inference Works',
			__( 'Overview', 'inference-works-category-merchandising' ),
			self::CAPABILITY,
			self::PARENT_SLUG,
			array( __CLASS__, 'render_overview' ),
			0
		);
	}

	/** Keep the first, automatically generated entry named Overview. */
	public static function rename_overview() {
		global $submenu;
		if ( isset( $submenu[ self::PARENT_SLUG ][0][2] ) && self::PARENT_SLUG === $submenu[ self::PARENT_SLUG ][0][2] ) {
			// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Rename the shared WordPress menu entry as required by the contract.
			$submenu[ self::PARENT_SLUG ][0][0] = __( 'Overview', 'inference-works-category-merchandising' );
		}
	}

	/** Register the single module page. */
	public static function add_pages() {
		add_submenu_page(
			self::PARENT_SLUG,
			__( 'Inference Works – Category Merchandising for WooCommerce', 'inference-works-category-merchandising' ),
			__( 'Product categories', 'inference-works-category-merchandising' ),
			self::CAPABILITY,
			self::PAGE_SLUG,
			array( SettingsPage::class, 'render' )
		);
	}

	/**
	 * Register local metadata without remote requests.
	 *
	 * @param array $plugins Registered plugins.
	 * @return array
	 */
	public static function register_self( $plugins ) {
		$license = \InferenceWorks\CategoryMerchandising\Licensing::state();
		$plugins[ self::PAGE_SLUG ] = array(
			'name'        => __( 'Inference Works – Category Merchandising for WooCommerce', 'inference-works-category-merchandising' ),
			'version'     => IWCAT_VERSION,
			'description' => __( 'Independent product order for each WooCommerce category.', 'inference-works-category-merchandising' ),
			'settings'    => self::settings_url(),
			// From stored options only: the index has never been built yet.
			'status'      => 'ok',
			'order'       => 40,
			// Contract extensions: free|pro and the plan title, from the SDK's local state only.
			'edition'     => $license['edition'],
			'plan'        => $license['plan'],
		);
		return $plugins;
	}

	/**
	 * Settings link shared by cards, metaboxes and action links.
	 *
	 * @return string
	 */
	public static function settings_url() {
		return admin_url( 'admin.php?page=' . self::PAGE_SLUG );
	}

	/**
	 * Add Settings on the installed plugins screen.
	 *
	 * @param array $links Action links.
	 * @return array
	 */
	public static function action_links( $links ) {
		if ( current_user_can( self::CAPABILITY ) ) {
			array_unshift( $links, '<a href="' . esc_url( self::settings_url() ) . '">' . esc_html__( 'Settings', 'inference-works-category-merchandising' ) . '</a>' );
		}
		return $links;
	}

	/** Redirect old, read-only settings URLs, keeping their query parameters. */
	public static function redirect_legacy() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Navigation only; no data is changed.
		$page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( self::LEGACY_SLUG !== $page ) {
			return;
		}
		$params = map_deep( wp_unslash( $_GET ), 'sanitize_text_field' );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$params['page'] = self::PAGE_SLUG;

		wp_safe_redirect( add_query_arg( $params, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Monochrome matrix icon. Source: assets/img/iw-menu-icon.svg.
	 *
	 * @return string
	 */
	public static function icon_data_uri() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20"><g fill="#a7aaad"><rect x="2" y="2" width="4" height="4"/><rect x="8" y="2" width="4" height="4"/><rect x="14" y="2" width="4" height="4"/><rect x="2" y="8" width="4" height="4"/><rect x="8" y="8" width="4" height="4"/><rect x="14" y="8" width="4" height="4"/><rect x="2" y="14" width="4" height="4"/><rect x="8" y="14" width="4" height="4"/><rect x="14" y="14" width="4" height="4"/></g></svg>';
		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Inline local menu icon, not executable code.
	}

	/** Render the same registry-driven overview in every implementing plugin. */
	public static function render_overview() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		$plugins = apply_filters( 'inference_works_plugins', array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared Inference Works contract hook.
		if ( ! is_array( $plugins ) ) {
			$plugins = array();
		}
		$plugins = array_filter( $plugins, 'is_array' );
		uksort(
			$plugins,
			static function ( $left, $right ) use ( $plugins ) {
				$left_order  = isset( $plugins[ $left ]['order'] ) ? (int) $plugins[ $left ]['order'] : 100;
				$right_order = isset( $plugins[ $right ]['order'] ) ? (int) $plugins[ $right ]['order'] : 100;
				$comparison  = $left_order <=> $right_order;
				return 0 === $comparison ? strcmp( $left, $right ) : $comparison;
			}
		);
		$statuses = array(
			'ok'          => __( 'Ready', 'inference-works-category-merchandising' ),
			'needs_setup' => __( 'Needs setup', 'inference-works-category-merchandising' ),
			'error'       => __( 'Error', 'inference-works-category-merchandising' ),
		);
		echo '<div class="wrap"><h1>Inference Works</h1>';
		foreach ( $plugins as $plugin ) {
			$status = isset( $plugin['status'], $statuses[ $plugin['status'] ] ) ? $plugin['status'] : 'needs_setup';
			echo '<div class="card">';
			echo '<h2>' . esc_html( isset( $plugin['name'] ) ? $plugin['name'] : '' ) . '</h2>';
			if ( isset( $plugin['version'] ) ) {
				/* translators: %s: installed plugin version. */
				echo '<p>' . esc_html( sprintf( __( 'Version: %s', 'inference-works-category-merchandising' ), $plugin['version'] ) ) . '</p>';
			}
			echo '<p>' . esc_html( isset( $plugin['description'] ) ? $plugin['description'] : '' ) . '</p>';
			echo '<p>' . esc_html( $statuses[ $status ] ) . '</p>';
			if ( isset( $plugin['edition'] ) && 'pro' === $plugin['edition'] ) {
				echo '<p>' . esc_html( trim( 'Pro ' . ( empty( $plugin['plan'] ) || 'Pro' === $plugin['plan'] ? '' : '(' . $plugin['plan'] . ')' ) ) ) . '</p>';
			} elseif ( isset( $plugin['edition'] ) ) {
				echo '<p>' . esc_html__( 'Free', 'inference-works-category-merchandising' ) . '</p>';
			}
			if ( isset( $plugin['settings'] ) ) {
				echo '<p><a class="button" href="' . esc_url( $plugin['settings'] ) . '">' . esc_html__( 'Settings', 'inference-works-category-merchandising' ) . '</a></p>';
			}
			echo '</div>';
		}
		echo '<p><a href="https://inferenceworks.eu/">Inference Works</a></p></div>';
	}
}
