<?php
/**
 * [room_gallery] Shortcode Renderer for the 3D Wrap-Around Virtual Room.
 *
 * @package GSAP_Woo_Elementor
 */

defined( 'ABSPATH' ) || exit;

/**
 * Provides the [room_gallery] shortcode and WooCommerce/Media item fetcher.
 */
final class GSAP_Woo_Elementor_Room_Shortcode {

	/**
	 * Singleton instance.
	 *
	 * @var GSAP_Woo_Elementor_Room_Shortcode|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return GSAP_Woo_Elementor_Room_Shortcode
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
		add_shortcode( 'room_gallery', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Fetch items from WooCommerce or WordPress Media Library.
	 *
	 * @param array $config Effective shortcode/settings config.
	 * @return array
	 */
	public static function get_items( $config ) {
		$items  = array();
		$source = ! empty( $config['room_source'] ) ? $config['room_source'] : 'woocommerce';

		if ( 'woocommerce' === $source && class_exists( 'WooCommerce' ) && function_exists( 'wc_get_product' ) ) {
			$args = array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => max( 1, intval( $config['room_woo_limit'] ?? 10 ) ),
				'orderby'        => 'date',
				'order'          => 'DESC',
			);

			$filter = ! empty( $config['room_woo_filter'] ) ? $config['room_woo_filter'] : 'all';
			if ( 'featured' === $filter && function_exists( 'wc_get_product_visibility_term_ids' ) ) {
				$vis               = wc_get_product_visibility_term_ids();
				$args['tax_query'] = array(
					array(
						'taxonomy' => 'product_visibility',
						'field'    => 'term_taxonomy_id',
						'terms'    => array( $vis['featured'] ),
					),
				);
			} elseif ( 'onsale' === $filter && function_exists( 'wc_get_product_ids_on_sale' ) ) {
				$sale_ids         = wc_get_product_ids_on_sale();
				$args['post__in'] = ! empty( $sale_ids ) ? $sale_ids : array( 0 );
			} elseif ( 'best_selling' === $filter ) {
				$args['meta_key'] = 'total_sales';
				$args['orderby']  = 'meta_value_num';
			}

			if ( ! empty( $config['room_woo_category'] ) ) {
				$cats = array_filter( array_map( 'sanitize_title', array_map( 'trim', explode( ',', $config['room_woo_category'] ) ) ) );
				if ( ! empty( $cats ) ) {
					$tq   = isset( $args['tax_query'] ) ? $args['tax_query'] : array();
					$tq[] = array(
						'taxonomy' => 'product_cat',
						'field'    => 'slug',
						'terms'    => $cats,
					);
					$args['tax_query'] = $tq;
				}
			}

			$query = new WP_Query( $args );
			while ( $query->have_posts() ) {
				$query->the_post();
				$product = wc_get_product( get_the_ID() );
				if ( ! $product ) {
					continue;
				}
				$img_id  = $product->get_image_id();
				$img_url = $img_id ? wp_get_attachment_image_url( $img_id, 'large' ) : wc_placeholder_img_src( 'large' );
				$items[] = array(
					'title' => $product->get_name(),
					'price' => wp_strip_all_tags( wc_price( $product->get_price() ) ),
					'image' => $img_url,
					'link'  => get_permalink( $product->get_id() ),
				);
			}
			wp_reset_postdata();
		}

		if ( empty( $items ) && ! empty( $config['room_media_ids'] ) ) {
			$ids = array_filter( array_map( 'absint', explode( ',', $config['room_media_ids'] ) ) );
			foreach ( $ids as $att_id ) {
				$url = wp_get_attachment_image_url( $att_id, 'large' );
				if ( ! $url ) {
					continue;
				}
				$items[] = array(
					'title' => get_the_title( $att_id ),
					'price' => wp_get_attachment_caption( $att_id ),
					'image' => $url,
					'link'  => '',
				);
			}
		}

		return $items;
	}

	/**
	 * Render [room_gallery] shortcode.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( $atts = array() ) {
		// Ensure assets are enqueued even if "Load Only on WooCommerce & Elementor Pages" is active.
		GSAP_Woo_Elementor_Assets::instance()->force_enqueue_assets();

		$settings = GSAP_Woo_Elementor_Settings::get_settings();
		$atts     = shortcode_atts(
			array(
				'source'     => $settings['room_source'],
				'ids'        => $settings['room_media_ids'],
				'category'   => $settings['room_woo_category'],
				'filter'     => $settings['room_woo_filter'],
				'limit'      => $settings['room_woo_limit'],
				'show_title' => $settings['room_show_title'],
				'show_price' => $settings['room_show_price'],
			),
			$atts,
			'room_gallery'
		);

		$config                      = $settings;
		$config['room_source']       = in_array( $atts['source'], array( 'woocommerce', 'media' ), true ) ? $atts['source'] : $settings['room_source'];
		$config['room_media_ids']    = sanitize_text_field( $atts['ids'] );
		$config['room_woo_category'] = sanitize_text_field( $atts['category'] );
		$config['room_woo_filter']   = sanitize_key( $atts['filter'] );
		$config['room_woo_limit']    = max( 1, intval( $atts['limit'] ) );

		$items = self::get_items( $config );

		if ( empty( $items ) ) {
			if ( current_user_can( 'manage_options' ) ) {
				return '<div class="gsap-woo-empty">' . esc_html__( '3D Room Gallery: No WooCommerce products or Media images found. Configure items under GSAP Animator.', 'gsap-woo-elementor' ) . '</div>';
			}
			return '';
		}

		$show_title = ! empty( $atts['show_title'] );
		$show_price = ! empty( $atts['show_price'] );

		$room_payload = array(
			'preset'        => 'u-shaped-gallery',
			'direction'     => (string) $settings['woo_grid_direction'],
			'scrub'         => floatval( $settings['woo_grid_scrub'] ),
			'childSelector' => '.rg3d-frame',
			'wheelBoost'    => ! empty( $settings['woo_grid_wheel_boost'] ),
			'uRoom'         => array(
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
		);

		ob_start();
		?>
		<div class="gsap-woo-room-shortcode-wrap" data-gsap-anim="<?php echo esc_attr( wp_json_encode( $room_payload ) ); ?>">
			<div class="gsap-woo-room-items">
				<?php foreach ( $items as $item ) : ?>
					<article class="rg3d-frame">
						<?php if ( ! empty( $item['link'] ) ) : ?>
							<a class="rg3d-frame-link" href="<?php echo esc_url( $item['link'] ); ?>">
						<?php else : ?>
							<div class="rg3d-frame-link">
						<?php endif; ?>
							<div class="rg3d-frame-media">
								<img src="<?php echo esc_url( $item['image'] ); ?>" alt="<?php echo esc_attr( $item['title'] ); ?>" loading="lazy" />
							</div>
							<?php if ( $show_title || $show_price ) : ?>
								<div class="rg3d-frame-caption">
									<?php if ( $show_title && ! empty( $item['title'] ) ) : ?>
										<span class="rg3d-frame-title"><?php echo esc_html( $item['title'] ); ?></span>
									<?php endif; ?>
									<?php if ( $show_price && ! empty( $item['price'] ) ) : ?>
										<span class="rg3d-frame-price"><?php echo esc_html( $item['price'] ); ?></span>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						<?php if ( ! empty( $item['link'] ) ) : ?>
							</a>
						<?php else : ?>
							</div>
						<?php endif; ?>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}
