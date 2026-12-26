<?php
/**
 * Plugin Name:       GSAP & ScrollTrigger for WooCommerce & Elementor
 * Plugin URI:        https://gsap.com
 * Description:       Integrates GSAP 3.15.1 + ScrollTrigger into WordPress with zero-conflict Elementor editor/frontend support and configurable WooCommerce product animations.
 * Version:           1.6.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            GSAP WP Integration
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       gsap-woo-elementor
 * WC requires at least: 7.0
 * WC tested up to:   9.6
 * Elementor tested up to: 3.27
 *
 * Bundled GSAP & ScrollTrigger (v3.15.1) are licensed under GreenSock's Standard "No Charge" License:
 * https://gsap.com/standard-license
 */

defined( 'ABSPATH' ) || exit;

define( 'GSAP_WOO_ELEMENTOR_VERSION', '1.6.1' );
define( 'GSAP_WOO_LIB_VERSION', '3.15.1' );
define( 'GSAP_WOO_ELEMENTOR_FILE', __FILE__ );
define( 'GSAP_WOO_ELEMENTOR_DIR', plugin_dir_path( __FILE__ ) );
define( 'GSAP_WOO_ELEMENTOR_URL', plugin_dir_url( __FILE__ ) );

require_once GSAP_WOO_ELEMENTOR_DIR . 'includes/class-settings.php';
require_once GSAP_WOO_ELEMENTOR_DIR . 'includes/class-assets.php';
require_once GSAP_WOO_ELEMENTOR_DIR . 'includes/class-elementor.php';
require_once GSAP_WOO_ELEMENTOR_DIR . 'includes/class-room-shortcode.php';

/**
 * Main plugin bootstrap class.
 */
final class GSAP_Woo_Elementor_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var GSAP_Woo_Elementor_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return GSAP_Woo_Elementor_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		register_activation_hook( GSAP_WOO_ELEMENTOR_FILE, array( __CLASS__, 'activate' ) );

		add_action( 'before_woocommerce_init', array( $this, 'declare_wc_hpos_compatibility' ) );
		add_action( 'plugins_loaded', array( $this, 'init_modules' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( GSAP_WOO_ELEMENTOR_FILE ), array( $this, 'add_settings_link' ) );
	}

	/**
	 * Set default options on activation without overwriting existing user settings.
	 */
	public static function activate() {
		$option_key = GSAP_Woo_Elementor_Settings::OPTION_KEY;
		if ( false === get_option( $option_key ) ) {
			add_option( $option_key, GSAP_Woo_Elementor_Settings::get_defaults() );
		}
	}

	/**
	 * Declare WooCommerce High-Performance Order Storage (HPOS) compatibility.
	 */
	public function declare_wc_hpos_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', GSAP_WOO_ELEMENTOR_FILE, true );
		}
	}

	/**
	 * Initialize plugin subsystems.
	 */
	public function init_modules() {
		GSAP_Woo_Elementor_Settings::instance();
		GSAP_Woo_Elementor_Assets::instance();
		GSAP_Woo_Elementor_Elementor::instance();
		GSAP_Woo_Elementor_Room_Shortcode::instance();
	}

	/**
	 * Add Settings link on the Plugins list page.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function add_settings_link( $links ) {
		$url           = admin_url( 'admin.php?page=' . GSAP_Woo_Elementor_Settings::PAGE_SLUG );
		$settings_link = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'gsap-woo-elementor' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}
}

GSAP_Woo_Elementor_Plugin::instance();
