<?php
/**
 * Dedicated Elementor Widgets:
 * 1. GSAP Woo Product Grid (defaults to L <-> R Scroll Scrub)
 * 2. GSAP 3D Room Gallery (defaults to U-Shaped 3D Virtual Room)
 *
 * Exposes all Data Source, Motion Mode, GSAP Timing, Wheel, and 3D Room Pixel/Angle
 * controls directly inside Elementor's left side panel.
 *
 * @package GSAP_Woo_Elementor
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
	return;
}

/**
 * Full-featured Elementor widget for WooCommerce & Media Galleries powered by GSAP + ScrollTrigger.
 */
class GSAP_Woo_Elementor_Product_Grid_Widget extends \Elementor\Widget_Base {

	/**
	 * Default motion mode (overridden by GSAP_Woo_Elementor_3D_Room_Widget).
	 *
	 * @var string
	 */
	protected $default_motion_mode = 'grid-scrub';

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'gsap_woo_product_grid';
	}

	/**
	 * Widget title shown in Elementor panel.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'GSAP Woo Product Grid', 'gsap-woo-elementor' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-products';
	}

	/**
	 * Categories (includes 'general' so it shows in both Elementor Free & Pro).
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'general', 'woocommerce-elements' );
	}

	/**
	 * Search keywords in Elementor widget search.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'gsap', 'scrolltrigger', 'woocommerce', 'product', 'grid', 'scroll', 'wheel', 'horizontal', '3d', 'room', 'gallery', 'triptych' );
	}

	/**
	 * Register all Content & Style controls in Elementor's side panel.
	 */
	protected function register_controls() {
		// 1. Content: Data Source (WooCommerce OR Media Library Gallery).
		$this->start_controls_section(
			'section_query',
			array(
				'label' => esc_html__( 'Gallery & Product Source', 'gsap-woo-elementor' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'data_source',
			array(
				'label'   => esc_html__( 'Content Source', 'gsap-woo-elementor' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => class_exists( 'WooCommerce' ) ? 'woocommerce' : 'media',
				'options' => array(
					'woocommerce' => esc_html__( 'WooCommerce Products', 'gsap-woo-elementor' ),
					'media'       => esc_html__( 'WordPress Media Gallery', 'gsap-woo-elementor' ),
				),
			)
		);

		$this->add_control(
			'media_gallery',
			array(
				'label'     => esc_html__( 'Select / Upload Images', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::GALLERY,
				'default'   => array(),
				'condition' => array(
					'data_source' => 'media',
				),
			)
		);

		$this->add_control(
			'source',
			array(
				'label'     => esc_html__( 'Product Filter', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'all',
				'options'   => array(
					'all'          => esc_html__( 'Latest Products', 'gsap-woo-elementor' ),
					'featured'     => esc_html__( 'Featured Products', 'gsap-woo-elementor' ),
					'onsale'       => esc_html__( 'On Sale Products', 'gsap-woo-elementor' ),
					'best_selling' => esc_html__( 'Best Selling', 'gsap-woo-elementor' ),
					'top_rated'    => esc_html__( 'Top Rated', 'gsap-woo-elementor' ),
				),
				'condition' => array(
					'data_source' => 'woocommerce',
				),
			)
		);

		$this->add_control(
			'categories',
			array(
				'label'       => esc_html__( 'Category Slugs (Optional)', 'gsap-woo-elementor' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'placeholder' => 'shoes, accessories',
				'description' => esc_html__( 'Comma-separated WooCommerce product category slugs.', 'gsap-woo-elementor' ),
				'condition'   => array(
					'data_source' => 'woocommerce',
				),
			)
		);

		$this->add_control(
			'limit',
			array(
				'label'     => esc_html__( 'Products Count', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 1,
				'max'       => 40,
				'default'   => 10,
				'condition' => array(
					'data_source' => 'woocommerce',
				),
			)
		);

		$this->add_control(
			'order',
			array(
				'label'     => esc_html__( 'Order', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'DESC',
				'options'   => array(
					'DESC' => esc_html__( 'Descending', 'gsap-woo-elementor' ),
					'ASC'  => esc_html__( 'Ascending', 'gsap-woo-elementor' ),
				),
				'condition' => array(
					'data_source' => 'woocommerce',
				),
			)
		);

		$this->add_responsive_control(
			'columns',
			array(
				'label'          => esc_html__( 'Grid Columns', 'gsap-woo-elementor' ),
				'type'           => \Elementor\Controls_Manager::SELECT,
				'default'        => '3',
				'tablet_default' => '2',
				'mobile_default' => '1',
				'options'        => array(
					'1' => '1',
					'2' => '2',
					'3' => '3',
					'4' => '4',
					'5' => '5',
					'6' => '6',
				),
				'selectors'      => array(
					'{{WRAPPER}} .gsap-woo-widget-grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));',
				),
				'condition'      => array(
					'motion_mode' => array( 'grid-scrub', 'fade-up', 'zoom-in', 'symmetrical-room' ),
				),
			)
		);

		$this->add_control(
			'show_title',
			array(
				'label'        => esc_html__( 'Show Title', 'gsap-woo-elementor' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_price',
			array(
				'label'        => esc_html__( 'Show Price / Caption', 'gsap-woo-elementor' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_sale_badge',
			array(
				'label'        => esc_html__( 'Show Sale Badge', 'gsap-woo-elementor' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array(
					'data_source' => 'woocommerce',
				),
			)
		);

		$this->add_control(
			'show_rating',
			array(
				'label'        => esc_html__( 'Show Rating', 'gsap-woo-elementor' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array(
					'data_source' => 'woocommerce',
				),
			)
		);

		$this->add_control(
			'show_add_to_cart',
			array(
				'label'        => esc_html__( 'Show Add to Cart Button', 'gsap-woo-elementor' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array(
					'data_source' => 'woocommerce',
				),
			)
		);

		$this->end_controls_section();

		// 2. Content: GSAP Motion Mode & Scroll/Wheel Settings.
		$this->start_controls_section(
			'section_gsap_motion',
			array(
				'label' => esc_html__( 'GSAP Grid Motion Mode', 'gsap-woo-elementor' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'motion_mode',
			array(
				'label'   => esc_html__( 'Motion Mode', 'gsap-woo-elementor' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => $this->default_motion_mode,
				'options' => array(
					'grid-scrub'          => esc_html__( 'Horizontal Scroll & Wheel (L <-> R)', 'gsap-woo-elementor' ),
					'wheel-strip'         => esc_html__( 'Horizontal Wheel Carousel Strip', 'gsap-woo-elementor' ),
					'five-panel-split'    => esc_html__( '5-Panel Split Canvas', 'gsap-woo-elementor' ),
					'polyptych'           => esc_html__( 'Polyptych (3D Hinged Panels)', 'gsap-woo-elementor' ),
					'wrap-around-gallery' => esc_html__( 'Wrap-Around Gallery Layout', 'gsap-woo-elementor' ),
					'symmetrical-room'    => esc_html__( 'Symmetrical Room Arrangement', 'gsap-woo-elementor' ),
					'u-shaped-gallery'    => esc_html__( 'U-Shaped 3D Virtual Room', 'gsap-woo-elementor' ),
					'fade-up'             => esc_html__( 'Staggered Fade Up Reveal', 'gsap-woo-elementor' ),
					'zoom-in'             => esc_html__( 'Staggered Zoom In Reveal', 'gsap-woo-elementor' ),
				),
			)
		);

		$this->add_control(
			'direction',
			array(
				'label'     => esc_html__( 'Horizontal Direction', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'alternate',
				'options'   => GSAP_Woo_Elementor_Settings::get_grid_directions(),
				'condition' => array(
					'motion_mode' => array( 'grid-scrub', 'wheel-strip', 'five-panel-split', 'polyptych', 'wrap-around-gallery', 'symmetrical-room', 'u-shaped-gallery' ),
				),
			)
		);

		$this->add_control(
			'distance',
			array(
				'label'     => esc_html__( 'Travel Distance / Offset (px)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 20,
				'max'       => 500,
				'step'      => 10,
				'default'   => 140,
				'condition' => array(
					'motion_mode!' => 'u-shaped-gallery',
				),
			)
		);

		$this->add_control(
			'scrub',
			array(
				'label'     => esc_html__( 'Scrub / Wheel Inertia (s)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 3,
				'step'      => 0.1,
				'default'   => 0.8,
				'condition' => array(
					'motion_mode' => array( 'grid-scrub', 'wheel-strip', 'five-panel-split', 'polyptych', 'wrap-around-gallery', 'symmetrical-room', 'u-shaped-gallery' ),
				),
			)
		);

		$this->add_control(
			'wheel_boost',
			array(
				'label'        => esc_html__( 'Direct Mouse Wheel Glide', 'gsap-woo-elementor' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array(
					'motion_mode' => array( 'grid-scrub', 'wheel-strip', 'wrap-around-gallery', 'u-shaped-gallery' ),
				),
			)
		);

		$this->add_control(
			'fade_with_scroll',
			array(
				'label'        => esc_html__( 'Subtle Opacity Fade on Entry', 'gsap-woo-elementor' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array(
					'motion_mode' => array( 'grid-scrub', 'five-panel-split', 'polyptych', 'symmetrical-room' ),
				),
			)
		);

		$this->add_control(
			'duration',
			array(
				'label'     => esc_html__( 'Duration (s)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 0.1,
				'max'       => 5,
				'step'      => 0.05,
				'default'   => 0.75,
				'condition' => array(
					'motion_mode' => array( 'fade-up', 'zoom-in' ),
				),
			)
		);

		$this->add_control(
			'stagger',
			array(
				'label'     => esc_html__( 'Batch Stagger (s)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::NUMBER,
				'min'       => 0,
				'max'       => 1,
				'step'      => 0.02,
				'default'   => 0.08,
				'condition' => array(
					'motion_mode' => array( 'fade-up', 'zoom-in' ),
				),
			)
		);

		$this->add_control(
			'ease',
			array(
				'label'     => esc_html__( 'Easing', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::SELECT,
				'default'   => 'power3.out',
				'options'   => GSAP_Woo_Elementor_Settings::get_eases(),
				'condition' => array(
					'motion_mode' => array( 'fade-up', 'zoom-in' ),
				),
			)
		);

		$this->add_control(
			'start',
			array(
				'label'       => esc_html__( 'ScrollTrigger Start', 'gsap-woo-elementor' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => 'top 88%',
				'placeholder' => 'top 88%',
				'condition'   => array(
					'motion_mode' => array( 'fade-up', 'zoom-in' ),
				),
			)
		);

		$this->add_control(
			'once',
			array(
				'label'        => esc_html__( 'Play Reveal Once', 'gsap-woo-elementor' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array(
					'motion_mode' => array( 'fade-up', 'zoom-in' ),
				),
			)
		);

		$this->add_control(
			'hover_lift',
			array(
				'label'        => esc_html__( 'Hover Card Lift & Image Zoom', 'gsap-woo-elementor' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array(
					'motion_mode!' => 'u-shaped-gallery',
				),
			)
		);

		$this->end_controls_section();

		// 3. Content: Dedicated U-Shaped 3D Virtual Room Fine-Tuning Section in Elementor Side Panel.
		$this->start_controls_section(
			'section_u_room_finetune',
			array(
				'label'     => esc_html__( '3D Virtual Room Wall Positioning', 'gsap-woo-elementor' ),
				'tab'       => \Elementor\Controls_Manager::TAB_CONTENT,
				'condition' => array(
					'motion_mode' => 'u-shaped-gallery',
				),
			)
		);

		$this->add_control(
			'u_perspective',
			array(
				'label'   => esc_html__( 'Room Perspective (px)', 'gsap-woo-elementor' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 450,
				'max'     => 2500,
				'step'    => 20,
				'default' => 1000,
			)
		);

		$this->add_control(
			'u_center_gap',
			array(
				'label'   => esc_html__( 'Center Frames Gap (px)', 'gsap-woo-elementor' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 160,
				'step'    => 2,
				'default' => 26,
			)
		);

		$this->add_control(
			'u_center_scale',
			array(
				'label'   => esc_html__( 'Center Frames Scale Ratio', 'gsap-woo-elementor' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 0.5,
				'max'     => 1.8,
				'step'    => 0.05,
				'default' => 1.0,
			)
		);

		$this->add_control(
			'u_left_heading',
			array(
				'label'     => esc_html__( 'Left Angled Wall Frame', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'u_left_x',
			array(
				'label'   => esc_html__( 'Left X-Offset (px)', 'gsap-woo-elementor' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 120,
				'max'     => 900,
				'step'    => 5,
				'default' => 430,
			)
		);

		$this->add_control(
			'u_left_y',
			array(
				'label'   => esc_html__( 'Left Y-Offset (px)', 'gsap-woo-elementor' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => -300,
				'max'     => 300,
				'step'    => 5,
				'default' => 0,
			)
		);

		$this->add_control(
			'u_left_w',
			array(
				'label'   => esc_html__( 'Left Width (px)', 'gsap-woo-elementor' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 80,
				'max'     => 500,
				'step'    => 5,
				'default' => 250,
			)
		);

		$this->add_control(
			'u_left_h',
			array(
				'label'   => esc_html__( 'Left Height (px)', 'gsap-woo-elementor' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 80,
				'max'     => 600,
				'step'    => 5,
				'default' => 330,
			)
		);

		$this->add_control(
			'u_left_rotate',
			array(
				'label'   => esc_html__( 'Left RotateY (deg)', 'gsap-woo-elementor' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => -85,
				'max'     => 85,
				'step'    => 1,
				'default' => 58,
			)
		);

		$this->add_control(
			'u_right_heading',
			array(
				'label'     => esc_html__( 'Right Angled Wall Frame', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'u_right_x',
			array(
				'label'   => esc_html__( 'Right X-Offset (px)', 'gsap-woo-elementor' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 120,
				'max'     => 900,
				'step'    => 5,
				'default' => 430,
			)
		);

		$this->add_control(
			'u_right_y',
			array(
				'label'   => esc_html__( 'Right Y-Offset (px)', 'gsap-woo-elementor' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => -300,
				'max'     => 300,
				'step'    => 5,
				'default' => 0,
			)
		);

		$this->add_control(
			'u_right_w',
			array(
				'label'   => esc_html__( 'Right Width (px)', 'gsap-woo-elementor' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 80,
				'max'     => 500,
				'step'    => 5,
				'default' => 250,
			)
		);

		$this->add_control(
			'u_right_h',
			array(
				'label'   => esc_html__( 'Right Height (px)', 'gsap-woo-elementor' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 80,
				'max'     => 600,
				'step'    => 5,
				'default' => 330,
			)
		);

		$this->add_control(
			'u_right_rotate',
			array(
				'label'   => esc_html__( 'Right RotateY (deg)', 'gsap-woo-elementor' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => -85,
				'max'     => 85,
				'step'    => 1,
				'default' => -58,
			)
		);

		$this->end_controls_section();

		// 4. Style Tab.
		$this->start_controls_section(
			'section_card_style',
			array(
				'label' => esc_html__( 'Product & Frame Style', 'gsap-woo-elementor' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'grid_gap',
			array(
				'label'     => esc_html__( 'Grid Gap (px)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 0,
						'max' => 60,
					),
				),
				'default'   => array(
					'size' => 20,
				),
				'selectors' => array(
					'{{WRAPPER}} .gsap-woo-widget-grid' => 'gap: {{SIZE}}px;',
				),
				'condition' => array(
					'motion_mode!' => 'u-shaped-gallery',
				),
			)
		);

		$this->add_responsive_control(
			'room_height',
			array(
				'label'     => esc_html__( '3D Room Height (px)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 300,
						'max' => 900,
					),
				),
				'default'   => array(
					'size' => 580,
				),
				'selectors' => array(
					'{{WRAPPER}} .gsap-woo-u-room' => 'height: {{SIZE}}px !important;',
				),
				'condition' => array(
					'motion_mode' => 'u-shaped-gallery',
				),
			)
		);

		$this->add_control(
			'card_bg',
			array(
				'label'     => esc_html__( 'Card / Frame Background', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .gsap-woo-card'                    => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .gsap-woo-u-stage > .gsap-woo-card' => 'background-color: {{VALUE}}; border-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'card_radius',
			array(
				'label'     => esc_html__( 'Card Border Radius (px)', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::SLIDER,
				'range'     => array(
					'px' => array(
						'min' => 0,
						'max' => 36,
					),
				),
				'default'   => array(
					'size' => 10,
				),
				'selectors' => array(
					'{{WRAPPER}} .gsap-woo-card'                    => 'border-radius: {{SIZE}}px;',
					'{{WRAPPER}} .gsap-woo-u-stage > .gsap-woo-card' => 'border-radius: {{SIZE}}px;',
				),
			)
		);

		$this->add_control(
			'title_color',
			array(
				'label'     => esc_html__( 'Title Color', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#1d2327',
				'selectors' => array(
					'{{WRAPPER}} .gsap-woo-card-title, {{WRAPPER}} .gsap-woo-card-title a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'price_color',
			array(
				'label'     => esc_html__( 'Price Color', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#008a3d',
				'selectors' => array(
					'{{WRAPPER}} .gsap-woo-card-price' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_bg',
			array(
				'label'     => esc_html__( 'Button Background', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#0e1726',
				'selectors' => array(
					'{{WRAPPER}} .gsap-woo-card-btn' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'button_color',
			array(
				'label'     => esc_html__( 'Button Text Color', 'gsap-woo-elementor' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .gsap-woo-card-btn' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Render widget output (supports both WooCommerce Products and WordPress Media Gallery).
	 */
	protected function render() {
		$s           = $this->get_settings_for_display();
		$data_source = ! empty( $s['data_source'] ) ? $s['data_source'] : 'woocommerce';
		$items       = array();

		if ( 'media' === $data_source ) {
			$gallery = ! empty( $s['media_gallery'] ) && is_array( $s['media_gallery'] ) ? $s['media_gallery'] : array();
			foreach ( $gallery as $img ) {
				$att_id = ! empty( $img['id'] ) ? absint( $img['id'] ) : 0;
				$url    = $att_id ? wp_get_attachment_image_url( $att_id, 'large' ) : ( ! empty( $img['url'] ) ? $img['url'] : '' );
				if ( ! $url ) {
					continue;
				}
				$items[] = array(
					'type'  => 'media',
					'title' => $att_id ? get_the_title( $att_id ) : '',
					'price' => $att_id ? wp_get_attachment_caption( $att_id ) : '',
					'image' => $url,
					'link'  => '',
				);
			}

			if ( empty( $items ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div class="gsap-woo-empty">' . esc_html__( 'Select images in the left panel under Gallery & Product Source -> Select / Upload Images.', 'gsap-woo-elementor' ) . '</div>';
				return;
			}
		} else {
			if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_product' ) ) {
				if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
					echo '<div class="gsap-woo-empty">' . esc_html__( 'Activate WooCommerce or switch Content Source to WordPress Media Gallery in the left panel.', 'gsap-woo-elementor' ) . '</div>';
				}
				return;
			}

			$args = array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => ! empty( $s['limit'] ) ? intval( $s['limit'] ) : 10,
				'order'          => ! empty( $s['order'] ) && 'ASC' === $s['order'] ? 'ASC' : 'DESC',
				'orderby'        => 'date',
			);

			$source = ! empty( $s['source'] ) ? $s['source'] : 'all';
			if ( 'featured' === $source && function_exists( 'wc_get_product_visibility_term_ids' ) ) {
				$visibility_ids    = wc_get_product_visibility_term_ids();
				$args['tax_query'] = array(
					array(
						'taxonomy' => 'product_visibility',
						'field'    => 'term_taxonomy_id',
						'terms'    => array( $visibility_ids['featured'] ),
					),
				);
			} elseif ( 'onsale' === $source && function_exists( 'wc_get_product_ids_on_sale' ) ) {
				$sale_ids         = wc_get_product_ids_on_sale();
				$args['post__in'] = ! empty( $sale_ids ) ? $sale_ids : array( 0 );
			} elseif ( 'best_selling' === $source ) {
				$args['meta_key'] = 'total_sales';
				$args['orderby']  = 'meta_value_num';
			} elseif ( 'top_rated' === $source ) {
				$args['meta_key'] = '_wc_average_rating';
				$args['orderby']  = 'meta_value_num';
			}

			if ( ! empty( $s['categories'] ) ) {
				$cats = array_filter( array_map( 'sanitize_title', array_map( 'trim', explode( ',', $s['categories'] ) ) ) );
				if ( ! empty( $cats ) ) {
					$tax_query   = isset( $args['tax_query'] ) ? $args['tax_query'] : array();
					$tax_query[] = array(
						'taxonomy' => 'product_cat',
						'field'    => 'slug',
						'terms'    => $cats,
					);
					$args['tax_query'] = $tax_query;
				}
			}

			$query = new WP_Query( $args );
			while ( $query->have_posts() ) {
				$query->the_post();
				$product = wc_get_product( get_the_ID() );
				if ( ! $product ) {
					continue;
				}
				$items[] = array(
					'type'    => 'product',
					'product' => $product,
					'title'   => $product->get_name(),
					'price'   => $product->get_price_html(),
					'image'   => $product->get_image( 'woocommerce_thumbnail' ),
					'link'    => get_permalink( $product->get_id() ),
				);
			}
			wp_reset_postdata();

			if ( empty( $items ) ) {
				if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
					echo '<div class="gsap-woo-empty">' . esc_html__( 'No WooCommerce products found for this query.', 'gsap-woo-elementor' ) . '</div>';
				}
				return;
			}
		}

		$gsap_payload = array(
			'preset'         => ! empty( $s['motion_mode'] ) ? sanitize_key( $s['motion_mode'] ) : $this->default_motion_mode,
			'direction'      => ! empty( $s['direction'] ) ? sanitize_key( $s['direction'] ) : 'alternate',
			'scrub'          => isset( $s['scrub'] ) ? floatval( $s['scrub'] ) : 0.8,
			'distance'       => isset( $s['distance'] ) ? intval( $s['distance'] ) : 140,
			'wheelBoost'     => ! isset( $s['wheel_boost'] ) || 'yes' === $s['wheel_boost'],
			'fadeWithScroll' => ! empty( $s['fade_with_scroll'] ) && 'yes' === $s['fade_with_scroll'],
			'childSelector'  => '.gsap-woo-card',
			'duration'       => isset( $s['duration'] ) ? floatval( $s['duration'] ) : 0.75,
			'stagger'        => isset( $s['stagger'] ) ? floatval( $s['stagger'] ) : 0.08,
			'ease'           => ! empty( $s['ease'] ) ? sanitize_text_field( $s['ease'] ) : 'power3.out',
			'start'          => ! empty( $s['start'] ) ? sanitize_text_field( $s['start'] ) : 'top 88%',
			'once'           => ! isset( $s['once'] ) || 'yes' === $s['once'],
			'hoverLift'      => ! empty( $s['hover_lift'] ) && 'yes' === $s['hover_lift'],
			'uRoom'          => array(
				'perspective' => isset( $s['u_perspective'] ) ? intval( $s['u_perspective'] ) : 1000,
				'centerGap'   => isset( $s['u_center_gap'] ) ? intval( $s['u_center_gap'] ) : 26,
				'centerScale' => isset( $s['u_center_scale'] ) ? floatval( $s['u_center_scale'] ) : 1.0,
				'leftX'       => isset( $s['u_left_x'] ) ? intval( $s['u_left_x'] ) : 430,
				'leftY'       => isset( $s['u_left_y'] ) ? intval( $s['u_left_y'] ) : 0,
				'leftW'       => isset( $s['u_left_w'] ) ? intval( $s['u_left_w'] ) : 250,
				'leftH'       => isset( $s['u_left_h'] ) ? intval( $s['u_left_h'] ) : 330,
				'leftRot'     => isset( $s['u_left_rotate'] ) ? intval( $s['u_left_rotate'] ) : 58,
				'rightX'      => isset( $s['u_right_x'] ) ? intval( $s['u_right_x'] ) : 430,
				'rightY'      => isset( $s['u_right_y'] ) ? intval( $s['u_right_y'] ) : 0,
				'rightW'      => isset( $s['u_right_w'] ) ? intval( $s['u_right_w'] ) : 250,
				'rightH'      => isset( $s['u_right_h'] ) ? intval( $s['u_right_h'] ) : 330,
				'rightRot'    => isset( $s['u_right_rotate'] ) ? intval( $s['u_right_rotate'] ) : -58,
			),
		);

		$show_title = ! isset( $s['show_title'] ) || 'yes' === $s['show_title'];
		$show_price = ! isset( $s['show_price'] ) || 'yes' === $s['show_price'];

		echo '<div class="gsap-woo-widget-wrap gsap-woo-grid-clip" data-gsap-anim="' . esc_attr( wp_json_encode( $gsap_payload ) ) . '">';
		echo '<div class="gsap-woo-widget-grid">';

		foreach ( $items as $item ) {
			if ( 'media' === $item['type'] ) {
				?>
				<article class="gsap-woo-card">
					<div class="gsap-woo-card-thumb">
						<img src="<?php echo esc_url( $item['image'] ); ?>" alt="<?php echo esc_attr( $item['title'] ); ?>" loading="lazy" />
					</div>
					<?php if ( ( $show_title && ! empty( $item['title'] ) ) || ( $show_price && ! empty( $item['price'] ) ) ) : ?>
						<div class="gsap-woo-card-body">
							<?php if ( $show_title && ! empty( $item['title'] ) ) : ?>
								<h3 class="gsap-woo-card-title"><?php echo esc_html( $item['title'] ); ?></h3>
							<?php endif; ?>
							<?php if ( $show_price && ! empty( $item['price'] ) ) : ?>
								<div class="gsap-woo-card-price"><?php echo esc_html( $item['price'] ); ?></div>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</article>
				<?php
			} else {
				$product   = $item['product'];
				$permalink = $item['link'];
				?>
				<article class="gsap-woo-card product">
					<a href="<?php echo esc_url( $permalink ); ?>" class="gsap-woo-card-thumb">
						<?php if ( 'yes' === $s['show_sale_badge'] && $product->is_on_sale() ) : ?>
							<span class="gsap-woo-sale-badge"><?php esc_html_e( 'Sale', 'gsap-woo-elementor' ); ?></span>
						<?php endif; ?>
						<?php echo $item['image']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
					<div class="gsap-woo-card-body">
						<?php if ( $show_title ) : ?>
							<h3 class="gsap-woo-card-title">
								<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $item['title'] ); ?></a>
							</h3>
						<?php endif; ?>
						<?php if ( 'yes' === $s['show_rating'] && function_exists( 'wc_get_rating_html' ) && $product->get_average_rating() > 0 ) : ?>
							<div class="gsap-woo-card-rating">
								<?php echo wc_get_rating_html( $product->get_average_rating() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
						<?php endif; ?>
						<?php if ( $show_price ) : ?>
							<div class="gsap-woo-card-price">
								<?php echo wp_kses_post( $item['price'] ); ?>
							</div>
						<?php endif; ?>
						<?php if ( 'yes' === $s['show_add_to_cart'] ) : ?>
							<a href="<?php echo esc_url( $product->add_to_cart_url() ); ?>"
								data-quantity="1"
								class="gsap-woo-card-btn add_to_cart_button <?php echo $product->supports( 'ajax_add_to_cart' ) && $product->is_purchasable() && $product->is_in_stock() ? 'ajax_add_to_cart' : ''; ?>"
								data-product_id="<?php echo esc_attr( $product->get_id() ); ?>"
								data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
								rel="nofollow">
								<?php echo esc_html( $product->add_to_cart_text() ); ?>
							</a>
						<?php endif; ?>
					</div>
				</article>
				<?php
			}
		}

		echo '</div>';
		echo '</div>';
	}
}

/**
 * Second widget entry point in Elementor's side panel that opens directly in 3D Virtual Room mode.
 */
final class GSAP_Woo_Elementor_3D_Room_Widget extends GSAP_Woo_Elementor_Product_Grid_Widget {

	/**
	 * Default to U-Shaped 3D Virtual Room.
	 *
	 * @var string
	 */
	protected $default_motion_mode = 'u-shaped-gallery';

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'gsap_3d_room_gallery';
	}

	/**
	 * Widget title shown in Elementor left panel.
	 *
	 * @return string
	 */
	public function get_title() {
		return esc_html__( 'GSAP 3D Room Gallery', 'gsap-woo-elementor' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-gallery-grid';
	}
}
