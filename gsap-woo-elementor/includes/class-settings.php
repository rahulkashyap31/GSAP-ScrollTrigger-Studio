<?php
/**
 * Admin Settings Page, Modern Dashboard UI & Option Management.
 *
 * @package GSAP_Woo_Elementor
 */

defined( 'ABSPATH' ) || exit;

/**
 * Manages plugin options and the WordPress admin dashboard UI.
 */
final class GSAP_Woo_Elementor_Settings {

	const OPTION_KEY = 'gsap_woo_elementor_settings';
	const PAGE_SLUG  = 'gsap-woo-elementor';

	/**
	 * Singleton instance.
	 *
	 * @var GSAP_Woo_Elementor_Settings|null
	 */
	private static $instance = null;

	/**
	 * Admin page hook suffix.
	 *
	 * @var string
	 */
	private $page_hook = '';

	/**
	 * Get singleton instance.
	 *
	 * @return GSAP_Woo_Elementor_Settings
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
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_post_gsap_woo_reset_settings', array( $this, 'handle_reset' ) );
	}

	/**
	 * Default plugin settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			// General & compatibility.
			'enable_plugin'               => 1,
			'disable_in_elementor_editor' => 1,
			'respect_reduced_motion'      => 1,
			'ignore_mobile_resize'        => 1,
			'avoid_duplicate_gsap'        => 1,
			'load_only_when_needed'       => 0,

			// WooCommerce Grid Motion (Scroll / Mouse Wheel L<->R + Reveal).
			'woo_grid_enable'             => 1,
			'woo_grid_selector'           => '.woocommerce ul.products li.product, .elementor-widget-woocommerce-products .product, .elementor-loop-container .e-loop-item',
			'woo_grid_mode'               => 'scroll-scrub',
			'woo_grid_direction'          => 'alternate',
			'woo_grid_scrub'              => 0.8,
			'woo_grid_scrub_distance'     => 140,
			'woo_grid_wheel_boost'        => 1,
			'woo_grid_fade_with_scroll'   => 0,

			// U-Shaped 3D Virtual Room Fine-Tuning + [room_gallery] Shortcode.
			'u_room_perspective'          => 1000,
			'u_center_gap'                => 26,
			'u_center_scale'              => 1.0,
			'u_left_x'                    => 430,
			'u_left_y'                    => 0,
			'u_left_width'                => 250,
			'u_left_height'               => 330,
			'u_left_rotate'               => 58,
			'u_right_x'                   => 430,
			'u_right_y'                   => 0,
			'u_right_width'               => 250,
			'u_right_height'              => 330,
			'u_right_rotate'              => -58,
			'room_source'                 => class_exists( 'WooCommerce' ) ? 'woocommerce' : 'media',
			'room_media_ids'              => '',
			'room_woo_filter'             => 'all',
			'room_woo_category'           => '',
			'room_woo_limit'              => 10,
			'room_show_title'             => 1,
			'room_show_price'             => 1,

			'woo_grid_preset'             => 'fade-up',
			'woo_grid_duration'           => 0.7,
			'woo_grid_stagger'            => 0.08,
			'woo_grid_distance'           => 40,
			'woo_grid_ease'               => 'power3.out',
			'woo_grid_start'              => 'top 88%',
			'woo_grid_once'               => 1,
			'woo_grid_hover_enable'       => 1,

			// WooCommerce Single Product Page.
			'woo_single_enable'           => 1,
			'woo_single_gallery_preset'   => 'fade-right',
			'woo_single_summary_preset'   => 'fade-up',
			'woo_single_stagger_summary'  => 1,
			'woo_single_tabs_preset'      => 'fade-up',
			'woo_single_related_enable'   => 1,

			// Custom Selectors.
			'custom_selector'             => '',
			'custom_preset'               => 'fade-up',
			'custom_duration'             => 0.75,
			'custom_stagger'              => 0.08,
			'custom_start'                => 'top 85%',
		);
	}

	/**
	 * Retrieve merged settings.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_defaults() );
	}

	/**
	 * Grid animation modes.
	 *
	 * @return array
	 */
	public static function get_grid_modes() {
		return array(
			'scroll-scrub'        => __( 'Horizontal Scroll & Wheel Scrub (Left <-> Right)', 'gsap-woo-elementor' ),
			'wheel-strip'         => __( 'Horizontal Wheel & Drag Strip (Single Row Carousel)', 'gsap-woo-elementor' ),
			'five-panel-split'    => __( '5-Panel Split Canvas', 'gsap-woo-elementor' ),
			'polyptych'           => __( 'Polyptych (3D Hinged Gallery Panels)', 'gsap-woo-elementor' ),
			'wrap-around-gallery' => __( 'Wrap-Around Gallery Layout', 'gsap-woo-elementor' ),
			'symmetrical-room'    => __( 'Symmetrical Room Arrangement', 'gsap-woo-elementor' ),
			'u-shaped-gallery'    => __( 'U-Shaped Gallery Layout', 'gsap-woo-elementor' ),
			'batch-reveal'        => __( 'Staggered Grid Entrance Reveal', 'gsap-woo-elementor' ),
		);
	}

	/**
	 * Horizontal grid directions.
	 *
	 * @return array
	 */
	public static function get_grid_directions() {
		return array(
			'alternate' => __( 'Alternating Rows (Row 1 Left->Right, Row 2 Right->Left)', 'gsap-woo-elementor' ),
			'ltr'       => __( 'Left to Right on Scroll/Wheel Down (Reverses Up)', 'gsap-woo-elementor' ),
			'rtl'       => __( 'Right to Left on Scroll/Wheel Down (Reverses Up)', 'gsap-woo-elementor' ),
		);
	}

	/**
	 * Allowed animation presets.
	 *
	 * @return array
	 */
	public static function get_presets() {
		return array(
			'none'       => __( 'None (Disabled)', 'gsap-woo-elementor' ),
			'fade-up'    => __( 'Fade Up', 'gsap-woo-elementor' ),
			'fade-down'  => __( 'Fade Down', 'gsap-woo-elementor' ),
			'fade-left'  => __( 'Fade Left', 'gsap-woo-elementor' ),
			'fade-right' => __( 'Fade Right', 'gsap-woo-elementor' ),
			'fade-in'    => __( 'Fade In', 'gsap-woo-elementor' ),
			'zoom-in'    => __( 'Zoom In', 'gsap-woo-elementor' ),
			'zoom-out'   => __( 'Zoom Out', 'gsap-woo-elementor' ),
			'flip-up'    => __( 'Flip Up (3D)', 'gsap-woo-elementor' ),
		);
	}

	/**
	 * Allowed GSAP easing options.
	 *
	 * @return array
	 */
	public static function get_eases() {
		return array(
			'power2.out'    => 'power2.out (Smooth)',
			'power3.out'    => 'power3.out (Recommended)',
			'power4.out'    => 'power4.out (Snappy)',
			'expo.out'      => 'expo.out (Crisp)',
			'back.out(1.4)' => 'back.out(1.4) (Subtle Overshoot)',
			'sine.out'      => 'sine.out (Gentle)',
			'none'          => 'none (Linear)',
		);
	}

	/**
	 * Register top-level admin menu.
	 */
	public function register_menu() {
		$this->page_hook = add_menu_page(
			__( 'GSAP Woo & Elementor Animator', 'gsap-woo-elementor' ),
			__( 'GSAP Animator', 'gsap-woo-elementor' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' ),
			'dashicons-controls-play',
			58
		);
	}

	/**
	 * Register WordPress option.
	 */
	public function register_settings() {
		register_setting(
			self::PAGE_SLUG,
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => self::get_defaults(),
			)
		);
	}

	/**
	 * Enqueue admin dashboard CSS, GSAP, ScrollTrigger, and live preview JS.
	 *
	 * @param string $hook_suffix Current admin screen hook.
	 */
	public function enqueue_admin_assets( $hook_suffix ) {
		if ( $hook_suffix !== $this->page_hook ) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_style(
			'gsap-woo-admin-ui',
			GSAP_WOO_ELEMENTOR_URL . 'assets/css/admin-ui.css',
			array(),
			GSAP_WOO_ELEMENTOR_VERSION
		);

		wp_enqueue_script(
			'gsap-admin-vendor',
			GSAP_WOO_ELEMENTOR_URL . 'assets/vendor/gsap.min.js',
			array(),
			GSAP_WOO_LIB_VERSION,
			true
		);

		wp_enqueue_script(
			'gsap-scrolltrigger-admin-vendor',
			GSAP_WOO_ELEMENTOR_URL . 'assets/vendor/ScrollTrigger.min.js',
			array( 'gsap-admin-vendor' ),
			GSAP_WOO_LIB_VERSION,
			true
		);

		wp_enqueue_script(
			'gsap-woo-admin-ui',
			GSAP_WOO_ELEMENTOR_URL . 'assets/js/admin-ui.js',
			array( 'jquery', 'gsap-admin-vendor', 'gsap-scrolltrigger-admin-vendor' ),
			GSAP_WOO_ELEMENTOR_VERSION,
			true
		);
	}

	/**
	 * Handle Reset to Defaults action.
	 */
	public function handle_reset() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'gsap-woo-elementor' ) );
		}
		check_admin_referer( 'gsap_woo_reset_settings_nonce' );
		update_option( self::OPTION_KEY, self::get_defaults() );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'  => self::PAGE_SLUG,
					'reset' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Sanitize submitted options.
	 *
	 * @param array $input Raw submitted array.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$defaults   = self::get_defaults();
		$input      = is_array( $input ) ? $input : array();
		$presets    = array_keys( self::get_presets() );
		$eases      = array_keys( self::get_eases() );
		$modes      = array_keys( self::get_grid_modes() );
		$directions = array_keys( self::get_grid_directions() );

		$checkboxes = array(
			'enable_plugin',
			'disable_in_elementor_editor',
			'respect_reduced_motion',
			'ignore_mobile_resize',
			'avoid_duplicate_gsap',
			'load_only_when_needed',
			'woo_grid_enable',
			'woo_grid_wheel_boost',
			'woo_grid_fade_with_scroll',
			'woo_grid_once',
			'woo_grid_hover_enable',
			'woo_single_enable',
			'woo_single_stagger_summary',
			'woo_single_related_enable',
			'room_show_title',
			'room_show_price',
		);

		$output = array();
		foreach ( $checkboxes as $cb ) {
			$output[ $cb ] = ! empty( $input[ $cb ] ) ? 1 : 0;
		}

		$output['woo_grid_selector'] = isset( $input['woo_grid_selector'] )
			? sanitize_text_field( wp_unslash( $input['woo_grid_selector'] ) )
			: $defaults['woo_grid_selector'];

		$output['custom_selector'] = isset( $input['custom_selector'] )
			? sanitize_text_field( wp_unslash( $input['custom_selector'] ) )
			: '';

		$mode_val                = isset( $input['woo_grid_mode'] ) ? sanitize_key( $input['woo_grid_mode'] ) : $defaults['woo_grid_mode'];
		$output['woo_grid_mode'] = in_array( $mode_val, $modes, true ) ? $mode_val : $defaults['woo_grid_mode'];

		$dir_val                      = isset( $input['woo_grid_direction'] ) ? sanitize_key( $input['woo_grid_direction'] ) : $defaults['woo_grid_direction'];
		$output['woo_grid_direction'] = in_array( $dir_val, $directions, true ) ? $dir_val : $defaults['woo_grid_direction'];

		$output['woo_grid_scrub']          = $this->clamp_float( $input['woo_grid_scrub'] ?? $defaults['woo_grid_scrub'], 0.0, 3.0 );
		$output['woo_grid_scrub_distance'] = $this->clamp_int( $input['woo_grid_scrub_distance'] ?? $defaults['woo_grid_scrub_distance'], 20, 500 );

		// U-Shaped 3D Room & [room_gallery] Shortcode sanitization.
		$output['u_room_perspective'] = $this->clamp_int( $input['u_room_perspective'] ?? $defaults['u_room_perspective'], 450, 2500 );
		$output['u_center_gap']       = $this->clamp_int( $input['u_center_gap'] ?? $defaults['u_center_gap'], 0, 160 );
		$output['u_center_scale']     = $this->clamp_float( $input['u_center_scale'] ?? $defaults['u_center_scale'], 0.5, 1.8 );
		$output['u_left_x']           = $this->clamp_int( $input['u_left_x'] ?? $defaults['u_left_x'], 120, 900 );
		$output['u_left_y']           = $this->clamp_int( $input['u_left_y'] ?? $defaults['u_left_y'], -300, 300 );
		$output['u_left_width']       = $this->clamp_int( $input['u_left_width'] ?? $defaults['u_left_width'], 80, 500 );
		$output['u_left_height']      = $this->clamp_int( $input['u_left_height'] ?? $defaults['u_left_height'], 80, 600 );
		$output['u_left_rotate']      = $this->clamp_int( $input['u_left_rotate'] ?? $defaults['u_left_rotate'], -85, 85 );
		$output['u_right_x']          = $this->clamp_int( $input['u_right_x'] ?? $defaults['u_right_x'], 120, 900 );
		$output['u_right_y']          = $this->clamp_int( $input['u_right_y'] ?? $defaults['u_right_y'], -300, 300 );
		$output['u_right_width']      = $this->clamp_int( $input['u_right_width'] ?? $defaults['u_right_width'], 80, 500 );
		$output['u_right_height']     = $this->clamp_int( $input['u_right_height'] ?? $defaults['u_right_height'], 80, 600 );
		$output['u_right_rotate']     = $this->clamp_int( $input['u_right_rotate'] ?? $defaults['u_right_rotate'], -85, 85 );

		$r_src                      = isset( $input['room_source'] ) ? sanitize_key( $input['room_source'] ) : $defaults['room_source'];
		$output['room_source']      = in_array( $r_src, array( 'woocommerce', 'media' ), true ) ? $r_src : $defaults['room_source'];
		$raw_r_ids                  = isset( $input['room_media_ids'] ) ? sanitize_text_field( wp_unslash( $input['room_media_ids'] ) ) : '';
		$output['room_media_ids']   = implode( ',', array_filter( array_map( 'absint', explode( ',', $raw_r_ids ) ) ) );
		$r_flt                      = isset( $input['room_woo_filter'] ) ? sanitize_key( $input['room_woo_filter'] ) : 'all';
		$output['room_woo_filter']  = in_array( $r_flt, array( 'all', 'featured', 'onsale', 'best_selling' ), true ) ? $r_flt : 'all';
		$output['room_woo_category'] = isset( $input['room_woo_category'] ) ? sanitize_text_field( wp_unslash( $input['room_woo_category'] ) ) : '';
		$output['room_woo_limit']   = $this->clamp_int( $input['room_woo_limit'] ?? $defaults['room_woo_limit'], 5, 40 );

		$preset_keys = array(
			'woo_grid_preset',
			'woo_single_gallery_preset',
			'woo_single_summary_preset',
			'woo_single_tabs_preset',
			'custom_preset',
		);
		foreach ( $preset_keys as $pk ) {
			$val           = isset( $input[ $pk ] ) ? sanitize_key( $input[ $pk ] ) : $defaults[ $pk ];
			$output[ $pk ] = in_array( $val, $presets, true ) ? $val : $defaults[ $pk ];
		}

		$ease_val                = isset( $input['woo_grid_ease'] ) ? sanitize_text_field( wp_unslash( $input['woo_grid_ease'] ) ) : $defaults['woo_grid_ease'];
		$output['woo_grid_ease'] = in_array( $ease_val, $eases, true ) ? $ease_val : $defaults['woo_grid_ease'];

		$output['woo_grid_duration'] = $this->clamp_float( $input['woo_grid_duration'] ?? $defaults['woo_grid_duration'], 0.1, 5.0 );
		$output['woo_grid_stagger']  = $this->clamp_float( $input['woo_grid_stagger'] ?? $defaults['woo_grid_stagger'], 0.0, 1.0 );
		$output['woo_grid_distance'] = $this->clamp_int( $input['woo_grid_distance'] ?? $defaults['woo_grid_distance'], 0, 300 );

		$output['custom_duration'] = $this->clamp_float( $input['custom_duration'] ?? $defaults['custom_duration'], 0.1, 5.0 );
		$output['custom_stagger']  = $this->clamp_float( $input['custom_stagger'] ?? $defaults['custom_stagger'], 0.0, 1.0 );

		$output['woo_grid_start'] = ! empty( $input['woo_grid_start'] )
			? sanitize_text_field( wp_unslash( $input['woo_grid_start'] ) )
			: $defaults['woo_grid_start'];

		$output['custom_start'] = ! empty( $input['custom_start'] )
			? sanitize_text_field( wp_unslash( $input['custom_start'] ) )
			: $defaults['custom_start'];

		return $output;
	}

	/**
	 * Clamp float helper.
	 *
	 * @param mixed $val Value.
	 * @param float $min Min.
	 * @param float $max Max.
	 * @return float
	 */
	private function clamp_float( $val, $min, $max ) {
		return max( $min, min( $max, floatval( $val ) ) );
	}

	/**
	 * Clamp int helper.
	 *
	 * @param mixed $val Value.
	 * @param int   $min Min.
	 * @param int   $max Max.
	 * @return int
	 */
	private function clamp_int( $val, $min, $max ) {
		return max( $min, min( $max, intval( $val ) ) );
	}

	/**
	 * Render modern tabbed dashboard UI.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$s             = self::get_settings();
		$has_woo       = class_exists( 'WooCommerce' );
		$has_elementor = did_action( 'elementor/loaded' );
		$name_prefix   = self::OPTION_KEY;
		?>
		<div class="gsap-admin-wrap">
			<header class="gsap-admin-header">
				<div class="gsap-brand">
					<div class="gsap-logo-badge">GSAP</div>
					<div>
						<h1><?php esc_html_e( 'GSAP & ScrollTrigger Studio', 'gsap-woo-elementor' ); ?></h1>
						<p><?php esc_html_e( 'WooCommerce Product & Elementor Motion Controller', 'gsap-woo-elementor' ); ?></p>
					</div>
				</div>
				<div class="gsap-status-pills">
					<span class="gsap-pill gsap-pill--ok">
						<span class="gsap-dot"></span>
						<?php
						printf(
							/* translators: %s: GSAP version */
							esc_html__( 'GSAP v%s + ScrollTrigger', 'gsap-woo-elementor' ),
							esc_html( GSAP_WOO_LIB_VERSION )
						);
						?>
					</span>
					<span class="gsap-pill <?php echo $has_woo ? 'gsap-pill--ok' : 'gsap-pill--muted'; ?>">
						<span class="gsap-dot"></span>
						<?php echo $has_woo ? esc_html__( 'WooCommerce Active', 'gsap-woo-elementor' ) : esc_html__( 'WooCommerce Not Detected', 'gsap-woo-elementor' ); ?>
					</span>
					<span class="gsap-pill <?php echo $has_elementor ? 'gsap-pill--ok' : 'gsap-pill--muted'; ?>">
						<span class="gsap-dot"></span>
						<?php echo $has_elementor ? esc_html__( 'Elementor Active', 'gsap-woo-elementor' ) : esc_html__( 'Elementor Not Detected', 'gsap-woo-elementor' ); ?>
					</span>
				</div>
			</header>

			<?php if ( isset( $_GET['settings-updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="gsap-toast gsap-toast--success" role="status">
					<?php esc_html_e( 'GSAP settings saved successfully.', 'gsap-woo-elementor' ); ?>
				</div>
			<?php endif; ?>

			<?php if ( isset( $_GET['reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="gsap-toast gsap-toast--info" role="status">
					<?php esc_html_e( 'Settings restored to defaults.', 'gsap-woo-elementor' ); ?>
				</div>
			<?php endif; ?>

			<nav class="gsap-tabs" role="tablist" aria-label="<?php esc_attr_e( 'GSAP Settings Sections', 'gsap-woo-elementor' ); ?>">
				<button type="button" class="gsap-tab is-active" data-tab="grid-motion" role="tab" aria-selected="true">
					<?php esc_html_e( 'Product Grid Motion (L ↔ R)', 'gsap-woo-elementor' ); ?>
				</button>
				<button type="button" class="gsap-tab" data-tab="single-product" role="tab" aria-selected="false">
					<?php esc_html_e( 'Single Product', 'gsap-woo-elementor' ); ?>
				</button>
				<button type="button" class="gsap-tab" data-tab="elementor-compat" role="tab" aria-selected="false">
					<?php esc_html_e( 'Elementor & Compatibility', 'gsap-woo-elementor' ); ?>
				</button>
				<button type="button" class="gsap-tab" data-tab="custom-selectors" role="tab" aria-selected="false">
					<?php esc_html_e( 'Custom Selectors', 'gsap-woo-elementor' ); ?>
				</button>
			</nav>

			<form method="post" action="options.php" id="gsap-settings-form">
				<?php settings_fields( self::PAGE_SLUG ); ?>

				<div class="gsap-layout">
					<div class="gsap-main-col">

						<!-- TAB 1: Product Grid Motion -->
						<section class="gsap-panel is-active" data-panel="grid-motion">
							<div class="gsap-card">
								<div class="gsap-card-head">
									<div>
										<h2><?php esc_html_e( 'WooCommerce Product Grid Motion', 'gsap-woo-elementor' ); ?></h2>
										<p><?php esc_html_e( 'Move product rows left-to-right and right-to-left interactively as visitors scroll or turn the mouse wheel.', 'gsap-woo-elementor' ); ?></p>
									</div>
									<label class="gsap-switch">
										<input type="checkbox" name="<?php echo esc_attr( $name_prefix ); ?>[woo_grid_enable]" value="1" <?php checked( ! empty( $s['woo_grid_enable'] ) ); ?> data-preview-bind="gridEnabled" />
										<span class="gsap-slider"></span>
									</label>
								</div>

								<div class="gsap-field-group">
									<label class="gsap-label"><?php esc_html_e( 'Grid Motion Mode', 'gsap-woo-elementor' ); ?></label>
									<div class="gsap-mode-cards">
										<?php
										$mode_meta = array(
											'scroll-scrub'        => array(
												'title' => __( 'Scroll & Wheel Scrub (L ↔ R)', 'gsap-woo-elementor' ),
												'desc'  => __( 'Rows glide left-to-right & right-to-left tied directly to page scroll and mouse wheel.', 'gsap-woo-elementor' ),
											),
											'wheel-strip'         => array(
												'title' => __( 'Horizontal Wheel Strip', 'gsap-woo-elementor' ),
												'desc'  => __( 'Converts grid into a horizontal showcase driven by mouse wheel & vertical scroll.', 'gsap-woo-elementor' ),
											),
											'five-panel-split'    => array(
												'title' => __( '5-Panel Split Canvas', 'gsap-woo-elementor' ),
												'desc'  => __( '5 vertical split-canvas product panels moving in counter-balanced parallax on scroll.', 'gsap-woo-elementor' ),
											),
											'polyptych'           => array(
												'title' => __( 'Polyptych', 'gsap-woo-elementor' ),
												'desc'  => __( 'Hinged multi-panel gallery composition that unfolds in 3D perspective on scroll & wheel.', 'gsap-woo-elementor' ),
											),
											'wrap-around-gallery' => array(
												'title' => __( 'Wrap-Around Gallery Layout', 'gsap-woo-elementor' ),
												'desc'  => __( 'Curved panoramic gallery wall that wraps and spotlights products as you scroll or wheel.', 'gsap-woo-elementor' ),
											),
											'symmetrical-room'    => array(
												'title' => __( 'Symmetrical Room Arrangement', 'gsap-woo-elementor' ),
												'desc'  => __( 'Mirrored left/right gallery walls flanking an elevated center hero showcase.', 'gsap-woo-elementor' ),
											),
											'u-shaped-gallery'    => array(
												'title' => __( 'U-Shaped 3D Virtual Room', 'gsap-woo-elementor' ),
												'desc'  => __( '3-wall minimalist room (Center Triptych + angled Left & Right walls) with interactive wheel/swipe transitions.', 'gsap-woo-elementor' ),
											),
											'batch-reveal'        => array(
												'title' => __( 'Staggered Batch Reveal', 'gsap-woo-elementor' ),
												'desc'  => __( 'Classic entrance reveal as each product row enters the viewport.', 'gsap-woo-elementor' ),
											),
										);
										foreach ( $mode_meta as $mode_key => $info ) :
											?>
											<label class="gsap-mode-card <?php echo $s['woo_grid_mode'] === $mode_key ? 'is-selected' : ''; ?>">
												<input type="radio" name="<?php echo esc_attr( $name_prefix ); ?>[woo_grid_mode]" value="<?php echo esc_attr( $mode_key ); ?>" <?php checked( $s['woo_grid_mode'], $mode_key ); ?> data-preview-bind="mode" />
												<strong><?php echo esc_html( $info['title'] ); ?></strong>
												<span><?php echo esc_html( $info['desc'] ); ?></span>
											</label>
										<?php endforeach; ?>
									</div>
								</div>

								<!-- U-Shaped 3D Virtual Room Wall Fine-Tuning & [room_gallery] Shortcode -->
								<div class="gsap-u-room-controls" data-show-for-modes="u-shaped-gallery">
									<div class="gsap-divider"></div>
									<div class="gsap-field-group">
										<h3 class="gsap-subsection-title">
											<?php esc_html_e( 'U-Shaped 3D Virtual Room — Pixel Fine-Tuning & [room_gallery] Shortcode', 'gsap-woo-elementor' ); ?>
										</h3>
										<p class="gsap-help">
											<?php esc_html_e( 'Center Wall displays 3 products (1 large centerpiece + 2 medium side frames). Left & Right angled walls each hold 1 large tilted frame. Use [room_gallery] anywhere or enable U-Shaped mode on any WooCommerce/Elementor grid.', 'gsap-woo-elementor' ); ?>
										</p>
									</div>

									<div class="gsap-subgrid">
										<div class="gsap-field">
											<label class="gsap-label" for="u_room_perspective"><?php esc_html_e( 'Room Perspective (px)', 'gsap-woo-elementor' ); ?></label>
											<input type="number" id="u_room_perspective" min="450" max="2500" step="20" name="<?php echo esc_attr( $name_prefix ); ?>[u_room_perspective]" value="<?php echo esc_attr( $s['u_room_perspective'] ); ?>" data-preview-bind="uPerspective" />
										</div>
										<div class="gsap-field">
											<label class="gsap-label" for="u_center_gap"><?php esc_html_e( 'Center Frames Gap (px)', 'gsap-woo-elementor' ); ?></label>
											<input type="number" id="u_center_gap" min="0" max="160" step="2" name="<?php echo esc_attr( $name_prefix ); ?>[u_center_gap]" value="<?php echo esc_attr( $s['u_center_gap'] ); ?>" data-preview-bind="uCenterGap" />
										</div>
										<div class="gsap-field">
											<label class="gsap-label" for="u_center_scale"><?php esc_html_e( 'Center Frames Scale Ratio', 'gsap-woo-elementor' ); ?></label>
											<input type="number" id="u_center_scale" min="0.5" max="1.8" step="0.05" name="<?php echo esc_attr( $name_prefix ); ?>[u_center_scale]" value="<?php echo esc_attr( $s['u_center_scale'] ); ?>" data-preview-bind="uCenterScale" />
										</div>
										<div class="gsap-field">
											<label class="gsap-label"><?php esc_html_e( 'Shortcode Usage', 'gsap-woo-elementor' ); ?></label>
											<input type="text" class="gsap-code-input" readonly value="[room_gallery]" onclick="this.select();" />
										</div>

										<div class="gsap-wall-box">
											<h4><?php esc_html_e( 'Left Angled Wall Frame', 'gsap-woo-elementor' ); ?></h4>
											<div class="gsap-wall-numgrid">
												<div class="gsap-field">
													<label class="gsap-label" for="u_left_x"><?php esc_html_e( 'X-Offset (px)', 'gsap-woo-elementor' ); ?></label>
													<input type="number" id="u_left_x" min="120" max="900" step="5" name="<?php echo esc_attr( $name_prefix ); ?>[u_left_x]" value="<?php echo esc_attr( $s['u_left_x'] ); ?>" data-preview-bind="uLeftX" />
												</div>
												<div class="gsap-field">
													<label class="gsap-label" for="u_left_y"><?php esc_html_e( 'Y-Offset (px)', 'gsap-woo-elementor' ); ?></label>
													<input type="number" id="u_left_y" min="-300" max="300" step="5" name="<?php echo esc_attr( $name_prefix ); ?>[u_left_y]" value="<?php echo esc_attr( $s['u_left_y'] ); ?>" data-preview-bind="uLeftY" />
												</div>
												<div class="gsap-field">
													<label class="gsap-label" for="u_left_width"><?php esc_html_e( 'Width (px)', 'gsap-woo-elementor' ); ?></label>
													<input type="number" id="u_left_width" min="80" max="500" step="5" name="<?php echo esc_attr( $name_prefix ); ?>[u_left_width]" value="<?php echo esc_attr( $s['u_left_width'] ); ?>" data-preview-bind="uLeftW" />
												</div>
												<div class="gsap-field">
													<label class="gsap-label" for="u_left_height"><?php esc_html_e( 'Height (px)', 'gsap-woo-elementor' ); ?></label>
													<input type="number" id="u_left_height" min="80" max="600" step="5" name="<?php echo esc_attr( $name_prefix ); ?>[u_left_height]" value="<?php echo esc_attr( $s['u_left_height'] ); ?>" data-preview-bind="uLeftH" />
												</div>
												<div class="gsap-field gsap-field--full">
													<label class="gsap-label" for="u_left_rotate"><?php esc_html_e( 'Perspective Angle (rotateY deg)', 'gsap-woo-elementor' ); ?></label>
													<input type="number" id="u_left_rotate" min="-85" max="85" step="1" name="<?php echo esc_attr( $name_prefix ); ?>[u_left_rotate]" value="<?php echo esc_attr( $s['u_left_rotate'] ); ?>" data-preview-bind="uLeftRotate" />
												</div>
											</div>
										</div>

										<div class="gsap-wall-box">
											<h4><?php esc_html_e( 'Right Angled Wall Frame', 'gsap-woo-elementor' ); ?></h4>
											<div class="gsap-wall-numgrid">
												<div class="gsap-field">
													<label class="gsap-label" for="u_right_x"><?php esc_html_e( 'X-Offset (px)', 'gsap-woo-elementor' ); ?></label>
													<input type="number" id="u_right_x" min="120" max="900" step="5" name="<?php echo esc_attr( $name_prefix ); ?>[u_right_x]" value="<?php echo esc_attr( $s['u_right_x'] ); ?>" data-preview-bind="uRightX" />
												</div>
												<div class="gsap-field">
													<label class="gsap-label" for="u_right_y"><?php esc_html_e( 'Y-Offset (px)', 'gsap-woo-elementor' ); ?></label>
													<input type="number" id="u_right_y" min="-300" max="300" step="5" name="<?php echo esc_attr( $name_prefix ); ?>[u_right_y]" value="<?php echo esc_attr( $s['u_right_y'] ); ?>" data-preview-bind="uRightY" />
												</div>
												<div class="gsap-field">
													<label class="gsap-label" for="u_right_width"><?php esc_html_e( 'Width (px)', 'gsap-woo-elementor' ); ?></label>
													<input type="number" id="u_right_width" min="80" max="500" step="5" name="<?php echo esc_attr( $name_prefix ); ?>[u_right_width]" value="<?php echo esc_attr( $s['u_right_width'] ); ?>" data-preview-bind="uRightW" />
												</div>
												<div class="gsap-field">
													<label class="gsap-label" for="u_right_height"><?php esc_html_e( 'Height (px)', 'gsap-woo-elementor' ); ?></label>
													<input type="number" id="u_right_height" min="80" max="600" step="5" name="<?php echo esc_attr( $name_prefix ); ?>[u_right_height]" value="<?php echo esc_attr( $s['u_right_height'] ); ?>" data-preview-bind="uRightH" />
												</div>
												<div class="gsap-field gsap-field--full">
													<label class="gsap-label" for="u_right_rotate"><?php esc_html_e( 'Perspective Angle (rotateY deg)', 'gsap-woo-elementor' ); ?></label>
													<input type="number" id="u_right_rotate" min="-85" max="85" step="1" name="<?php echo esc_attr( $name_prefix ); ?>[u_right_rotate]" value="<?php echo esc_attr( $s['u_right_rotate'] ); ?>" data-preview-bind="uRightRotate" />
												</div>
											</div>
										</div>

										<!-- [room_gallery] Shortcode Content Source -->
										<div class="gsap-wall-box gsap-field--full">
											<h4><?php esc_html_e( '[room_gallery] Shortcode Content Source', 'gsap-woo-elementor' ); ?></h4>
											<div class="gsap-subgrid">
												<div class="gsap-field">
													<label class="gsap-label" for="room_source"><?php esc_html_e( 'Data Source', 'gsap-woo-elementor' ); ?></label>
													<select id="room_source" name="<?php echo esc_attr( $name_prefix ); ?>[room_source]">
														<option value="woocommerce" <?php selected( $s['room_source'], 'woocommerce' ); ?>><?php esc_html_e( 'WooCommerce Products', 'gsap-woo-elementor' ); ?></option>
														<option value="media" <?php selected( $s['room_source'], 'media' ); ?>><?php esc_html_e( 'WordPress Media Library Images', 'gsap-woo-elementor' ); ?></option>
													</select>
												</div>
												<div class="gsap-field">
													<label class="gsap-label" for="room_woo_filter"><?php esc_html_e( 'WooCommerce Filter', 'gsap-woo-elementor' ); ?></label>
													<select id="room_woo_filter" name="<?php echo esc_attr( $name_prefix ); ?>[room_woo_filter]">
														<option value="all" <?php selected( $s['room_woo_filter'], 'all' ); ?>><?php esc_html_e( 'Latest Products', 'gsap-woo-elementor' ); ?></option>
														<option value="featured" <?php selected( $s['room_woo_filter'], 'featured' ); ?>><?php esc_html_e( 'Featured Products', 'gsap-woo-elementor' ); ?></option>
														<option value="onsale" <?php selected( $s['room_woo_filter'], 'onsale' ); ?>><?php esc_html_e( 'On Sale Products', 'gsap-woo-elementor' ); ?></option>
														<option value="best_selling" <?php selected( $s['room_woo_filter'], 'best_selling' ); ?>><?php esc_html_e( 'Best Selling', 'gsap-woo-elementor' ); ?></option>
													</select>
												</div>
												<div class="gsap-field">
													<label class="gsap-label" for="room_woo_category"><?php esc_html_e( 'Product Category Slugs', 'gsap-woo-elementor' ); ?></label>
													<input type="text" id="room_woo_category" placeholder="art, shoes" name="<?php echo esc_attr( $name_prefix ); ?>[room_woo_category]" value="<?php echo esc_attr( $s['room_woo_category'] ); ?>" />
												</div>
												<div class="gsap-field">
													<label class="gsap-label" for="room_woo_limit"><?php esc_html_e( 'Product Count', 'gsap-woo-elementor' ); ?></label>
													<input type="number" id="room_woo_limit" min="5" max="40" name="<?php echo esc_attr( $name_prefix ); ?>[room_woo_limit]" value="<?php echo esc_attr( $s['room_woo_limit'] ); ?>" />
												</div>
												<div class="gsap-field gsap-field--full">
													<label class="gsap-label"><?php esc_html_e( 'Media Library Gallery Images', 'gsap-woo-elementor' ); ?></label>
													<input type="hidden" id="room_media_ids" name="<?php echo esc_attr( $name_prefix ); ?>[room_media_ids]" value="<?php echo esc_attr( $s['room_media_ids'] ); ?>" />
													<div class="gsap-media-bar">
														<button type="button" class="button button-secondary" id="gsap-room-select-media"><?php esc_html_e( 'Select / Upload Images', 'gsap-woo-elementor' ); ?></button>
														<button type="button" class="button-link-delete" id="gsap-room-clear-media"><?php esc_html_e( 'Clear', 'gsap-woo-elementor' ); ?></button>
													</div>
													<div class="gsap-media-thumbs" id="gsap-room-media-thumbs">
														<?php
														$r_ids = array_filter( array_map( 'absint', explode( ',', (string) $s['room_media_ids'] ) ) );
														foreach ( $r_ids as $att_id ) :
															$thumb = wp_get_attachment_image_url( $att_id, 'thumbnail' );
															if ( $thumb ) :
																?>
																<div class="gsap-media-thumb" data-id="<?php echo esc_attr( $att_id ); ?>">
																	<img src="<?php echo esc_url( $thumb ); ?>" alt="" />
																	<button type="button" class="gsap-media-remove" title="<?php esc_attr_e( 'Remove', 'gsap-woo-elementor' ); ?>">&times;</button>
																</div>
																<?php
															endif;
														endforeach;
														?>
													</div>
												</div>
												<div class="gsap-field gsap-field--full gsap-inline-checks">
													<label><input type="checkbox" name="<?php echo esc_attr( $name_prefix ); ?>[room_show_title]" value="1" <?php checked( ! empty( $s['room_show_title'] ) ); ?> /> <?php esc_html_e( 'Show Title', 'gsap-woo-elementor' ); ?></label>
													<label><input type="checkbox" name="<?php echo esc_attr( $name_prefix ); ?>[room_show_price]" value="1" <?php checked( ! empty( $s['room_show_price'] ) ); ?> /> <?php esc_html_e( 'Show Price / Caption', 'gsap-woo-elementor' ); ?></label>
												</div>
											</div>
										</div>
									</div>
								</div>

								<!-- Horizontal Scrub / Wheel Strip / Architectural Gallery Modes Controls -->
								<div class="gsap-subgrid" data-show-for-modes="scroll-scrub,wheel-strip,five-panel-split,polyptych,wrap-around-gallery,symmetrical-room,u-shaped-gallery">
									<div class="gsap-field">
										<label class="gsap-label" for="gsap_grid_direction"><?php esc_html_e( 'Horizontal Direction', 'gsap-woo-elementor' ); ?></label>
										<select id="gsap_grid_direction" name="<?php echo esc_attr( $name_prefix ); ?>[woo_grid_direction]" data-preview-bind="direction">
											<?php foreach ( self::get_grid_directions() as $k => $label ) : ?>
												<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $s['woo_grid_direction'], $k ); ?>><?php echo esc_html( $label ); ?></option>
											<?php endforeach; ?>
										</select>
										<p class="gsap-help"><?php esc_html_e( 'Scrolling or wheeling up automatically reverses the direction back smoothly.', 'gsap-woo-elementor' ); ?></p>
									</div>

									<div class="gsap-field">
										<label class="gsap-label" for="gsap_scrub_distance">
											<?php esc_html_e( 'Horizontal Travel Distance (px)', 'gsap-woo-elementor' ); ?>
											<span class="gsap-val-badge" data-val-for="gsap_scrub_distance"><?php echo esc_html( $s['woo_grid_scrub_distance'] ); ?>px</span>
										</label>
										<input type="range" id="gsap_scrub_distance" min="20" max="400" step="10" name="<?php echo esc_attr( $name_prefix ); ?>[woo_grid_scrub_distance]" value="<?php echo esc_attr( $s['woo_grid_scrub_distance'] ); ?>" data-preview-bind="scrubDistance" />
										<p class="gsap-help"><?php esc_html_e( 'How far rows slide Left <-> Right during scroll.', 'gsap-woo-elementor' ); ?></p>
									</div>

									<div class="gsap-field">
										<label class="gsap-label" for="gsap_scrub_smooth">
											<?php esc_html_e( 'Scrub / Wheel Inertia (s)', 'gsap-woo-elementor' ); ?>
											<span class="gsap-val-badge" data-val-for="gsap_scrub_smooth"><?php echo esc_html( $s['woo_grid_scrub'] ); ?>s</span>
										</label>
										<input type="range" id="gsap_scrub_smooth" min="0" max="2.5" step="0.1" name="<?php echo esc_attr( $name_prefix ); ?>[woo_grid_scrub]" value="<?php echo esc_attr( $s['woo_grid_scrub'] ); ?>" data-preview-bind="scrub" />
										<p class="gsap-help"><?php esc_html_e( '0s = locked 1:1 to wheel/scroll; 0.8s = silky GSAP catch-up.', 'gsap-woo-elementor' ); ?></p>
									</div>

									<div class="gsap-field gsap-toggles-inline">
										<label class="gsap-check-card">
											<input type="checkbox" name="<?php echo esc_attr( $name_prefix ); ?>[woo_grid_wheel_boost]" value="1" <?php checked( ! empty( $s['woo_grid_wheel_boost'] ) ); ?> data-preview-bind="wheelBoost" />
											<span>
												<strong><?php esc_html_e( 'Direct Mouse Wheel Glide', 'gsap-woo-elementor' ); ?></strong>
												<small><?php esc_html_e( 'Responds smoothly to mouse wheel & trackpad movement over the grid.', 'gsap-woo-elementor' ); ?></small>
											</span>
										</label>
										<label class="gsap-check-card">
											<input type="checkbox" name="<?php echo esc_attr( $name_prefix ); ?>[woo_grid_fade_with_scroll]" value="1" <?php checked( ! empty( $s['woo_grid_fade_with_scroll'] ) ); ?> data-preview-bind="fadeWithScroll" />
											<span>
												<strong><?php esc_html_e( 'Subtle Opacity Fade on Entry', 'gsap-woo-elementor' ); ?></strong>
												<small><?php esc_html_e( 'Leave off to keep products 100% opaque while gliding.', 'gsap-woo-elementor' ); ?></small>
											</span>
										</label>
									</div>
								</div>

								<!-- Batch Reveal Controls -->
								<div class="gsap-subgrid" data-show-for-modes="batch-reveal">
									<div class="gsap-field">
										<label class="gsap-label" for="woo_grid_preset"><?php esc_html_e( 'Reveal Preset', 'gsap-woo-elementor' ); ?></label>
										<select id="woo_grid_preset" name="<?php echo esc_attr( $name_prefix ); ?>[woo_grid_preset]" data-preview-bind="preset">
											<?php foreach ( self::get_presets() as $k => $label ) : ?>
												<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $s['woo_grid_preset'], $k ); ?>><?php echo esc_html( $label ); ?></option>
											<?php endforeach; ?>
										</select>
									</div>
									<div class="gsap-field">
										<label class="gsap-label" for="woo_grid_ease"><?php esc_html_e( 'Easing', 'gsap-woo-elementor' ); ?></label>
										<select id="woo_grid_ease" name="<?php echo esc_attr( $name_prefix ); ?>[woo_grid_ease]">
											<?php foreach ( self::get_eases() as $k => $label ) : ?>
												<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $s['woo_grid_ease'], $k ); ?>><?php echo esc_html( $label ); ?></option>
											<?php endforeach; ?>
										</select>
									</div>
									<div class="gsap-field">
										<label class="gsap-label" for="woo_grid_duration"><?php esc_html_e( 'Duration (s)', 'gsap-woo-elementor' ); ?></label>
										<input type="number" id="woo_grid_duration" min="0.1" max="5" step="0.05" name="<?php echo esc_attr( $name_prefix ); ?>[woo_grid_duration]" value="<?php echo esc_attr( $s['woo_grid_duration'] ); ?>" />
									</div>
									<div class="gsap-field">
										<label class="gsap-label" for="woo_grid_stagger"><?php esc_html_e( 'Batch Stagger (s)', 'gsap-woo-elementor' ); ?></label>
										<input type="number" id="woo_grid_stagger" min="0" max="1" step="0.01" name="<?php echo esc_attr( $name_prefix ); ?>[woo_grid_stagger]" value="<?php echo esc_attr( $s['woo_grid_stagger'] ); ?>" />
									</div>
									<div class="gsap-field">
										<label class="gsap-label" for="woo_grid_distance"><?php esc_html_e( 'Offset Distance (px)', 'gsap-woo-elementor' ); ?></label>
										<input type="number" id="woo_grid_distance" min="0" max="300" step="5" name="<?php echo esc_attr( $name_prefix ); ?>[woo_grid_distance]" value="<?php echo esc_attr( $s['woo_grid_distance'] ); ?>" />
									</div>
									<div class="gsap-field">
										<label class="gsap-label" for="woo_grid_start"><?php esc_html_e( 'Trigger Start', 'gsap-woo-elementor' ); ?></label>
										<input type="text" id="woo_grid_start" name="<?php echo esc_attr( $name_prefix ); ?>[woo_grid_start]" value="<?php echo esc_attr( $s['woo_grid_start'] ); ?>" />
									</div>
									<div class="gsap-field">
										<label class="gsap-check-card">
											<input type="checkbox" name="<?php echo esc_attr( $name_prefix ); ?>[woo_grid_once]" value="1" <?php checked( ! empty( $s['woo_grid_once'] ) ); ?> />
											<span>
												<strong><?php esc_html_e( 'Play Reveal Once', 'gsap-woo-elementor' ); ?></strong>
												<small><?php esc_html_e( 'Clears inline transforms after reveal for sticky/modal compatibility.', 'gsap-woo-elementor' ); ?></small>
											</span>
										</label>
									</div>
								</div>

								<div class="gsap-divider"></div>

								<div class="gsap-subgrid">
									<div class="gsap-field gsap-field--full">
										<label class="gsap-label" for="woo_grid_selector"><?php esc_html_e( 'Product Card CSS Selectors', 'gsap-woo-elementor' ); ?></label>
										<input type="text" id="woo_grid_selector" class="gsap-code-input" name="<?php echo esc_attr( $name_prefix ); ?>[woo_grid_selector]" value="<?php echo esc_attr( $s['woo_grid_selector'] ); ?>" />
										<div class="gsap-quick-chips">
											<button type="button" class="gsap-chip" data-append-selector=".woocommerce ul.products li.product">+ WooCommerce Shop</button>
											<button type="button" class="gsap-chip" data-append-selector=".elementor-widget-woocommerce-products .product">+ Elementor Products</button>
											<button type="button" class="gsap-chip" data-append-selector=".elementor-loop-container .e-loop-item">+ Elementor Loop Grid</button>
											<button type="button" class="gsap-chip" data-append-selector=".wc-block-grid__product">+ Woo Blocks</button>
										</div>
									</div>

									<div class="gsap-field gsap-field--full">
										<label class="gsap-check-card">
											<input type="checkbox" name="<?php echo esc_attr( $name_prefix ); ?>[woo_grid_hover_enable]" value="1" <?php checked( ! empty( $s['woo_grid_hover_enable'] ) ); ?> data-preview-bind="hoverEnable" />
											<span>
												<strong><?php esc_html_e( 'GSAP Product Card Hover Lift & Image Zoom', 'gsap-woo-elementor' ); ?></strong>
												<small><?php esc_html_e( 'Smooth pointer-only card elevation and product thumbnail zoom on hover.', 'gsap-woo-elementor' ); ?></small>
											</span>
										</label>
									</div>
								</div>
							</div>
						</section>

						<!-- TAB 2: Single Product -->
						<section class="gsap-panel" data-panel="single-product">
							<div class="gsap-card">
								<div class="gsap-card-head">
									<div>
										<h2><?php esc_html_e( 'WooCommerce Single Product Page', 'gsap-woo-elementor' ); ?></h2>
										<p><?php esc_html_e( 'Works on standard WooCommerce product templates and Elementor Theme Builder Single Product layouts.', 'gsap-woo-elementor' ); ?></p>
									</div>
									<label class="gsap-switch">
										<input type="checkbox" name="<?php echo esc_attr( $name_prefix ); ?>[woo_single_enable]" value="1" <?php checked( ! empty( $s['woo_single_enable'] ) ); ?> />
										<span class="gsap-slider"></span>
									</label>
								</div>

								<div class="gsap-subgrid">
									<div class="gsap-field">
										<label class="gsap-label" for="woo_single_gallery_preset"><?php esc_html_e( 'Product Gallery Animation', 'gsap-woo-elementor' ); ?></label>
										<select id="woo_single_gallery_preset" name="<?php echo esc_attr( $name_prefix ); ?>[woo_single_gallery_preset]">
											<?php foreach ( self::get_presets() as $k => $label ) : ?>
												<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $s['woo_single_gallery_preset'], $k ); ?>><?php echo esc_html( $label ); ?></option>
											<?php endforeach; ?>
										</select>
									</div>

									<div class="gsap-field">
										<label class="gsap-label" for="woo_single_summary_preset"><?php esc_html_e( 'Product Summary Animation', 'gsap-woo-elementor' ); ?></label>
										<select id="woo_single_summary_preset" name="<?php echo esc_attr( $name_prefix ); ?>[woo_single_summary_preset]">
											<?php foreach ( self::get_presets() as $k => $label ) : ?>
												<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $s['woo_single_summary_preset'], $k ); ?>><?php echo esc_html( $label ); ?></option>
											<?php endforeach; ?>
										</select>
									</div>

									<div class="gsap-field">
										<label class="gsap-label" for="woo_single_tabs_preset"><?php esc_html_e( 'Product Tabs & Description', 'gsap-woo-elementor' ); ?></label>
										<select id="woo_single_tabs_preset" name="<?php echo esc_attr( $name_prefix ); ?>[woo_single_tabs_preset]">
											<?php foreach ( self::get_presets() as $k => $label ) : ?>
												<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $s['woo_single_tabs_preset'], $k ); ?>><?php echo esc_html( $label ); ?></option>
											<?php endforeach; ?>
										</select>
									</div>

									<div class="gsap-field gsap-toggles-inline">
										<label class="gsap-check-card">
											<input type="checkbox" name="<?php echo esc_attr( $name_prefix ); ?>[woo_single_stagger_summary]" value="1" <?php checked( ! empty( $s['woo_single_stagger_summary'] ) ); ?> />
											<span>
												<strong><?php esc_html_e( 'Stagger Summary Elements', 'gsap-woo-elementor' ); ?></strong>
												<small><?php esc_html_e( 'Title, rating, price, description, add-to-cart, and meta enter sequentially.', 'gsap-woo-elementor' ); ?></small>
											</span>
										</label>

										<label class="gsap-check-card">
											<input type="checkbox" name="<?php echo esc_attr( $name_prefix ); ?>[woo_single_related_enable]" value="1" <?php checked( ! empty( $s['woo_single_related_enable'] ) ); ?> />
											<span>
												<strong><?php esc_html_e( 'Animate Related & Upsell Products', 'gsap-woo-elementor' ); ?></strong>
												<small><?php esc_html_e( 'Applies grid motion to related/upsell product shelves.', 'gsap-woo-elementor' ); ?></small>
											</span>
										</label>
									</div>
								</div>
							</div>
						</section>

						<!-- TAB 3: Elementor & Compatibility -->
						<section class="gsap-panel" data-panel="elementor-compat">
							<div class="gsap-card">
								<div class="gsap-card-head">
									<div>
										<h2><?php esc_html_e( 'Elementor & Performance Guardrails', 'gsap-woo-elementor' ); ?></h2>
										<p><?php esc_html_e( 'Built to coexist safely with Elementor Editor, Popups, Loop Grids, Motion Effects, and caching plugins.', 'gsap-woo-elementor' ); ?></p>
									</div>
									<label class="gsap-switch">
										<input type="checkbox" name="<?php echo esc_attr( $name_prefix ); ?>[enable_plugin]" value="1" <?php checked( ! empty( $s['enable_plugin'] ) ); ?> />
										<span class="gsap-slider"></span>
									</label>
								</div>

								<div class="gsap-toggle-list">
									<label class="gsap-check-card">
										<input type="checkbox" name="<?php echo esc_attr( $name_prefix ); ?>[disable_in_elementor_editor]" value="1" <?php checked( ! empty( $s['disable_in_elementor_editor'] ) ); ?> />
										<span>
											<strong><?php esc_html_e( 'Safe Mode in Elementor Editor (Recommended)', 'gsap-woo-elementor' ); ?></strong>
											<small><?php esc_html_e( 'Keeps all widgets visible and avoids ScrollTrigger scroll jumps while editing in Elementor.', 'gsap-woo-elementor' ); ?></small>
										</span>
									</label>

									<label class="gsap-check-card">
										<input type="checkbox" name="<?php echo esc_attr( $name_prefix ); ?>[respect_reduced_motion]" value="1" <?php checked( ! empty( $s['respect_reduced_motion'] ) ); ?> />
										<span>
											<strong><?php esc_html_e( 'Respect Visitor Reduced Motion Setting', 'gsap-woo-elementor' ); ?></strong>
											<small><?php esc_html_e( 'Automatically disables motion when prefers-reduced-motion: reduce is set.', 'gsap-woo-elementor' ); ?></small>
										</span>
									</label>

									<label class="gsap-check-card">
										<input type="checkbox" name="<?php echo esc_attr( $name_prefix ); ?>[ignore_mobile_resize]" value="1" <?php checked( ! empty( $s['ignore_mobile_resize'] ) ); ?> />
										<span>
											<strong><?php esc_html_e( 'Ignore Mobile Address-Bar Resize', 'gsap-woo-elementor' ); ?></strong>
											<small><?php esc_html_e( 'Prevents ScrollTrigger layout jumps when mobile browser toolbars collapse.', 'gsap-woo-elementor' ); ?></small>
										</span>
									</label>

									<label class="gsap-check-card">
										<input type="checkbox" name="<?php echo esc_attr( $name_prefix ); ?>[avoid_duplicate_gsap]" value="1" <?php checked( ! empty( $s['avoid_duplicate_gsap'] ) ); ?> />
										<span>
											<strong><?php esc_html_e( 'Prevent Duplicate GSAP Script Loading', 'gsap-woo-elementor' ); ?></strong>
											<small><?php esc_html_e( 'Reuses existing "gsap" WordPress script handle if another plugin already registered it.', 'gsap-woo-elementor' ); ?></small>
										</span>
									</label>

									<label class="gsap-check-card">
										<input type="checkbox" name="<?php echo esc_attr( $name_prefix ); ?>[load_only_when_needed]" value="1" <?php checked( ! empty( $s['load_only_when_needed'] ) ); ?> />
										<span>
											<strong><?php esc_html_e( 'Load Only on WooCommerce & Elementor Pages', 'gsap-woo-elementor' ); ?></strong>
											<small><?php esc_html_e( 'Leave off if you write custom GSAP snippets in non-Elementor pages/posts.', 'gsap-woo-elementor' ); ?></small>
										</span>
									</label>
								</div>

								<div class="gsap-info-box">
									<h3><?php esc_html_e( 'Where to Find GSAP Options in Elementor', 'gsap-woo-elementor' ); ?></h3>
									<ol>
										<li><?php esc_html_e( 'Dedicated Widget: Search "GSAP Woo Product Grid" in Elementor\'s left widget panel (General / WooCommerce category) and drag it onto your page.', 'gsap-woo-elementor' ); ?></li>
										<li><?php esc_html_e( 'Any Existing Widget, Section, or Container: Select the element -> open the Advanced tab -> expand "GSAP Scroll Animation" (supports both classic and Optimized Markup widgets).', 'gsap-woo-elementor' ); ?></li>
										<li><?php esc_html_e( 'For existing WooCommerce Products or Loop Grid widgets, choose "Grid Horizontal Scroll (L <-> R)" and set Child Selector to .product or .e-loop-item.', 'gsap-woo-elementor' ); ?></li>
									</ol>
								</div>
							</div>
						</section>

						<!-- TAB 4: Custom Selectors -->
						<section class="gsap-panel" data-panel="custom-selectors">
							<div class="gsap-card">
								<div class="gsap-card-head">
									<div>
										<h2><?php esc_html_e( 'Custom CSS Selectors', 'gsap-woo-elementor' ); ?></h2>
										<p><?php esc_html_e( 'Animate any extra theme, Gutenberg WooCommerce block, or Elementor class site-wide.', 'gsap-woo-elementor' ); ?></p>
									</div>
								</div>

								<div class="gsap-subgrid">
									<div class="gsap-field gsap-field--full">
										<label class="gsap-label" for="custom_selector"><?php esc_html_e( 'Custom CSS Selectors', 'gsap-woo-elementor' ); ?></label>
										<input type="text" id="custom_selector" class="gsap-code-input" placeholder=".my-promo-banner, .wc-block-grid__product" name="<?php echo esc_attr( $name_prefix ); ?>[custom_selector]" value="<?php echo esc_attr( $s['custom_selector'] ); ?>" />
									</div>

									<div class="gsap-field">
										<label class="gsap-label" for="custom_preset"><?php esc_html_e( 'Animation Preset', 'gsap-woo-elementor' ); ?></label>
										<select id="custom_preset" name="<?php echo esc_attr( $name_prefix ); ?>[custom_preset]">
											<?php foreach ( self::get_presets() as $k => $label ) : ?>
												<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $s['custom_preset'], $k ); ?>><?php echo esc_html( $label ); ?></option>
											<?php endforeach; ?>
										</select>
									</div>

									<div class="gsap-field">
										<label class="gsap-label" for="custom_start"><?php esc_html_e( 'ScrollTrigger Start', 'gsap-woo-elementor' ); ?></label>
										<input type="text" id="custom_start" name="<?php echo esc_attr( $name_prefix ); ?>[custom_start]" value="<?php echo esc_attr( $s['custom_start'] ); ?>" />
									</div>

									<div class="gsap-field">
										<label class="gsap-label" for="custom_duration"><?php esc_html_e( 'Duration (s)', 'gsap-woo-elementor' ); ?></label>
										<input type="number" id="custom_duration" min="0.1" max="5" step="0.05" name="<?php echo esc_attr( $name_prefix ); ?>[custom_duration]" value="<?php echo esc_attr( $s['custom_duration'] ); ?>" />
									</div>

									<div class="gsap-field">
										<label class="gsap-label" for="custom_stagger"><?php esc_html_e( 'Stagger (s)', 'gsap-woo-elementor' ); ?></label>
										<input type="number" id="custom_stagger" min="0" max="1" step="0.01" name="<?php echo esc_attr( $name_prefix ); ?>[custom_stagger]" value="<?php echo esc_attr( $s['custom_stagger'] ); ?>" />
									</div>
								</div>
							</div>
						</section>
					</div>

					<!-- RIGHT COLUMN: Live Interactive GSAP + ScrollTrigger Preview -->
					<aside class="gsap-preview-col">
						<div class="gsap-card gsap-preview-card">
							<div class="gsap-preview-head">
								<div>
									<h3><?php esc_html_e( 'Live Scroll & Wheel Preview', 'gsap-woo-elementor' ); ?></h3>
									<p><?php esc_html_e( 'Scroll or use your mouse wheel inside this box to test L ↔ R product motion.', 'gsap-woo-elementor' ); ?></p>
								</div>
								<button type="button" class="button button-small" id="gsap-preview-replay"><?php esc_html_e( 'Reset Scroll', 'gsap-woo-elementor' ); ?></button>
							</div>

							<div class="gsap-preview-viewport" id="gsap-preview-scroller">
								<div class="gsap-preview-spacer-top">
									<span>↓ <?php esc_html_e( 'Scroll or spin mouse wheel down / up', 'gsap-woo-elementor' ); ?></span>
								</div>

								<div class="gsap-preview-grid" id="gsap-preview-grid">
									<?php
									$demo_products = array(
										array( 'Sneaker Pro', '$129' ),
										array( 'Canvas Tote', '$48' ),
										array( 'Ceramic Mug', '$24' ),
										array( 'Chrono Watch', '$210' ),
										array( 'Wool Scarf', '$65' ),
										array( 'Studio Lamp', '$145' ),
									);
									foreach ( $demo_products as $idx => $prod ) :
										?>
										<div class="gsap-demo-product">
											<div class="gsap-demo-thumb">
												<span class="gsap-demo-badge">#<?php echo esc_html( $idx + 1 ); ?></span>
											</div>
											<div class="gsap-demo-title"><?php echo esc_html( $prod[0] ); ?></div>
											<div class="gsap-demo-price"><?php echo esc_html( $prod[1] ); ?></div>
										</div>
									<?php endforeach; ?>
								</div>

								<div class="gsap-preview-spacer-bottom">
									<span>↑ <?php esc_html_e( 'Wheel / scroll up to reverse direction', 'gsap-woo-elementor' ); ?></span>
								</div>
							</div>
						</div>
					</aside>
				</div>

				<div class="gsap-save-bar">
					<div class="gsap-save-status" id="gsap-dirty-indicator">
						<?php esc_html_e( 'All changes saved', 'gsap-woo-elementor' ); ?>
					</div>
					<div class="gsap-save-actions">
						<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=gsap_woo_reset_settings' ), 'gsap_woo_reset_settings_nonce' ) ); ?>" class="button button-secondary" onclick="return confirm('<?php echo esc_js( __( 'Reset all GSAP Animator settings to defaults?', 'gsap-woo-elementor' ) ); ?>');">
							<?php esc_html_e( 'Reset Defaults', 'gsap-woo-elementor' ); ?>
						</a>
						<?php submit_button( __( 'Save Settings', 'gsap-woo-elementor' ), 'primary large', 'submit', false ); ?>
					</div>
				</div>
			</form>
		</div>
		<?php
	}
}
