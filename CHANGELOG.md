# Changelog

All notable changes to **GSAP & ScrollTrigger Studio for WooCommerce & Elementor** are documented in this file.

## [1.6.1] - 2026-12-27
### Fixed
- Separated Elementor active edit mode (`is_edit_mode()`) from Elementor preview mode (`is_preview_mode()`) so **Preview Changes** runs all animations instead of falling back to editor safe mode.
- Updated `scanEditorWidgets()` in `gsap-woo-elementor.js` and editor CSS guards so all grid motion modes render cleanly when switched in the Elementor widget side panel.
- Prevented global Plugin Dashboard grid settings from overriding Elementor widgets configured via `[data-gsap-anim]`.
- Added centered horizontal glide bounds for `wheel-strip` and `wrap-around-gallery` when product counts are small (3–5 items).
- Auto-targeted `.product, .e-loop-item, .gsap-woo-card, .rg3d-frame` when grid presets are enabled via Elementor's **Advanced → GSAP Scroll Animation** without a manual Child Selector.

## [1.6.0] - 2026-12-26
### Added
- Exposed all gallery source, motion mode, timing, wheel, and 3D room wall positioning options directly inside the Elementor side panel.
- Added WordPress Media Gallery selector (`GALLERY` control) alongside WooCommerce product queries inside Elementor widgets.
- Added dedicated **GSAP 3D Room Gallery** widget (`gsap_3d_room_gallery`) defaulting to U-Shaped 3D Virtual Room mode.
- Hidden redundant **Advanced → GSAP Scroll Animation** controls on dedicated GSAP widgets to avoid duplicate panels.

## [1.5.0] - 2026-12-26
### Added
- Unified `[room_gallery]` shortcode (`includes/class-room-shortcode.php`) with WooCommerce and WordPress Media Library support.
- Added WordPress Media Library multi-image picker (`wp_enqueue_media()`) inside **GSAP Animator** admin settings.
- Upgraded **U-Shaped 3D Virtual Room** to exact 1-point perspective 3-wall geometry (3-frame Center Triptych + Left/Right angled wall frames) with configurable `Room Perspective`, `Center Gap`, `Center Scale`, and Left/Right `X`, `Y`, `Width`, `Height`, and `rotateY` controls.
- Added static 3D room rendering inside Elementor Editor Safe Mode and stronger WooCommerce card CSS isolation.

## [1.4.0] - 2026-12-26
### Added
- Interactive 3D Virtual Room engine for `u-shaped-gallery` supporting page scroll, mouse wheel, touch swipe, and navigation buttons.
- Live 3D room preview and side-wall fine-tuning sliders in the Admin UI and Elementor.

## [1.3.0] - 2026-12-26
### Added
- Added **Wrap-Around Gallery Layout**, **Symmetrical Room Arrangement**, and **U-Shaped Gallery Layout** grid motion modes across Admin UI, Live Preview, Frontend JS/CSS, and Elementor.

## [1.2.0] - 2026-12-25
### Added
- Added **5-Panel Split Canvas** and **Polyptych (3D Hinged Panels)** grid motion modes.

## [1.1.0] - 2026-12-25
### Added
- Added dedicated **GSAP Woo Product Grid** Elementor widget.
- Added universal `elementor/element/after_section_end` and `common-optimized` hook support for Elementor Optimized Markup compatibility.

## [1.0.0] - 2026-12-25
### Added
- Initial WordPress plugin release bundling GSAP `3.15.1` + `ScrollTrigger`, WooCommerce HPOS compatibility, **GSAP Animator** admin studio with Live Scroll & Wheel Preview, bidirectional L↔R scroll/wheel grid motion, horizontal wheel strip, single product animations, and Elementor Advanced tab controls.
