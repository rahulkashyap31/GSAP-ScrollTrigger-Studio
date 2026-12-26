<?php
/**
 * Elementor Integration: Controls, Widget Registration & Render Attributes.
 *
 * @package GSAP_Woo_Elementor
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds a "GSAP Scroll Animation" panel to Elementor widgets, sections, columns, and containers,
 * and registers the dedicated "GSAP Woo Product Grid" Elementor widget.
 */
final class GSAP_Woo_Elementor_Elementor {

	/**
	 * Singleton instance.
	 *
	 * @var GSAP_Woo_Elementor_Elementor|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return GSAP_Woo_Elementor_Elementor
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
		if ( did_action( 'elementor/init' ) ) {
			$this->register_hooks();
		} else {
			add_action( 'elementor/init', array( $this, 'register_hooks' ) );
		}
	}

	/**
	 * Register Elementor control, widget, and render hooks.
	 */
	public function register_hooks() {
		// Universal section hook covering common, common-optimized, section, column, and container.
		add_action( 'elementor/element/after_section_end', array( $this, 'maybe_register_controls' ), 10, 3 );

		// Explicit hooks for common Elementor stacks as backup.
		add_action( 'elementor/element/common/_section_style/after_section_end', array( $this, 'register_controls' ), 10, 2 );
		add_action( 'elementor/element/common-optimized/_section_style/after_section_end', array( $this, 'register_controls' ), 10, 2 );
		add_action( 'elementor/element/section/section_advanced/after_section_end', array( $this, 'register_controls' ), 10, 2 );
		add_action( 'elementor/element/column/section_advanced/after_section_end', array( $this, 'register_controls' ), 10, 2 );
		add_action( 'elementor/element/container/section_layout/after_section_end', array( $this, 'register_controls' ), 10, 2 );

		// Register dedicated GSAP Woo Product Grid widget in Elementor widget panel.
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );

		// Output data-gsap-anim attributes cleanly on the frontend wrapper.
		add_action( 'elementor/frontend/before_render', array( $this, 'add_render_attributes' ), 10, 1 );
	}

	/**
	 * Register the dedicated Elementor widget.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
	 */
	public function register_widgets( $widgets_manager ) {
		require_once GSAP_WOO_ELEMENTOR_DIR . 'includes/class-elementor-widget.php';
		if ( class_exists( 'GSAP_Woo_Elementor_Product_Grid_Widget' ) ) {
			$widgets_manager->register( new GSAP_Woo_Elementor_Product_Grid_Widget() );
		}
		if ( class_exists( 'GSAP_Woo_Elementor_3D_Room_Widget' ) ) {
			$widgets_manager->register( new GSAP_Woo_Elementor_3D_Room_Widget() );
		}
	}

	/**
	 * Universal handler for elementor/element/after_section_end.
	 * Ensures controls appear on widgets (including Optimized Markup), sections, columns, and containers.
	 *
	 * @param \Elementor\Controls_Stack $element    Element instance.
	 * @param string                    $section_id Ended section ID.
	 * @param array                     $args       Section arguments.
	 */
	public function maybe_register_controls( $element, $section_id, $args ) {
		if ( ! ( $element instanceof \Elementor\Element_Base ) ) {
			return;
		}

		$target_sections = array(
			'_section_style',
			'section_advanced',
			'section_layout',
			'section_effects',
			'_section_responsive',
		);

		if ( ! in_array( $section_id, $target_sections, true ) ) {
			return;
		}

		$this->register_controls( $element, $args );
	}

	/**
	 * Register GSAP Scroll Animation controls inside Elementor Advanced tab.
	 *
	 * @param \Elementor\Controls_Stack $element Element instance.
	 * @param array                     $args    Section arguments.
	 */
	public function register_controls( $element, $args = array() ) {
		if ( ! class_exists( '\Elementor\Controls_Manager' ) ) {
			return;
		}

		// Prevent duplicate registration when both specific and universal hooks fire,
		// and skip adding a redundant Advanced-tab GSAP section to our own GSAP widgets.
		if ( method_exists( $element, 'get_name' ) && in_array( $element->get_name(), array( 'gsap_woo_product_grid', 'gsap_3d_room_gallery' ), true ) ) {
			return;
		}

		if ( method_exists( $element, 'get_controls' ) && null !== $element->get_controls( 'gsap_woo_section' ) ) {
			return;
		}

		$element->start_controls_section(
			'gsap_woo_section',
			array(
				'label' => esc_html__( 'GSAP Scroll Animation', 'gsap-woo-elementor' ),
				'tab'   => \Elementor\Controls_Manager::TAB_ADVANCED,
			)
		);

		$element->add_control(
			'gsap_enable',
			array(
				'label'        => esc_html__( 'Enable GSAP Animation', 'gsap-woo-elementor' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'gsap-woo-elementor' ),
				'label_off'    => esc_html__( 'No', 'gsap-woo-elementor' ),
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$element->add_control(
			'gsap_conflict_notice',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => '<small>' . esc_html__( 'Tip: Disable Elementor "Motion Effects" on this element to avoid transform conflicts. For WooCommerce Product Grids or Loop Grids, enter ".product" or ".e-loop-item" in Child Selector below.', 'gsap-woo-elementor' ) . '</small>',
				'content_classes' => 'elementor-descriptor',
				'condition'       => array(
					'gsap_enable' => 'yes',
				),
			)
		);

		$element->add_control(
			'gsap_preset',
			array(
				'label'     => esc_html__( 'Animation Preset', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'grid-scrub',
				'options'   => array(
					'grid-scrub'          => esc_html__( 'Grid Horizontal Scroll (L <-> R)', 'gsap-woo-elementor' ),
					'wheel-strip'         => esc_html__( 'Horizontal Wheel Strip (Carousel)', 'gsap-woo-elementor' ),
					'five-panel-split'    => esc_html__( '5-Panel Split Canvas', 'gsap-woo-elementor' ),
					'polyptych'           => esc_html__( 'Polyptych (3D Hinged Panels)', 'gsap-woo-elementor' ),
					'wrap-around-gallery' => esc_html__( 'Wrap-Around Gallery Layout', 'gsap-woo-elementor' ),
					'symmetrical-room'    => esc_html__( 'Symmetrical Room Arrangement', 'gsap-woo-elementor' ),
					'u-shaped-gallery'    => esc_html__( 'U-Shaped Gallery Layout', 'gsap-woo-elementor' ),
					'fade-up'             => esc_html__( 'Fade Up', 'gsap-woo-elementor' ),
					'fade-down'           => esc_html__( 'Fade Down', 'gsap-woo-elementor' ),
					'fade-left'           => esc_html__( 'Fade Left', 'gsap-woo-elementor' ),
					'fade-right'          => esc_html__( 'Fade Right', 'gsap-woo-elementor' ),
					'fade-in'             => esc_html__( 'Fade In', 'gsap-woo-elementor' ),
					'zoom-in'             => esc_html__( 'Zoom In', 'gsap-woo-elementor' ),
					'zoom-out'            => esc_html__( 'Zoom Out', 'gsap-woo-elementor' ),
					'flip-up'             => esc_html__( 'Flip Up (3D)', 'gsap-woo-elementor' ),
					'scrub-y'             => esc_html__( 'Scroll Scrub Parallax (Y)', 'gsap-woo-elementor' ),
				),
				'condition' => array(
					'gsap_enable' => 'yes',
				),
			)
		);

		$element->add_control(
			'gsap_grid_direction',
			array(
				'label'     => esc_html__( 'Horizontal Direction', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'alternate',
				'options'   => GSAP_Woo_Elementor_Settings::get_grid_directions(),
				'condition' => array(
					'gsap_enable' => 'yes',
					'gsap_preset' => array( 'grid-scrub', 'wheel-strip', 'five-panel-split', 'polyptych', 'wrap-around-gallery', 'symmetrical-room', 'u-shaped-gallery' ),
				),
			)
		);

		$element->add_control(
			'gsap_scrub',
			array(
				'label'     => esc_html__( 'Scrub / Wheel Smoothness (s)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 3,
				'step'      => 0.1,
				'default'   => 0.8,
				'condition' => array(
					'gsap_enable' => 'yes',
					'gsap_preset' => array( 'grid-scrub', 'wheel-strip', 'five-panel-split', 'polyptych', 'wrap-around-gallery', 'symmetrical-room', 'u-shaped-gallery' ),
				),
			)
		);

		$element->add_control(
			'gsap_child_selector',
			array(
				'label'       => esc_html__( 'Child Selector (Optional)', 'gsap-woo-elementor' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'placeholder' => '.product, .e-loop-item',
				'description' => esc_html__( 'Animate matching items inside this widget (ideal for WooCommerce Products or Loop Grid).', 'gsap-woo-elementor' ),
				'condition'   => array(
					'gsap_enable' => 'yes',
				),
			)
		);

		$element->add_control(
			'gsap_duration',
			array(
				'label'     => esc_html__( 'Duration (s)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 0.1,
				'max'       => 5,
				'step'      => 0.05,
				'default'   => 0.75,
				'condition' => array(
					'gsap_enable'  => 'yes',
					'gsap_preset!' => array( 'scrub-y', 'grid-scrub', 'wheel-strip', 'five-panel-split', 'polyptych', 'wrap-around-gallery', 'symmetrical-room', 'u-shaped-gallery' ),
				),
			)
		);

		$element->add_control(
			'gsap_delay',
			array(
				'label'     => esc_html__( 'Delay (s)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 3,
				'step'      => 0.05,
				'default'   => 0,
				'condition' => array(
					'gsap_enable'  => 'yes',
					'gsap_preset!' => array( 'scrub-y', 'grid-scrub', 'wheel-strip', 'five-panel-split', 'polyptych', 'wrap-around-gallery', 'symmetrical-room', 'u-shaped-gallery' ),
				),
			)
		);

		$element->add_control(
			'gsap_stagger',
			array(
				'label'     => esc_html__( 'Stagger (s)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 1,
				'step'      => 0.02,
				'default'   => 0.08,
				'condition' => array(
					'gsap_enable'          => 'yes',
					'gsap_child_selector!' => '',
					'gsap_preset!'         => array( 'scrub-y', 'grid-scrub', 'wheel-strip', 'five-panel-split', 'polyptych', 'wrap-around-gallery', 'symmetrical-room', 'u-shaped-gallery' ),
				),
			)
		);

		$element->add_control(
			'gsap_distance',
			array(
				'label'     => esc_html__( 'Distance / Travel (px)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 400,
				'step'      => 10,
				'default'   => 120,
				'condition' => array(
					'gsap_enable' => 'yes',
				),
			)
		);

		$element->add_control(
			'gsap_ease',
			array(
				'label'     => esc_html__( 'Easing', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'power3.out',
				'options'   => GSAP_Woo_Elementor_Settings::get_eases(),
				'condition' => array(
					'gsap_enable'  => 'yes',
					'gsap_preset!' => array( 'scrub-y', 'grid-scrub', 'wheel-strip', 'five-panel-split', 'polyptych', 'wrap-around-gallery', 'symmetrical-room', 'u-shaped-gallery' ),
				),
			)
		);

		$element->add_control(
			'gsap_start',
			array(
				'label'       => esc_html__( 'ScrollTrigger Start', 'gsap-woo-elementor' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => 'top 85%',
				'placeholder' => 'top 85%',
				'condition'   => array(
					'gsap_enable'  => 'yes',
					'gsap_preset!' => array( 'grid-scrub', 'wheel-strip', 'five-panel-split', 'polyptych', 'wrap-around-gallery', 'symmetrical-room', 'u-shaped-gallery' ),
				),
			)
		);

		$element->add_control(
			'gsap_end',
			array(
				'label'       => esc_html__( 'ScrollTrigger End', 'gsap-woo-elementor' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => 'bottom top',
				'placeholder' => 'bottom top',
				'condition'   => array(
					'gsap_enable' => 'yes',
					'gsap_preset' => 'scrub-y',
				),
			)
		);

		$element->add_control(
			'gsap_once',
			array(
				'label'        => esc_html__( 'Play Once', 'gsap-woo-elementor' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'gsap-woo-elementor' ),
				'label_off'    => esc_html__( 'No', 'gsap-woo-elementor' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array(
					'gsap_enable'  => 'yes',
					'gsap_preset!' => array( 'scrub-y', 'grid-scrub', 'wheel-strip', 'five-panel-split', 'polyptych', 'wrap-around-gallery', 'symmetrical-room', 'u-shaped-gallery' ),
				),
			)
		);

		$element->add_control(
			'gsap_hover_lift',
			array(
				'label'        => esc_html__( 'Hover Card Lift', 'gsap-woo-elementor' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'gsap-woo-elementor' ),
				'label_off'    => esc_html__( 'No', 'gsap-woo-elementor' ),
				'return_value' => 'yes',
				'default'      => '',
				'description'  => esc_html__( 'Adds smooth GSAP hover lift on pointer devices (applies to Child Selector items if set).', 'gsap-woo-elementor' ),
				'condition'    => array(
					'gsap_enable' => 'yes',
				),
			)
		);

		$element->add_control(
			'gsap_u_room_heading',
			array(
				'label'     => esc_html__( 'U-Shaped 3D Virtual Room Fine-Tuning', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
				'condition' => array(
					'gsap_enable' => 'yes',
					'gsap_preset' => 'u-shaped-gallery',
				),
			)
		);

		$element->add_control(
			'gsap_u_perspective',
			array(
				'label'     => esc_html__( 'Room Perspective (px)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 450,
				'max'       => 2500,
				'step'      => 20,
				'default'   => 1000,
				'condition' => array(
					'gsap_enable' => 'yes',
					'gsap_preset' => 'u-shaped-gallery',
				),
			)
		);

		$element->add_control(
			'gsap_u_center_gap',
			array(
				'label'     => esc_html__( 'Center Frames Gap (px)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 160,
				'step'      => 2,
				'default'   => 26,
				'condition' => array(
					'gsap_enable' => 'yes',
					'gsap_preset' => 'u-shaped-gallery',
				),
			)
		);

		$element->add_control(
			'gsap_u_center_scale',
			array(
				'label'     => esc_html__( 'Center Frames Scale Ratio', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 0.5,
				'max'       => 1.8,
				'step'      => 0.05,
				'default'   => 1.0,
				'condition' => array(
					'gsap_enable' => 'yes',
					'gsap_preset' => 'u-shaped-gallery',
				),
			)
		);

		$element->add_control(
			'gsap_u_left_x',
			array(
				'label'     => esc_html__( 'Left Wall X-Offset (px)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 120,
				'max'       => 900,
				'step'      => 5,
				'default'   => 430,
				'condition' => array(
					'gsap_enable' => 'yes',
					'gsap_preset' => 'u-shaped-gallery',
				),
			)
		);

		$element->add_control(
			'gsap_u_left_y',
			array(
				'label'     => esc_html__( 'Left Wall Y-Offset (px)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => -300,
				'max'       => 300,
				'step'      => 5,
				'default'   => 0,
				'condition' => array(
					'gsap_enable' => 'yes',
					'gsap_preset' => 'u-shaped-gallery',
				),
			)
		);

		$element->add_control(
			'gsap_u_left_w',
			array(
				'label'     => esc_html__( 'Left Wall Width (px)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 80,
				'max'       => 500,
				'step'      => 5,
				'default'   => 250,
				'condition' => array(
					'gsap_enable' => 'yes',
					'gsap_preset' => 'u-shaped-gallery',
				),
			)
		);

		$element->add_control(
			'gsap_u_left_h',
			array(
				'label'     => esc_html__( 'Left Wall Height (px)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 80,
				'max'       => 600,
				'step'      => 5,
				'default'   => 330,
				'condition' => array(
					'gsap_enable' => 'yes',
					'gsap_preset' => 'u-shaped-gallery',
				),
			)
		);

		$element->add_control(
			'gsap_u_left_rotate',
			array(
				'label'     => esc_html__( 'Left Wall RotateY (deg)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => -85,
				'max'       => 85,
				'step'      => 1,
				'default'   => 58,
				'condition' => array(
					'gsap_enable' => 'yes',
					'gsap_preset' => 'u-shaped-gallery',
				),
			)
		);

		$element->add_control(
			'gsap_u_right_x',
			array(
				'label'     => esc_html__( 'Right Wall X-Offset (px)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 120,
				'max'       => 900,
				'step'      => 5,
				'default'   => 430,
				'condition' => array(
					'gsap_enable' => 'yes',
					'gsap_preset' => 'u-shaped-gallery',
				),
			)
		);

		$element->add_control(
			'gsap_u_right_y',
			array(
				'label'     => esc_html__( 'Right Wall Y-Offset (px)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => -300,
				'max'       => 300,
				'step'      => 5,
				'default'   => 0,
				'condition' => array(
					'gsap_enable' => 'yes',
					'gsap_preset' => 'u-shaped-gallery',
				),
			)
		);

		$element->add_control(
			'gsap_u_right_w',
			array(
				'label'     => esc_html__( 'Right Wall Width (px)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 80,
				'max'       => 500,
				'step'      => 5,
				'default'   => 250,
				'condition' => array(
					'gsap_enable' => 'yes',
					'gsap_preset' => 'u-shaped-gallery',
				),
			)
		);

		$element->add_control(
			'gsap_u_right_h',
			array(
				'label'     => esc_html__( 'Right Wall Height (px)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 80,
				'max'       => 600,
				'step'      => 5,
				'default'   => 330,
				'condition' => array(
					'gsap_enable' => 'yes',
					'gsap_preset' => 'u-shaped-gallery',
				),
			)
		);

		$element->add_control(
			'gsap_u_right_rotate',
			array(
				'label'     => esc_html__( 'Right Wall RotateY (deg)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => -85,
				'max'       => 85,
				'step'      => 1,
				'default'   => -58,
				'condition' => array(
					'gsap_enable' => 'yes',
					'gsap_preset' => 'u-shaped-gallery',
				),
			)
		);

		$element->end_controls_section();
	}

	/**
	 * Attach data-gsap-anim attribute to Elementor elements on frontend render.
	 *
	 * @param \Elementor\Element_Base $element Elementor element instance.
	 */
	public function add_render_attributes( $element ) {
		$settings = $element->get_settings_for_display();

		if ( empty( $settings['gsap_enable'] ) || 'yes' !== $settings['gsap_enable'] ) {
			return;
		}

		$payload = array(
			'preset'        => ! empty( $settings['gsap_preset'] ) ? sanitize_key( $settings['gsap_preset'] ) : 'grid-scrub',
			'direction'     => ! empty( $settings['gsap_grid_direction'] ) ? sanitize_key( $settings['gsap_grid_direction'] ) : 'alternate',
			'scrub'         => isset( $settings['gsap_scrub'] ) ? floatval( $settings['gsap_scrub'] ) : 0.8,
			'childSelector' => ! empty( $settings['gsap_child_selector'] ) ? sanitize_text_field( $settings['gsap_child_selector'] ) : '',
			'duration'      => isset( $settings['gsap_duration'] ) ? floatval( $settings['gsap_duration'] ) : 0.75,
			'delay'         => isset( $settings['gsap_delay'] ) ? floatval( $settings['gsap_delay'] ) : 0,
			'stagger'       => isset( $settings['gsap_stagger'] ) ? floatval( $settings['gsap_stagger'] ) : 0.08,
			'distance'      => isset( $settings['gsap_distance'] ) ? intval( $settings['gsap_distance'] ) : 120,
			'ease'          => ! empty( $settings['gsap_ease'] ) ? sanitize_text_field( $settings['gsap_ease'] ) : 'power3.out',
			'start'         => ! empty( $settings['gsap_start'] ) ? sanitize_text_field( $settings['gsap_start'] ) : 'top 85%',
			'end'           => ! empty( $settings['gsap_end'] ) ? sanitize_text_field( $settings['gsap_end'] ) : 'bottom top',
			'once'          => isset( $settings['gsap_once'] ) ? ( 'yes' === $settings['gsap_once'] ) : true,
			'hoverLift'     => ! empty( $settings['gsap_hover_lift'] ) && 'yes' === $settings['gsap_hover_lift'],
			'uRoom'         => array(
				'perspective' => isset( $settings['gsap_u_perspective'] ) ? intval( $settings['gsap_u_perspective'] ) : 1000,
				'centerGap'   => isset( $settings['gsap_u_center_gap'] ) ? intval( $settings['gsap_u_center_gap'] ) : 26,
				'centerScale' => isset( $settings['gsap_u_center_scale'] ) ? floatval( $settings['gsap_u_center_scale'] ) : 1.0,
				'leftX'       => isset( $settings['gsap_u_left_x'] ) ? intval( $settings['gsap_u_left_x'] ) : 430,
				'leftY'       => isset( $settings['gsap_u_left_y'] ) ? intval( $settings['gsap_u_left_y'] ) : 0,
				'leftW'       => isset( $settings['gsap_u_left_w'] ) ? intval( $settings['gsap_u_left_w'] ) : 250,
				'leftH'       => isset( $settings['gsap_u_left_h'] ) ? intval( $settings['gsap_u_left_h'] ) : 330,
				'leftRot'     => isset( $settings['gsap_u_left_rotate'] ) ? intval( $settings['gsap_u_left_rotate'] ) : 58,
				'rightX'      => isset( $settings['gsap_u_right_x'] ) ? intval( $settings['gsap_u_right_x'] ) : 430,
				'rightY'      => isset( $settings['gsap_u_right_y'] ) ? intval( $settings['gsap_u_right_y'] ) : 0,
				'rightW'      => isset( $settings['gsap_u_right_w'] ) ? intval( $settings['gsap_u_right_w'] ) : 250,
				'rightH'      => isset( $settings['gsap_u_right_h'] ) ? intval( $settings['gsap_u_right_h'] ) : 330,
				'rightRot'    => isset( $settings['gsap_u_right_rotate'] ) ? intval( $settings['gsap_u_right_rotate'] ) : -58,
			),
		);

		$element->add_render_attribute(
			'_wrapper',
			'data-gsap-anim',
			wp_json_encode( $payload ),
			true
		);
	}
}
