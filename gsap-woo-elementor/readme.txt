=== GSAP & ScrollTrigger for WooCommerce & Elementor ===
Contributors: gsapwp
Tags: gsap, scrolltrigger, woocommerce, elementor, animation
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.6.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Integrates local GSAP 3.15.1 + ScrollTrigger into WordPress for WooCommerce product animations and Elementor widgets/containers without editor conflicts.

== Description ==

This plugin bundles GSAP (v3.15.1) and ScrollTrigger locally and wires them cleanly into WordPress, WooCommerce, and Elementor:

* **WooCommerce Product Grids & Elementor Loop Grids**:
  * **Horizontal Scroll & Wheel Scrub (L <-> R)**: Rows glide Left-to-Right and Right-to-Left (or alternating per row) synced directly to vertical scroll and mouse wheel movement, reversing seamlessly when scrolling/wheeling back up.
  * **Horizontal Wheel & Scroll Strip**: Turns a product grid into a single horizontal carousel strip driven by mouse wheel and vertical scroll.
  * **5-Panel Split Canvas**: Splits products into 5 vertical panels with counter-balanced scroll/wheel parallax and center spotlight scaling.
  * **Polyptych**: Hinged multi-panel 3D perspective gallery composition that unfolds smoothly on scroll and mouse wheel.
  * **Wrap-Around Gallery Layout**: Curved panoramic 3D gallery wall that wraps and spotlights products on scroll and mouse wheel.
  * **Symmetrical Room Arrangement**: Mirrored left and right gallery walls flanking an elevated center focal showcase.
  * **U-Shaped Gallery Layout (3D Virtual Room)**: Minimalist 3-wall room (Center Triptych with 1 large centerpiece + 2 medium side frames, plus 1 large angled frame on the Left and Right walls) with smooth wheel/scroll/swipe transitions across walls, `[room_gallery]` shortcode, WordPress Media Library picker, and exact pixel controls for X/Y offset, width/height, center gap/scale, and `rotateY` angle.
  * **Staggered Batch Reveal** + pointer-only hover lift and product image zoom.
* **Modern Admin Dashboard UI**: Dedicated **GSAP Animator** menu with tabbed controls, status badges, and an interactive **Live Scroll & Wheel Preview** powered by the bundled GSAP + ScrollTrigger engine.
* **WooCommerce Single Product Pages**: Configurable entrance animations for Product Gallery, staggered Summary elements, Product Tabs, and Related/Upsell products.
* **Native Elementor Controls**: Adds an **Advanced -> GSAP Scroll Animation** panel to all Elementor widgets, sections, columns, and Flexbox/Grid containers (including `Child Selector` support for grids and loops).
* **Elementor-Safe Architecture**:
  * Keeps elements visible and prevents ScrollTrigger jumps inside Elementor's live editor.
  * Automatically refreshes `ScrollTrigger` on Elementor `frontend/element_ready/global`, Elementor Popups, tabs/accordions, lazy-loaded images, and WooCommerce/filter AJAX updates.
  * Clears inline transform properties after reveal (`clearProps`) so sticky headers, quick-view modals, and CSS badges never hit transform stacking-context bugs.
  * Respects `prefers-reduced-motion: reduce`.
  * Declares WooCommerce HPOS (`custom_order_tables`) compatibility.

== Installation ==

1. Upload `gsap-woo-elementor.zip` via **WordPress Admin -> Plugins -> Add New -> Upload Plugin** (or copy the `gsap-woo-elementor` folder to `wp-content/plugins/`).
2. Activate **GSAP & ScrollTrigger for WooCommerce & Elementor**.
3. Open **GSAP Animator** in the WordPress sidebar to configure WooCommerce grid motion and test changes in the Live Preview.
4. In Elementor, open any Widget, Section, or Container -> **Advanced** tab -> **GSAP Scroll Animation**.

== Custom JavaScript Usage ==

Because `gsap` and `gsap-scrolltrigger` are registered as standard WordPress script handles, custom theme/Elementor HTML widget scripts can listen for `gsapWoo:ready` or enqueue with `array( 'gsap', 'gsap-scrolltrigger' )`.
