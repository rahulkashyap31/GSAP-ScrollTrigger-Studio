# GSAP & ScrollTrigger Studio for WooCommerce & Elementor

A production-ready WordPress plugin bundling **GSAP `3.15.1` + `ScrollTrigger`** locally (zero external CDN dependency) with a modern admin studio, **8 scroll & mouse-wheel grid motion modes** (including an interactive **3D Virtual Room Gallery**), native **Elementor widgets & per-element controls**, and **`[room_gallery]`** shortcode support.

---

## Key Features

- **Bundled GSAP `3.15.1` + `ScrollTrigger`:** Local scripts with standard WordPress handles (`gsap`, `gsap-scrolltrigger`) and duplicate-script protection.
- **8 WooCommerce & Gallery Grid Motion Modes:**
  1. **Horizontal Scroll & Wheel Scrub (`L ↔ R`)** — Rows glide left-to-right and right-to-left (or alternating per row) synced to page scroll and mouse wheel, reversing smoothly on upward scroll.
  2. **Horizontal Wheel Carousel Strip** — Single-row horizontal product strip driven by mouse wheel and vertical scroll without trapping page scroll at boundaries.
  3. **5-Panel Split Canvas** — Splits products into 5 vertical panels with counter-balanced scroll/wheel parallax and center spotlight scaling.
  4. **Polyptych** — Hinged multi-panel 3D perspective gallery unfolding smoothly on scroll and wheel.
  5. **Wrap-Around Gallery Layout** — Curved panoramic 3D arc that tilts (`rotationY`) and spotlights products as they pass center focus.
  6. **Symmetrical Room Arrangement** — Mirrored left and right 3D gallery walls flanking an elevated center pedestal.
  7. **U-Shaped 3D Virtual Room** — Minimalist 3-wall 1-point perspective room (3-frame Center Triptych + 1 large angled Left Wall frame + 1 large angled Right Wall frame) with mouse wheel, touch swipe, arrow buttons, and exact pixel/degree fine-tuning.
  8. **Staggered Batch Reveal** — `ScrollTrigger.batch()` entrance presets (`fade-up`, `fade-down`, `fade-left`, `fade-right`, `fade-in`, `zoom-in`, `zoom-out`, `flip-up`) plus pointer-only hover card lift and image zoom.
- **Two Dedicated Elementor Widgets (Free & Pro Compatible):**
  - **GSAP Woo Product Grid** — All 8 motion modes, WooCommerce or WordPress Media Library data source, responsive columns, hover lift/zoom, and full styling controls right in Elementor's side panel.
  - **GSAP 3D Room Gallery** — Opens directly in **U-Shaped 3D Virtual Room** mode with Left/Right wall `X/Y/Width/Height/rotateY`, Center Gap, Center Scale, and Room Perspective controls.
- **Per-Element Elementor Controls (`Advanced → GSAP Scroll Animation`):** Works on Widgets (including Elementor **Optimized Markup** `common-optimized`), Sections, Columns, and Flexbox/Grid Containers, with **Child Selector** support for Loop Grids and WooCommerce Product widgets.
- **WooCommerce Single Product Animations:** Configurable animations for Product Gallery, staggered Summary elements, Tabs, and Related/Upsell shelves + **HPOS (`custom_order_tables`) compatibility**.
- **Modern Admin Studio (`GSAP Animator`):** Tabbed WordPress dashboard with live status badges, WordPress Media Library multi-image picker, and an interactive **Live Scroll & Wheel Preview** powered by the bundled GSAP engine.
- **Conflict-Free Safeguards:** Elementor Editor Safe Mode, automatic `ScrollTrigger.refresh()` on Elementor `frontend/element_ready/global`, Popups, Tabs, image loads, and WooCommerce/filter AJAX updates, `clearProps` transform cleanup, `ignoreMobileResize`, and `prefers-reduced-motion` support via `gsap.matchMedia()`.

---

## Installation

### Option 1: Upload via WordPress Admin (Recommended)
1. Download `gsap-woo-elementor.zip` from the latest **GitHub Release** (or directly from the repository root).
2. In WordPress Admin, go to **Plugins → Add New → Upload Plugin**.
3. Choose `gsap-woo-elementor.zip`, click **Install Now**, and click **Activate Plugin**.

### Option 2: Manual / Git Deployment
1. Copy the `gsap-woo-elementor/` directory into `wp-content/plugins/gsap-woo-elementor/`.
2. Activate **GSAP & ScrollTrigger for WooCommerce & Elementor** in **WordPress Admin → Plugins**.

---

## Documentation

### 1. Admin Dashboard (`GSAP Animator`)
Open **GSAP Animator** in the WordPress admin sidebar to configure global defaults across four tabs:

| Tab | What It Controls |
| --- | --- |
| **Product Grid Motion (L ↔ R)** | Enable/disable grid motion, choose from all 8 motion modes, tune travel distance (`px`), scrub inertia (`s`), mouse wheel glide, CSS selectors, hover lift/zoom, and U-Shaped 3D Virtual Room pixel/degree positioning + `[room_gallery]` content source. |
| **Single Product** | Entrance presets for Product Gallery, staggered Summary items, Product Tabs, and Related/Upsell products. |
| **Elementor & Compatibility** | Safe Mode in Elementor Editor, `prefers-reduced-motion`, `ignoreMobileResize`, duplicate `gsap` handle prevention, and smart conditional loading. |
| **Custom Selectors** | Animate any custom theme, Gutenberg block, or Elementor CSS selector site-wide. |

Use the **Live Scroll & Wheel Preview** on the right column to scroll or spin your mouse wheel and inspect motion changes before saving.

---

### 2. Elementor Usage

#### A. Dedicated Elementor Widgets (Recommended)
In Elementor's left widget panel, search **`GSAP`** or **`3D`**:
- **GSAP Woo Product Grid**: Drag onto any page or template.
- **GSAP 3D Room Gallery**: Drag onto any page or template to start directly in the 3-wall Virtual Room layout.

In the Elementor side panel:
- **Content → Gallery & Product Source**: Choose **WooCommerce Products** (Latest, Featured, On Sale, Best Selling, Top Rated, Category slugs, Limit, Order) or **WordPress Media Gallery** (upload/select images directly in Elementor).
- **Content → GSAP Grid Motion Mode**: Pick any of the 8 motion modes and fine-tune direction, distance, scrub inertia, wheel glide, timing, and hover lift.
- **Content → 3D Virtual Room Wall Positioning** (when *U-Shaped 3D Virtual Room* is selected):
  - **Room Perspective (px)** (default `1000`)
  - **Center Frames Gap (px)** (default `26`) & **Center Frames Scale Ratio** (default `1.0`)
  - **Left Angled Wall Frame**: `X-Offset (430px)`, `Y-Offset (0px)`, `Width (250px)`, `Height (330px)`, `rotateY (58deg)`
  - **Right Angled Wall Frame**: `X-Offset (430px)`, `Y-Offset (0px)`, `Width (250px)`, `Height (330px)`, `rotateY (-58deg)`
- **Style → Product & Frame Style**: Customize 3D Room height, grid gap, card/frame background, border radius, title, price, and button colors.

#### B. Per-Element Controls on Existing Elementor Elements
1. Select any Elementor **Widget**, **Section**, **Column**, or **Flexbox/Grid Container**.
2. Go to **Advanced → GSAP Scroll Animation** and toggle **Enable GSAP Animation** to **Yes**.
3. For WooCommerce Products or Elementor Loop Grid widgets, choose any grid preset and optionally set **Child Selector** to `.product` or `.e-loop-item` (automatically detected if left empty for grid presets).
4. Keep Elementor's built-in *Motion Effects* disabled on that same element to avoid transform conflicts.

> **Priority rule:** Per-element Elementor settings and dedicated GSAP widgets always take priority over global Plugin Dashboard settings.

---

### 3. `[room_gallery]` Shortcode Reference

Embed the 3-wall **U-Shaped 3D Virtual Room** anywhere in posts, pages, Gutenberg Shortcode blocks, or Elementor Shortcode widgets:

```text
[room_gallery]
```

#### Shortcode Attributes

| Attribute | Default | Description |
| --- | --- | --- |
| `source` | Setting (`woocommerce` / `media`) | Data source: `woocommerce` or `media`. |
| `ids` | Setting (`room_media_ids`) | Comma-separated WordPress attachment IDs when `source="media"`. |
| `filter` | `all` | WooCommerce filter: `all`, `featured`, `onsale`, or `best_selling`. |
| `category` | `""` | Comma-separated WooCommerce product category slugs. |
| `limit` | `10` | Maximum number of WooCommerce products to load. |
| `show_title` | `1` | `1` to show product/image title, `0` to hide. |
| `show_price` | `1` | `1` to show WooCommerce price or image caption, `0` to hide. |

#### Examples
```text
[room_gallery source="woocommerce" filter="featured" limit="8"]
[room_gallery source="woocommerce" category="shoes,bags" limit="10"]
[room_gallery source="media" ids="14,18,22,29,35,41" show_price="0"]
```

---

## Developer Reference

### WordPress Script & Style Handles
- `gsap` — Bundled `gsap.min.js` (`3.15.1`)
- `gsap-scrolltrigger` — Bundled `ScrollTrigger.min.js` (`3.15.1`, depends on `gsap`)
- `gsap-woo-elementor` — Frontend animator JS & CSS

### JavaScript Custom Events
- `gsapWoo:ready` — Dispatched on `document` after initialization (`event.detail.editorSafeMode`).
- `gsapWoo:refresh` — Dispatched on `document` after debounced `ScrollTrigger.refresh()` runs (e.g., after AJAX filters, Elementor Popups, or image loads).

### Repository Structure
```text
.
├── gsap-woo-elementor/                 # WordPress plugin source directory
│   ├── gsap-woo-elementor.php          # Plugin bootstrap, HPOS & module loader
│   ├── readme.txt                      # WordPress.org formatted plugin readme
│   ├── assets/
│   │   ├── css/
│   │   │   ├── admin-ui.css            # Admin Studio & Live Preview styles
│   │   │   └── gsap-woo-elementor.css  # Frontend 3D room, grid & safeguard CSS
│   │   ├── js/
│   │   │   ├── admin-ui.js             # Admin tabs, Media picker & live preview
│   │   │   └── gsap-woo-elementor.js   # GSAP + ScrollTrigger frontend engine
│   │   └── vendor/
│   │       ├── gsap.min.js             # GSAP v3.15.1
│   │       └── ScrollTrigger.min.js    # ScrollTrigger v3.15.1
│   └── includes/
│       ├── class-assets.php            # Asset registration & config injection
│       ├── class-elementor.php         # Elementor hooks & Advanced tab controls
│       ├── class-elementor-widget.php  # GSAP Woo Product Grid & 3D Room widgets
│       ├── class-room-shortcode.php    # [room_gallery] shortcode renderer
│       └── class-settings.php          # Admin Studio UI & option sanitization
├── gsap-woo-elementor.zip              # Ready-to-upload WordPress plugin archive
├── CHANGELOG.md                        # Release history
└── README.md                           # Project & plugin documentation
```

---

## Licensing

- **WordPress Plugin Code** (`gsap-woo-elementor/*.php`, `assets/js/admin-ui.js`, `assets/js/gsap-woo-elementor.js`, `assets/css/*`): Licensed under **GPL-2.0-or-later**.
- **GSAP & ScrollTrigger (`v3.15.1`)**: Bundled under GreenSock's Standard "No Charge" License — see [https://gsap.com/standard-license](https://gsap.com/standard-license).
