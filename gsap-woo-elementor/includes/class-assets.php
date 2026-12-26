<?php
/**
 * Script & Style Enqueueing with Elementor & WooCommerce Compatibility.
 *
 * @package GSAP_Woo_Elementor
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles asset registration, enqueuing, and frontend configuration injection.
 */
final class GSAP_Woo_Elementor_Assets {

	/**
	 * Singleton instance.
	 *
	 * @var GSAP_Woo_Elementor_Assets|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return GSAP_Woo_Elementor_Assets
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
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ), 25 );
		add_action( 'elementor/editor/before_enqueue_scripts', array( $this, 'enqueue_editor_assets' ) );
		add_filter( 'body_class', array( $this, 'filter_body_class' ) );
	}

	/**
	 * Determine whether Elementor is currently in active edit mode (backend editor iframe).
	 *
	 * @return bool
	 */
	public static function is_elementor_edit_mode() {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}

		$plugin = \Elementor\Plugin::$instance;
		if ( isset( $plugin->editor ) && method_exists( $plugin->editor, 'is_edit_mode' ) && $plugin->editor->is_edit_mode() ) {
			return true;
		}

		return false;
	}

	/**
	 * Determine whether Elementor is currently in editor or preview mode.
	 *
	 * @return bool
	 */
	public static function is_elementor_editor_or_preview() {
		if ( self::is_elementor_edit_mode() ) {
			return true;
		}

		if ( class_exists( '\Elementor\Plugin' ) ) {
			$plugin = \Elementor\Plugin::$instance;
			if ( isset( $plugin->preview ) && method_exists( $plugin->preview, 'is_preview_mode' ) && $plugin->preview->is_preview_mode() ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Determine if current request should load GSAP assets.
	 *
	 * @param array $settings Plugin settings.
	 * @return bool
	 */
	private function should_load_assets( $settings ) {
		if ( empty( $settings['enable_plugin'] ) ) {
			return false;
		}

		if ( empty( $settings['load_only_when_needed'] ) ) {
			return true;
		}

		if ( self::is_elementor_editor_or_preview() ) {
			return true;
		}

		if ( function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) ) {
			return true;
		}

		if ( class_exists( '\Elementor\Plugin' ) && is_singular() ) {
			$post_id = get_queried_object_id();
			if ( $post_id && isset( \Elementor\Plugin::$instance->documents ) ) {
				$doc = \Elementor\Plugin::$instance->documents->get( $post_id );
				if ( $doc && method_exists( $doc, 'is_built_with_elementor' ) && $doc->is_built_with_elementor() ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Register and enqueue GSAP, ScrollTrigger, and the Woo/Elementor animator.
	 */
	public function enqueue_frontend_assets() {
		$settings = GSAP_Woo_Elementor_Settings::get_settings();
		if ( ! $this->should_load_assets( $settings ) ) {
			return;
		}

		$this->force_enqueue_assets();
	}

	/**
	 * Register and enqueue all plugin scripts and styles (also callable from shortcodes).
	 */
	public function force_enqueue_assets() {
		if ( wp_script_is( 'gsap-woo-elementor', 'enqueued' ) ) {
			return;
		}

		$settings    = GSAP_Woo_Elementor_Settings::get_settings();
		$gsap_handle = 'gsap';

		if ( empty( $settings['avoid_duplicate_gsap'] ) || ! wp_script_is( $gsap_handle, 'registered' ) ) {
			wp_register_script(
				$gsap_handle,
				GSAP_WOO_ELEMENTOR_URL . 'assets/vendor/gsap.min.js',
				array(),
				GSAP_WOO_LIB_VERSION,
				true
			);
		}

		$st_handle = 'gsap-scrolltrigger';
		if ( empty( $settings['avoid_duplicate_gsap'] ) || ! wp_script_is( $st_handle, 'registered' ) ) {
			wp_register_script(
				$st_handle,
				GSAP_WOO_ELEMENTOR_URL . 'assets/vendor/ScrollTrigger.min.js',
				array( $gsap_handle ),
				GSAP_WOO_LIB_VERSION,
				true
			);
		}

		wp_enqueue_script( $gsap_handle );
		wp_enqueue_script( $st_handle );

		wp_enqueue_style(
			'gsap-woo-elementor',
			GSAP_WOO_ELEMENTOR_URL . 'assets/css/gsap-woo-elementor.css',
			array(),
			GSAP_WOO_ELEMENTOR_VERSION
		);

		$deps = array( $gsap_handle, $st_handle );
		if ( wp_script_is( 'jquery', 'registered' ) ) {
			$deps[] = 'jquery';
		}

		wp_enqueue_script(
			'gsap-woo-elementor',
			GSAP_WOO_ELEMENTOR_URL . 'assets/js/gsap-woo-elementor.js',
			$deps,
			GSAP_WOO_ELEMENTOR_VERSION,
			true
		);

		$is_editor = self::is_elementor_edit_mode();

		$config = array(
			'version'              => GSAP_WOO_ELEMENTOR_VERSION,
			'gsapVersion'          => GSAP_WOO_LIB_VERSION,
			'isElementorEditor'    => $is_editor,
			'disableInEditor'      => ! empty( $settings['disable_in_elementor_editor'] ),
			'respectReducedMotion' => ! empty( $settings['respect_reduced_motion'] ),
			'ignoreMobileResize'   => ! empty( $settings['ignore_mobile_resize'] ),
			'isSingleProduct'      => function_exists( 'is_product' ) && is_product(),
			'wooGrid'              => array(
				'enabled'        => ! empty( $settings['woo_grid_enable'] ),
				'selector'       => (string) $settings['woo_grid_selector'],
				'mode'           => (string) $settings['woo_grid_mode'],
				'direction'      => (string) $settings['woo_grid_direction'],
				'scrub'          => floatval( $settings['woo_grid_scrub'] ),
				'scrubDistance'  => intval( $settings['woo_grid_scrub_distance'] ),
				'wheelBoost'     => ! empty( $settings['woo_grid_wheel_boost'] ),
				'fadeWithScroll' => ! empty( $settings['woo_grid_fade_with_scroll'] ),
				'preset'         => (string) $settings['woo_grid_preset'],
				'duration'       => floatval( $settings['woo_grid_duration'] ),
				'stagger'        => floatval( $settings['woo_grid_stagger'] ),
				'distance'       => intval( $settings['woo_grid_distance'] ),
				'ease'           => (string) $settings['woo_grid_ease'],
				'start'          => (string) $settings['woo_grid_start'],
				'once'           => ! empty( $settings['woo_grid_once'] ),
				'hoverEnable'    => ! empty( $settings['woo_grid_hover_enable'] ),
				'uRoom'          => array(
					'perspective' => intval( $settings['u_room_perspective'] ),
					'centerGap'   => intval( $settings['u_center_gap'] ),
					'centerScale' => floatval( $settings['u_center_scale'] ),
					'leftX'       => intval( $settings['u_left_x'] ),
					'leftY'       => intval( $settings['u_left_y'] ),
					'leftW'       => intval( $settings['u_left_width'] ),
					'leftH'       => intval( $settings['u_left_height'] ),
					'leftRot'     => intval( $settings['u_left_rotate'] ),
					'rightX'      => intval( $settings['u_right_x'] ),
					'rightY'      => intval( $settings['u_right_y'] ),
					'rightW'      => intval( $settings['u_right_width'] ),
					'rightH'      => intval( $settings['u_right_height'] ),
					'rightRot'    => intval( $settings['u_right_rotate'] ),
				),
			),
			'wooSingle'            => array(
				'enabled'        => ! empty( $settings['woo_single_enable'] ),
				'galleryPreset'  => (string) $settings['woo_single_gallery_preset'],
				'summaryPreset'  => (string) $settings['woo_single_summary_preset'],
				'staggerSummary' => ! empty( $settings['woo_single_stagger_summary'] ),
				'tabsPreset'     => (string) $settings['woo_single_tabs_preset'],
				'relatedEnable'  => ! empty( $settings['woo_single_related_enable'] ),
			),
			'custom'               => array(
				'selector' => (string) $settings['custom_selector'],
				'preset'   => (string) $settings['custom_preset'],
				'duration' => floatval( $settings['custom_duration'] ),
				'stagger'  => floatval( $settings['custom_stagger'] ),
				'start'    => (string) $settings['custom_start'],
			),
		);

		wp_add_inline_script(
			'gsap-woo-elementor',
			'window.GsapWooConfig = ' . wp_json_encode( $config ) . ';',
			'before'
		);
	}

	/**
	 * Ensure CSS safeguard is loaded in Elementor editor frame.
	 */
	public function enqueue_editor_assets() {
		wp_enqueue_style(
			'gsap-woo-elementor-editor',
			GSAP_WOO_ELEMENTOR_URL . 'assets/css/gsap-woo-elementor.css',
			array(),
			GSAP_WOO_ELEMENTOR_VERSION
		);
	}

	/**
	 * Add helper body class when hover zoom is active.
	 *
	 * @param array $classes Body classes.
	 * @return array
	 */
	public function filter_body_class( $classes ) {
		$settings = GSAP_Woo_Elementor_Settings::get_settings();
		if ( ! empty( $settings['enable_plugin'] ) && ! empty( $settings['woo_grid_hover_enable'] ) ) {
			if ( ! ( ! empty( $settings['disable_in_elementor_editor'] ) && self::is_elementor_editor_or_preview() ) ) {
				$classes[] = 'gsap-woo-hover-active';
			}
		}
		return $classes;
	}
}
