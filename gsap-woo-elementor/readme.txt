=== GSAP & ScrollTrigger for WooCommerce & Elementor ===
Contributors: rahulkashyap31
Tags: gsap, scrolltrigger, woocommerce, elementor, 3d gallery, animation
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.6.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Integrates local GSAP 3.15.1 + ScrollTrigger into WordPress with 8 WooCommerce/gallery motion modes, 3D Virtual Room Gallery, [room_gallery] shortcode, and native Elementor widgets.

== Description ==

This plugin bundles GSAP (v3.15.1) and ScrollTrigger locally (no external CDN required) and integrates seamlessly with WordPress, WooCommerce, and Elementor:

* **8 Grid Motion Modes**:
  * **Horizontal Scroll & Wheel Scrub (L <-> R)**: Rows glide Left-to-Right and Right-to-Left (or alternating per row) synced directly to vertical scroll and mouse wheel movement, reversing smoothly when scrolling/wheeling back up.
  * **Horizontal Wheel Carousel Strip**: Turns a product grid into a single horizontal carousel strip driven by mouse wheel and vertical scroll without trapping page scroll.
  * **5-Panel Split Canvas**: Splits products into 5 vertical panels with counter-balanced scroll/wheel parallax and center spotlight scaling.
  * **Polyptych**: Hinged multi-panel 3D perspective gallery composition that unfolds smoothly on scroll and mouse wheel.
  * **Wrap-Around Gallery Layout**: Curved panoramic 3D gallery arc that tilts and spotlights products on scroll and mouse wheel.
  * **Symmetrical Room Arrangement**: Mirrored left and right gallery walls flanking an elevated center focal showcase.
  * **U-Shaped 3D Virtual Room**: Minimalist 3-wall 1-point perspective room (3-frame Center Triptych with 1 large centerpiece + 2 medium side frames, plus 1 large angled frame on the Left and Right walls) with wheel/scroll/swipe transitions, `[room_gallery]` shortcode, WordPress Media Library picker, and exact pixel/degree controls for X/Y offset, width/height, center gap/scale, and `rotateY` angle.
  * **Staggered Batch Reveal**: `ScrollTrigger.batch()` entrance presets + pointer-only hover lift and product image zoom.
* **Two Native Elementor Widgets**:
  * **GSAP Woo Product Grid** (`gsap_woo_product_grid`): Full side-panel controls for WooCommerce or WordPress Media Gallery, all 8 motion modes, timing, wheel glide, and card styling.
  * **GSAP 3D Room Gallery** (`gsap_3d_room_gallery`): Opens directly in U-Shaped 3D Virtual Room mode with all side-wall fine-tuning controls.
* **Per-Element Elementor Controls**: Adds an **Advanced -> GSAP Scroll Animation** panel to all Elementor widgets (including Optimized Markup `common-optimized`), sections, columns, and Flexbox/Grid containers.
* **Modern Admin Studio UI**: Dedicated **GSAP Animator** menu with tabbed controls, status badges, Media Library image picker, and an interactive **Live Scroll & Wheel Preview** powered by the bundled GSAP + ScrollTrigger engine.
* **WooCommerce Single Product Pages**: Configurable entrance animations for Product Gallery, staggered Summary elements, Product Tabs, and Related/Upsell products.
* **Elementor-Safe Architecture**:
  * Keeps regular widgets visible inside Elementor's live editor while previewing dedicated GSAP widgets cleanly.
  * Automatically refreshes `ScrollTrigger` on Elementor `frontend/element_ready/global`, Elementor Popups, tabs/accordions, lazy-loaded images, and WooCommerce/filter AJAX updates.
  * Clears inline transform properties after reveal (`clearProps`) so sticky headers, quick-view modals, and CSS badges never hit transform stacking-context bugs.
  * Respects `prefers-reduced-motion: reduce`.
  * Declares WooCommerce HPOS (`custom_order_tables`) compatibility.

== Installation ==

1. Upload `gsap-woo-elementor.zip` via **WordPress Admin -> Plugins -> Add New -> Upload Plugin** (or copy the `gsap-woo-elementor` folder to `wp-content/plugins/`).
2. Activate **GSAP & ScrollTrigger for WooCommerce & Elementor**.
3. Open **GSAP Animator** in the WordPress sidebar to configure global defaults and test changes in the Live Preview.
4. In Elementor, search **GSAP** in the widget panel to drag **GSAP Woo Product Grid** or **GSAP 3D Room Gallery**, or open **Advanced -> GSAP Scroll Animation** on any widget, section, or container.
5. Or insert `[room_gallery]` anywhere in a page, post, or Shortcode widget.

== Shortcode Usage ==

`[room_gallery source="woocommerce" filter="featured" limit="8"]`
`[room_gallery source="woocommerce" category="shoes,bags" limit="10"]`
`[room_gallery source="media" ids="14,18,22,29,35,41" show_price="0"]`

Supported attributes: `source` (`woocommerce` | `media`), `ids`, `filter` (`all` | `featured` | `onsale` | `best_selling`), `category`, `limit`, `show_title` (`1` | `0`), `show_price` (`1` | `0`).

== Custom JavaScript Usage ==

Because `gsap` and `gsap-scrolltrigger` are registered as standard WordPress script handles, custom theme/Elementor HTML widget scripts can listen for `gsapWoo:ready` / `gsapWoo:refresh` or enqueue with `array( 'gsap', 'gsap-scrolltrigger' )`.

== Changelog ==

= 1.6.1 =
* Fixed Elementor Preview vs. Edit mode detection so Preview Changes runs all animations.
* Enabled all grid motion modes inside Elementor editor canvas for GSAP widgets.
* Prevented Plugin Dashboard settings from overriding Elementor per-widget selections.
* Added fallback horizontal scroll bounds for small product counts in Wheel Strip and Wrap-Around modes.

= 1.6.0 =
* Exposed all data source, motion mode, timing, and 3D room wall controls inside Elementor widget side panels.
* Added WordPress Media Gallery control and dedicated GSAP 3D Room Gallery widget.

= 1.5.0 =
* Unified `[room_gallery]` shortcode and Media Library image picker into the plugin.
* Upgraded U-Shaped 3D Virtual Room to 1-point perspective 3-wall geometry with exact px/deg controls.

= 1.4.0 =
* Interactive 3D Virtual Room transitions for scroll, mouse wheel, touch swipe, and arrow controls.

= 1.3.0 =
* Added Wrap-Around Gallery Layout, Symmetrical Room Arrangement, and U-Shaped Gallery Layout.

= 1.2.0 =
* Added 5-Panel Split Canvas and Polyptych grid motion modes.

= 1.1.0 =
* Added GSAP Woo Product Grid Elementor widget and Optimized Markup (`common-optimized`) hook support.

= 1.0.0 =
* Initial release with bundled GSAP 3.15.1 + ScrollTrigger, Admin Studio UI, L<->R scroll/wheel grid motion, Single Product animations, and Elementor integration.
