/**
 * GSAP & ScrollTrigger Frontend Animator for WooCommerce & Elementor.
 * Supports Bidirectional Horizontal Grid Motion (L <-> R on scroll/mouse wheel),
 * Horizontal Wheel Strip, Batch Reveals, and Elementor Editor/Loop/Popup compatibility.
 */
(function (window, document) {
	'use strict';

	if (typeof window.gsap === 'undefined' || typeof window.ScrollTrigger === 'undefined') {
		return;
	}

	var gsap = window.gsap;
	var ScrollTrigger = window.ScrollTrigger;
	var cfg = window.GsapWooConfig || {};

	gsap.registerPlugin(ScrollTrigger);
	ScrollTrigger.config({
		ignoreMobileResize: cfg.ignoreMobileResize !== false
	});

	/**
	 * Detect Elementor live editor / preview iframe reliably.
	 */
	function isElementorEditMode() {
		if (cfg.isElementorEditor) {
			return true;
		}
		if (document.body && document.body.classList.contains('elementor-editor-active')) {
			return true;
		}
		if (
			window.elementorFrontend &&
			typeof window.elementorFrontend.isEditMode === 'function' &&
			window.elementorFrontend.isEditMode()
		) {
			return true;
		}
		return false;
	}

	var editorSafeMode = isElementorEditMode() && cfg.disableInEditor !== false;

	var animatedNodes = new WeakSet();
	var hoverNodes = new WeakSet();
	var observedImages = new WeakSet();
	var stripContainers = new WeakSet();
	var refreshTimer = null;
	var mutationTimer = null;
	var mm = gsap.matchMedia();

	/**
	 * Debounced ScrollTrigger.refresh() so images, fonts, and Elementor widgets settle cleanly.
	 */
	function debouncedRefresh() {
		if (refreshTimer) {
			window.clearTimeout(refreshTimer);
		}
		refreshTimer = window.setTimeout(function () {
			ScrollTrigger.refresh();
			document.dispatchEvent(new CustomEvent('gsapWoo:refresh'));
		}, 120);
	}

	/**
	 * Attach load listeners to any uncached images inside animated containers.
	 */
	function watchImages(root) {
		var scope = root && root.querySelectorAll ? root : document;
		var imgs = scope.querySelectorAll('img');
		for (var i = 0; i < imgs.length; i++) {
			var img = imgs[i];
			if (!img.complete && !observedImages.has(img)) {
				observedImages.add(img);
				img.addEventListener('load', debouncedRefresh, { once: true });
				img.addEventListener('error', debouncedRefresh, { once: true });
			}
		}
	}

	/**
	 * Query selector including the scope element itself if it matches.
	 */
	function queryAllIncludingSelf(scope, selector) {
		var list = [];
		if (!selector) {
			return list;
		}
		try {
			if (scope !== document && scope.matches && scope.matches(selector)) {
				list.push(scope);
			}
			var descendants = scope.querySelectorAll(selector);
			for (var i = 0; i < descendants.length; i++) {
				list.push(descendants[i]);
			}
		} catch (e) {
			return [];
		}
		return list;
	}

	/**
	 * Map preset key + distance to GSAP from/to tween properties.
	 */
	function getPresetVars(preset, distance) {
		var dist = typeof distance === 'number' && !isNaN(distance) ? distance : 40;

		switch (preset) {
			case 'fade-up':
				return { from: { opacity: 0, y: dist }, to: { opacity: 1, y: 0 } };
			case 'fade-down':
				return { from: { opacity: 0, y: -dist }, to: { opacity: 1, y: 0 } };
			case 'fade-left':
				return { from: { opacity: 0, x: dist }, to: { opacity: 1, x: 0 } };
			case 'fade-right':
				return { from: { opacity: 0, x: -dist }, to: { opacity: 1, x: 0 } };
			case 'fade-in':
				return { from: { opacity: 0 }, to: { opacity: 1 } };
			case 'zoom-in':
				return { from: { opacity: 0, scale: 0.9 }, to: { opacity: 1, scale: 1 } };
			case 'zoom-out':
				return { from: { opacity: 0, scale: 1.1 }, to: { opacity: 1, scale: 1 } };
			case 'flip-up':
				return {
					from: { opacity: 0, y: dist, rotationX: 16, transformPerspective: 800 },
					to: { opacity: 1, y: 0, rotationX: 0 }
				};
			default:
				return null;
		}
	}

	/**
	 * Check if an Elementor element already uses Elementor's built-in entrance animation.
	 */
	function hasElementorEntranceAnimation(el) {
		if (!el || !el.dataset || !el.dataset.settings) {
			return false;
		}
		try {
			var parsed = JSON.parse(el.dataset.settings);
			return Boolean(parsed && (parsed._animation || parsed.animation));
		} catch (e) {
			return false;
		}
	}

	/**
	 * Filter out already-animated nodes.
	 * When skipInsideElementorAnim is true, skips nodes inside a widget that has its own [data-gsap-anim].
	 */
	function filterFreshNodes(nodeList, allowElementorAnimated, skipInsideElementorAnim) {
		var result = [];
		for (var i = 0; i < nodeList.length; i++) {
			var el = nodeList[i];
			if (!el || animatedNodes.has(el)) {
				continue;
			}
			if (skipInsideElementorAnim && el.closest && el.closest('[data-gsap-anim]')) {
				continue;
			}
			if (!allowElementorAnimated && hasElementorEntranceAnimation(el)) {
				continue;
			}
			animatedNodes.add(el);
			result.push(el);
		}
		return result;
	}

	/**
	 * Group cards by parent container, then by visual row (getBoundingClientRect().top).
	 */
	function groupCardsIntoContainerRows(cards) {
		var containers = [];
		var containerMap = new Map();

		for (var i = 0; i < cards.length; i++) {
			var card = cards[i];
			var parent = card.parentElement;
			if (!parent) {
				continue;
			}
			if (!containerMap.has(parent)) {
				var bucket = { container: parent, items: [] };
				containerMap.set(parent, bucket);
				containers.push(bucket);
			}
			containerMap.get(parent).items.push(card);
		}

		return containers.map(function (bucket) {
			var items = bucket.items;
			var rows = [];
			var currentRow = [];
			var lastTop = null;

			for (var j = 0; j < items.length; j++) {
				var item = items[j];
				var top = Math.round(item.getBoundingClientRect().top);
				if (lastTop === null || Math.abs(top - lastTop) <= 18) {
					currentRow.push(item);
					if (lastTop === null) {
						lastTop = top;
					}
				} else {
					rows.push(currentRow);
					currentRow = [item];
					lastTop = top;
				}
			}
			if (currentRow.length) {
				rows.push(currentRow);
			}

			return {
				container: bucket.container,
				rows: rows,
				items: items
			};
		});
	}

	/**
	 * Clip horizontal overflow on grid containers without breaking position: sticky.
	 */
	function clipGridContainer(container) {
		if (!container) {
			return;
		}
		container.classList.add('gsap-woo-grid-clip');
		var wooWrap = container.closest('.woocommerce, .elementor-widget-woocommerce-products, .elementor-widget-loop-grid');
		if (wooWrap) {
			wooWrap.classList.add('gsap-woo-grid-clip');
		}
	}

	/**
	 * Horizontal Scroll & Mouse Wheel Scrub:
	 * Moves product grid rows Left <-> Right and Right <-> Left on scroll or mouse wheel movement.
	 */
	function animateGridScrollScrub(cards, opts) {
		if (!cards || !cards.length) {
			return;
		}

		var direction = opts.direction || 'alternate';
		var dist = typeof opts.scrubDistance === 'number' && !isNaN(opts.scrubDistance) ? opts.scrubDistance : 140;
		var scrubVal = opts.scrub > 0 ? opts.scrub : true;
		var fadeWithScroll = Boolean(opts.fadeWithScroll);
		var wheelBoost = opts.wheelBoost !== false;

		var groups = groupCardsIntoContainerRows(cards);

		groups.forEach(function (group) {
			clipGridContainer(group.container);

			group.rows.forEach(function (rowCards, rowIndex) {
				var moveLeftToRight =
					direction === 'ltr' || (direction === 'alternate' && rowIndex % 2 === 0);
				var startX = moveLeftToRight ? -dist : dist;
				var endX = moveLeftToRight ? dist : -dist;

				var fromVars = { x: startX };
				var toVars = { x: endX, ease: 'none' };

				if (fadeWithScroll) {
					fromVars.opacity = 0.2;
					toVars.opacity = 1;
				}

				gsap.fromTo(
					rowCards,
					fromVars,
					Object.assign({}, toVars, {
						scrollTrigger: {
							trigger: rowCards[0],
							start: 'top bottom',
							end: 'bottom top',
							scrub: scrubVal,
							invalidateOnRefresh: true
						}
					})
				);
			});

			// Optional horizontal trackpad/Shift+wheel direct nudge across rows.
			if (wheelBoost && !stripContainers.has(group.container)) {
				stripContainers.add(group.container);
				group.container.addEventListener(
					'wheel',
					function (e) {
						if (Math.abs(e.deltaX) > Math.abs(e.deltaY) && Math.abs(e.deltaX) > 2) {
							window.scrollBy({
								top: e.deltaX,
								behavior: 'auto'
							});
						}
					},
					{ passive: true }
				);
			}
		});
	}

	/**
	 * Horizontal Wheel & Scroll Strip:
	 * Turns the grid into a single horizontal strip moved Left <-> Right by mouse wheel and vertical scroll.
	 */
	function animateWheelStrip(cards, opts) {
		if (!cards || !cards.length) {
			return;
		}

		var groups = groupCardsIntoContainerRows(cards);
		var direction = opts.direction || 'ltr';
		var scrubVal = opts.scrub > 0 ? opts.scrub : 0.8;

		groups.forEach(function (group) {
			var track = group.container;
			if (!track || stripContainers.has(track)) {
				return;
			}
			stripContainers.add(track);

			var viewport = track.parentElement;
			if (!viewport) {
				return;
			}

			viewport.classList.add('gsap-woo-strip-viewport');
			track.classList.add('gsap-woo-strip-track');

			var getBounds = function () {
				var overflow = track.scrollWidth - viewport.clientWidth;
				if (overflow > 10) {
					return { min: -overflow, max: 0 };
				}
				return { min: -140, max: 140 };
			};

			var bounds = getBounds();
			var fromX = direction === 'ltr' ? bounds.min : bounds.max;
			var currentX = fromX;

			gsap.set(track, { x: fromX });

			var st = ScrollTrigger.create({
				trigger: viewport,
				start: 'top 92%',
				end: 'bottom 8%',
				scrub: scrubVal,
				invalidateOnRefresh: true,
				onUpdate: function (self) {
					var b = getBounds();
					var startVal = direction === 'ltr' ? b.min : b.max;
					var endVal = direction === 'ltr' ? b.max : b.min;
					currentX = startVal + (endVal - startVal) * self.progress;
					gsap.to(track, {
						x: currentX,
						duration: typeof scrubVal === 'number' ? Math.max(0.15, scrubVal * 0.4) : 0.15,
						ease: 'power2.out',
						overwrite: 'auto'
					});
				}
			});

			// Direct mouse-wheel glide over the strip when pointer is hovering it.
			if (opts.wheelBoost !== false) {
				viewport.addEventListener(
					'wheel',
					function (e) {
						var delta = Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : e.deltaY;
						if (!delta) {
							return;
						}
						var b = getBounds();
						var dirSign = direction === 'ltr' ? 1 : -1;
						var nextX = currentX + (delta > 0 ? 1 : -1) * Math.min(120, Math.abs(delta) * 0.9) * dirSign;
						var clampedX = Math.max(b.min, Math.min(b.max, nextX));

						// Only consume wheel if strip actually still has room to glide in that direction.
						if (Math.abs(clampedX - currentX) > 0.5) {
							e.preventDefault();
							currentX = clampedX;
							gsap.to(track, {
								x: currentX,
								duration: 0.4,
								ease: 'power3.out',
								overwrite: 'auto'
							});
						} else if (st) {
							st.refresh();
						}
					},
					{ passive: false }
				);
			}
		});
	}

	/**
	 * 5-Panel Split Canvas:
	 * Splits products into 5 vertical panels that counter-glide vertically & horizontally on scroll/wheel.
	 */
	function animateFivePanelSplit(cards, opts) {
		if (!cards || !cards.length) {
			return;
		}

		var groups = groupCardsIntoContainerRows(cards);
		var direction = opts.direction || 'alternate';
		var dist = typeof opts.scrubDistance === 'number' && !isNaN(opts.scrubDistance) ? opts.scrubDistance : 140;
		var scrubVal = opts.scrub > 0 ? opts.scrub : 0.8;
		var fadeWithScroll = Boolean(opts.fadeWithScroll);
		var dirSign = direction === 'rtl' ? -1 : 1;

		groups.forEach(function (group) {
			var container = group.container;
			clipGridContainer(container);
			container.classList.add('gsap-woo-5panel-grid');

			var items = group.items;
			for (var chunkStart = 0; chunkStart < items.length; chunkStart += 5) {
				var chunk = items.slice(chunkStart, chunkStart + 5);
				var centerIndex = (chunk.length - 1) / 2;

				chunk.forEach(function (panel, idx) {
					var offsetFromCenter = idx - centerIndex;
					var isEven = idx % 2 === 0;
					var rowAlt = Math.floor(chunkStart / 5) % 2 === 1 && direction === 'alternate' ? -1 : 1;

					var fromX = offsetFromCenter * dist * 0.28 * dirSign * rowAlt;
					var toX = -offsetFromCenter * dist * 0.1 * dirSign * rowAlt;
					var fromY = (isEven ? 1 : -1) * dist * 0.45 * rowAlt;
					var toY = (isEven ? -1 : 1) * dist * 0.3 * rowAlt;
					var isCenter = Math.abs(offsetFromCenter) < 0.5;

					var fromVars = {
						x: fromX,
						y: fromY,
						scale: isCenter ? 0.92 : 0.97
					};
					var toVars = {
						x: toX,
						y: toY,
						scale: isCenter ? 1.04 : 1,
						ease: 'none'
					};

					if (fadeWithScroll) {
						fromVars.opacity = 0.2;
						toVars.opacity = 1;
					}

					gsap.fromTo(
						panel,
						fromVars,
						Object.assign({}, toVars, {
							scrollTrigger: {
								trigger: chunk[0],
								start: 'top bottom',
								end: 'bottom top',
								scrub: scrubVal,
								invalidateOnRefresh: true
							}
						})
					);
				});
			}
		});
	}

	/**
	 * Wrap-Around Gallery Layout:
	 * Curved panoramic 3D arc that wraps and spotlights products on scroll & mouse wheel.
	 */
	function animateWrapAroundGallery(cards, opts) {
		if (!cards || !cards.length) {
			return;
		}

		var groups = groupCardsIntoContainerRows(cards);
		var direction = opts.direction || 'ltr';
		var scrubVal = opts.scrub > 0 ? opts.scrub : 0.8;

		groups.forEach(function (group) {
			var track = group.container;
			if (!track || stripContainers.has(track)) {
				return;
			}
			stripContainers.add(track);

			var viewport = track.parentElement;
			if (!viewport) {
				return;
			}

			viewport.classList.add('gsap-woo-wrap-viewport');
			track.classList.add('gsap-woo-wrap-track');

			var getWrapBounds = function () {
				var overflow = track.scrollWidth - viewport.clientWidth;
				if (overflow > 10) {
					return { min: -overflow, max: 0 };
				}
				return { min: -140, max: 140 };
			};

			var bounds = getWrapBounds();
			var dirSign = direction === 'rtl' ? -1 : 1;
			var currentX = (bounds.min + bounds.max) / 2;

			function applyWrapCurve() {
				var vpRect = viewport.getBoundingClientRect();
				var vpCenter = vpRect.left + vpRect.width / 2;
				var halfW = Math.max(240, vpRect.width / 2);

				group.items.forEach(function (card) {
					var r = card.getBoundingClientRect();
					var cardCenter = r.left + r.width / 2;
					var ratio = Math.max(-1.25, Math.min(1.25, (cardCenter - vpCenter) / halfW));
					gsap.set(card, {
						rotationY: -ratio * 26,
						z: (1 - Math.min(1, Math.abs(ratio))) * 45 - Math.abs(ratio) * 75,
						scale: 1.04 - Math.abs(ratio) * 0.12,
						transformPerspective: 1150
					});
				});
			}

			gsap.set(track, { x: currentX });
			applyWrapCurve();

			ScrollTrigger.create({
				trigger: viewport,
				start: 'top 92%',
				end: 'bottom 8%',
				scrub: scrubVal,
				invalidateOnRefresh: true,
				onUpdate: function (self) {
					var b = getWrapBounds();
					var startVal = dirSign === 1 ? b.min : b.max;
					var endVal = dirSign === 1 ? b.max : b.min;
					currentX = startVal + (endVal - startVal) * self.progress;
					gsap.set(track, { x: currentX });
					applyWrapCurve();
				}
			});

			if (opts.wheelBoost !== false) {
				viewport.addEventListener(
					'wheel',
					function (e) {
						var delta = Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : e.deltaY;
						if (!delta) {
							return;
						}
						var b = getWrapBounds();
						var nextX = currentX + (delta > 0 ? 1 : -1) * Math.min(120, Math.abs(delta) * 0.9) * dirSign;
						var clampedX = Math.max(b.min, Math.min(b.max, nextX));

						if (Math.abs(clampedX - currentX) > 0.5) {
							e.preventDefault();
							currentX = clampedX;
							gsap.to(track, {
								x: currentX,
								duration: 0.42,
								ease: 'power3.out',
								overwrite: 'auto',
								onUpdate: applyWrapCurve
							});
						}
					},
					{ passive: false }
				);
			}
		});
	}

	/**
	 * Symmetrical Room Arrangement:
	 * Mirrored left & right gallery walls flanking an elevated center focal showcase.
	 */
	function animateSymmetricalRoom(cards, opts) {
		if (!cards || !cards.length) {
			return;
		}

		var groups = groupCardsIntoContainerRows(cards);
		var direction = opts.direction || 'alternate';
		var dist = typeof opts.scrubDistance === 'number' && !isNaN(opts.scrubDistance) ? opts.scrubDistance : 140;
		var scrubVal = opts.scrub > 0 ? opts.scrub : 0.8;
		var fadeWithScroll = Boolean(opts.fadeWithScroll);
		var dirSign = direction === 'rtl' ? -1 : 1;

		groups.forEach(function (group) {
			var container = group.container;
			clipGridContainer(container);
			container.classList.add('gsap-woo-symmetrical-grid');

			var items = group.items;
			for (var chunkStart = 0; chunkStart < items.length; chunkStart += 3) {
				var chunk = items.slice(chunkStart, chunkStart + 3);
				var rowFlip = Math.floor(chunkStart / 3) % 2 === 1 && direction === 'alternate' ? -1 : 1;

				chunk.forEach(function (card, colIdx) {
					var side = colIdx - 1; // -1 left wall, 0 center pedestal, +1 right wall
					var fromVars, toVars;

					if (side === 0) {
						fromVars = { y: dist * 0.35, scale: 0.92, z: -30, transformPerspective: 1100 };
						toVars = { y: -dist * 0.18, scale: 1.05, z: 30, ease: 'none' };
					} else {
						fromVars = {
							x: side * dist * 0.42 * dirSign * rowFlip,
							rotationY: -side * 18 * dirSign * rowFlip,
							scale: 0.92,
							transformPerspective: 1100
						};
						toVars = {
							x: -side * dist * 0.1 * dirSign * rowFlip,
							rotationY: side * 8 * dirSign * rowFlip,
							scale: 0.98,
							ease: 'none'
						};
					}

					if (fadeWithScroll) {
						fromVars.opacity = 0.2;
						toVars.opacity = 1;
					}

					gsap.fromTo(
						card,
						fromVars,
						Object.assign({}, toVars, {
							scrollTrigger: {
								trigger: chunk[0],
								start: 'top bottom',
								end: 'bottom top',
								scrub: scrubVal,
								invalidateOnRefresh: true
							}
						})
					);
				});
			}
		});
	}

	/**
	 * U-Shaped Gallery Layout — Interactive 3D Virtual Room:
	 * Minimalist 3-wall room (Center Triptych + angled Left & Right walls)
	 * with smooth scroll, mouse wheel, touch swipe, and configurable side-wall positioning.
	 */
	function interpolateRoomSlot(slotPos, slots) {
		var keys = [-1, 0, 1, 2, 3, 4, 5];
		var clamped = Math.max(-1, Math.min(5, slotPos));
		var lowIdx = 0;

		for (var i = 0; i < keys.length - 1; i++) {
			if (clamped >= keys[i] && clamped <= keys[i + 1]) {
				lowIdx = i;
				break;
			}
		}

		var a = slots[keys[lowIdx]];
		var b = slots[keys[lowIdx + 1]];
		var t = clamped - keys[lowIdx];

		return {
			x: a.x + (b.x - a.x) * t,
			y: a.y + (b.y - a.y) * t,
			z: a.z + (b.z - a.z) * t,
			w: a.w + (b.w - a.w) * t,
			h: a.h + (b.h - a.h) * t,
			rotY: a.rotY + (b.rotY - a.rotY) * t,
			opacity: a.opacity + (b.opacity - a.opacity) * t
		};
	}

	function animateUShapedGallery(cards, opts) {
		if (!cards || !cards.length) {
			return;
		}

		var groups = groupCardsIntoContainerRows(cards);
		var direction = opts.direction || 'ltr';
		var scrubVal = opts.scrub > 0 ? opts.scrub : 0.75;
		var staticOnly = Boolean(opts.staticOnly);
		var uCfg = opts.uRoom || (cfg.wooGrid && cfg.wooGrid.uRoom) || {};

		var perspective = typeof uCfg.perspective === 'number' ? uCfg.perspective : 1000;
		var centerGap = typeof uCfg.centerGap === 'number' ? uCfg.centerGap : 26;
		var centerScale = typeof uCfg.centerScale === 'number' ? uCfg.centerScale : 1.0;

		var leftX = typeof uCfg.leftX === 'number' ? uCfg.leftX : 430;
		var leftY = typeof uCfg.leftY === 'number' ? uCfg.leftY : 0;
		var leftW = typeof uCfg.leftW === 'number' ? uCfg.leftW : 250;
		var leftH = typeof uCfg.leftH === 'number' ? uCfg.leftH : 330;
		var leftRot = typeof uCfg.leftRot === 'number' ? uCfg.leftRot : (typeof uCfg.leftRotate === 'number' ? uCfg.leftRotate : 58);

		var rightX = typeof uCfg.rightX === 'number' ? uCfg.rightX : 430;
		var rightY = typeof uCfg.rightY === 'number' ? uCfg.rightY : 0;
		var rightW = typeof uCfg.rightW === 'number' ? uCfg.rightW : 250;
		var rightH = typeof uCfg.rightH === 'number' ? uCfg.rightH : 330;
		var rightRot = typeof uCfg.rightRot === 'number' ? uCfg.rightRot : (typeof uCfg.rightRotate === 'number' ? uCfg.rightRotate : -58);

		groups.forEach(function (group) {
			var stage = group.container;
			if (!stage || stripContainers.has(stage)) {
				return;
			}
			stripContainers.add(stage);

			var roomParent = stage.parentElement;
			if (!roomParent) {
				return;
			}

			var room = document.createElement('div');
			room.className = 'gsap-woo-u-room';
			room.style.setProperty('--gsap-u-perspective', perspective + 'px');
			room.style.setProperty('--gsap-u-left-wall-rot', leftRot + 'deg');
			room.style.setProperty('--gsap-u-right-wall-rot', rightRot + 'deg');

			var arch = document.createElement('div');
			arch.className = 'gsap-woo-u-architecture';
			arch.innerHTML =
				'<div class="gsap-woo-u-wall gsap-woo-u-wall--left"></div>' +
				'<div class="gsap-woo-u-wall gsap-woo-u-wall--center"></div>' +
				'<div class="gsap-woo-u-wall gsap-woo-u-wall--right"></div>' +
				'<div class="gsap-woo-u-floor"></div>';

			roomParent.insertBefore(room, stage);
			room.appendChild(arch);
			room.appendChild(stage);
			stage.classList.add('gsap-woo-u-stage');

			var nav = document.createElement('div');
			nav.className = 'gsap-woo-u-nav';
			nav.innerHTML =
				'<button type="button" data-u-dir="-1" aria-label="Previous">&#8249;</button>' +
				'<span>Scroll / Wheel / Swipe</span>' +
				'<button type="button" data-u-dir="1" aria-label="Next">&#8250;</button>';
			room.appendChild(nav);

			var items = group.items;
			var total = items.length;
			var cycleLen = Math.max(6, total);
			var dirSign = direction === 'rtl' ? -1 : 1;
			var state = { pos: 0, scrollDelta: 0, userDelta: 0 };
			var maxUserSteps = Math.max(4, total + 1);

			function getScaledSlots() {
				var width = room.clientWidth || 1160;
				var fit = Math.min(1, Math.max(0.32, width / 1160));

				var mainW = 200 * centerScale * fit;
				var mainH = 285 * centerScale * fit;
				var sideW = 136 * centerScale * fit;
				var sideH = 195 * centerScale * fit;
				var triptychX = mainW / 2 + centerGap * fit + sideW / 2;

				var lX = leftX * fit;
				var lY = leftY * fit;
				var lW = leftW * fit;
				var lH = leftH * fit;

				var rX = rightX * fit;
				var rY = rightY * fit;
				var rW = rightW * fit;
				var rH = rightH * fit;

				var sideZ = 105 * fit;

				return {
					'-1': {
						x: -(lX + 180 * fit),
						y: lY,
						z: -90 * fit,
						w: lW * 0.8,
						h: lH * 0.8,
						rotY: leftRot + 16,
						opacity: 0
					},
					'0': {
						x: -lX,
						y: lY,
						z: sideZ,
						w: lW,
						h: lH,
						rotY: leftRot,
						opacity: 1
					},
					'1': {
						x: -triptychX,
						y: 0,
						z: 0,
						w: sideW,
						h: sideH,
						rotY: 0,
						opacity: 1
					},
					'2': {
						x: 0,
						y: 0,
						z: 14 * fit,
						w: mainW,
						h: mainH,
						rotY: 0,
						opacity: 1
					},
					'3': {
						x: triptychX,
						y: 0,
						z: 0,
						w: sideW,
						h: sideH,
						rotY: 0,
						opacity: 1
					},
					'4': {
						x: rX,
						y: rY,
						z: sideZ,
						w: rW,
						h: rH,
						rotY: rightRot,
						opacity: 1
					},
					'5': {
						x: rX + 180 * fit,
						y: rY,
						z: -90 * fit,
						w: rW * 0.8,
						h: rH * 0.8,
						rotY: rightRot - 16,
						opacity: 0
					}
				};
			}

			function renderRoom() {
				var slots = getScaledSlots();
				var activePos = state.pos;

				for (var i = 0; i < total; i++) {
					var raw = (((i - activePos) % cycleLen) + cycleLen) % cycleLen;
					var slotPos = raw >= cycleLen - 1 ? raw - cycleLen : raw;
					var card = items[i];
					card.classList.add('gsap-woo-u-frame');

					if (slotPos <= -1 || slotPos >= 5) {
						gsap.set(card, {
							xPercent: -50,
							yPercent: -50,
							opacity: 0,
							zIndex: 1,
							pointerEvents: 'none'
						});
						continue;
					}

					var pose = interpolateRoomSlot(slotPos, slots);
					var distFromCenter = Math.abs(slotPos - 2);
					var zIdx = Math.round(30 - distFromCenter * 5);

					gsap.set(card, {
						xPercent: -50,
						yPercent: -50,
						x: pose.x,
						y: pose.y,
						z: pose.z,
						width: pose.w,
						height: pose.h,
						rotationY: pose.rotY,
						opacity: pose.opacity,
						zIndex: zIdx,
						pointerEvents: pose.opacity > 0.2 ? 'auto' : 'none',
						transformPerspective: perspective
					});
				}
			}

			function tweenToTotalPos() {
				var target = state.userDelta + state.scrollDelta;
				gsap.to(state, {
					pos: target,
					duration: Math.max(0.35, scrubVal),
					ease: 'power3.out',
					overwrite: 'auto',
					onUpdate: renderRoom
				});
			}

			renderRoom();

			// 1. Page Scroll (skip ScrollTrigger in Elementor live editor so editing never jumps).
			if (!staticOnly) {
				ScrollTrigger.create({
					trigger: room,
					start: 'top 92%',
					end: 'bottom 8%',
					scrub: scrubVal,
					invalidateOnRefresh: true,
					onUpdate: function (self) {
						state.scrollDelta = (self.progress - 0.5) * 2.2 * dirSign;
						state.pos = state.userDelta + state.scrollDelta;
						renderRoom();
					},
					onRefresh: renderRoom
				});
			}

			// 2. Mouse Wheel over the room transitions items smoothly across walls without trapping scroll at boundaries.
			if (opts.wheelBoost !== false) {
				room.addEventListener(
					'wheel',
					function (e) {
						var isHoriz = Math.abs(e.deltaX) > Math.abs(e.deltaY);
						var delta = isHoriz ? e.deltaX : e.deltaY;
						if (!delta) {
							return;
						}
						var step = (delta > 0 ? 1 : -1) * Math.min(0.45, Math.abs(delta) * 0.0045) * dirSign;
						var nextUser = state.userDelta + step;
						var clampedUser = Math.max(-maxUserSteps, Math.min(maxUserSteps, nextUser));

						if (isHoriz || Math.abs(clampedUser - state.userDelta) > 0.001) {
							e.preventDefault();
							state.userDelta = clampedUser;
							tweenToTotalPos();
						}
					},
					{ passive: false }
				);
			}

			// 3. Touch Swipe & Pointer Drag across the 3D room.
			var touchStartX = 0;
			var touchStartY = 0;
			var touchStartDelta = 0;
			var isSwipingHoriz = false;

			room.addEventListener(
				'touchstart',
				function (e) {
					if (!e.touches || !e.touches.length) {
						return;
					}
					touchStartX = e.touches[0].clientX;
					touchStartY = e.touches[0].clientY;
					touchStartDelta = state.userDelta;
					isSwipingHoriz = false;
				},
				{ passive: true }
			);

			room.addEventListener(
				'touchmove',
				function (e) {
					if (!e.touches || !e.touches.length) {
						return;
					}
					var dx = e.touches[0].clientX - touchStartX;
					var dy = e.touches[0].clientY - touchStartY;
					if (!isSwipingHoriz && Math.abs(dx) > Math.abs(dy) && Math.abs(dx) > 8) {
						isSwipingHoriz = true;
					}
					if (isSwipingHoriz) {
						e.preventDefault();
						state.userDelta = touchStartDelta - (dx / 150) * dirSign;
						state.pos = state.userDelta + state.scrollDelta;
						renderRoom();
					}
				},
				{ passive: false }
			);

			room.addEventListener(
				'touchend',
				function () {
					if (isSwipingHoriz) {
						state.userDelta = Math.round(state.userDelta);
						tweenToTotalPos();
					}
				},
				{ passive: true }
			);

			// 4. Prev / Next buttons inside room bar.
			nav.addEventListener('click', function (e) {
				var btn = e.target.closest('button[data-u-dir]');
				if (!btn) {
					return;
				}
				var dirBtn = parseInt(btn.getAttribute('data-u-dir'), 10) || 1;
				state.userDelta += dirBtn * dirSign;
				tweenToTotalPos();
			});

			window.addEventListener('resize', renderRoom);
		});
	}

	/**
	 * Polyptych:
	 * Hinged multi-panel gallery composition that unfolds in 3D perspective on scroll & wheel.
	 */
	function animatePolyptych(cards, opts) {
		if (!cards || !cards.length) {
			return;
		}

		var groups = groupCardsIntoContainerRows(cards);
		var direction = opts.direction || 'alternate';
		var dist = typeof opts.scrubDistance === 'number' && !isNaN(opts.scrubDistance) ? opts.scrubDistance : 140;
		var scrubVal = opts.scrub > 0 ? opts.scrub : 0.8;
		var fadeWithScroll = Boolean(opts.fadeWithScroll);
		var dirSign = direction === 'rtl' ? -1 : 1;

		groups.forEach(function (group) {
			var container = group.container;
			clipGridContainer(container);
			container.classList.add('gsap-woo-polyptych-grid');

			var items = group.items;
			var cols = Math.min(5, Math.max(2, items.length));
			container.style.setProperty('--gsap-poly-cols', String(cols));

			for (var chunkStart = 0; chunkStart < items.length; chunkStart += cols) {
				var chunk = items.slice(chunkStart, chunkStart + cols);
				var centerIndex = (chunk.length - 1) / 2;
				var rowAlt = Math.floor(chunkStart / cols) % 2 === 1 && direction === 'alternate' ? -1 : 1;

				chunk.forEach(function (panel, idx) {
					var norm = idx - centerIndex;
					var isCenter = Math.abs(norm) < 0.5;
					var isOdd = idx % 2 === 1;

					var fromRotY = -norm * 18 * dirSign * rowAlt;
					var toRotY = norm * 6 * dirSign * rowAlt;
					var fromX = norm * dist * 0.34 * dirSign * rowAlt;
					var toX = -norm * dist * 0.1 * dirSign * rowAlt;
					var fromY = isCenter ? -dist * 0.2 : (isOdd ? dist * 0.38 : -dist * 0.28);
					var toY = isCenter ? dist * 0.2 : (isOdd ? -dist * 0.3 : dist * 0.25);

					var fromVars = {
						x: fromX,
						y: fromY,
						rotationY: fromRotY,
						scale: isCenter ? 0.94 : 0.9,
						transformPerspective: 1100
					};
					var toVars = {
						x: toX,
						y: toY,
						rotationY: toRotY,
						scale: isCenter ? 1.04 : 1,
						ease: 'none'
					};

					if (fadeWithScroll) {
						fromVars.opacity = 0.2;
						toVars.opacity = 1;
					}

					gsap.fromTo(
						panel,
						fromVars,
						Object.assign({}, toVars, {
							scrollTrigger: {
								trigger: chunk[0],
								start: 'top bottom',
								end: 'bottom top',
								scrub: scrubVal,
								invalidateOnRefresh: true
							}
						})
					);
				});
			}
		});
	}

	/**
	 * Wrap-Around Gallery Layout:
	 * Curved panoramic 3D arc that wraps and spotlights products on scroll & mouse wheel.
	 */
	function animateWrapAroundGallery(cards, opts) {
		if (!cards || !cards.length) {
			return;
		}

		var groups = groupCardsIntoContainerRows(cards);
		var direction = opts.direction || 'ltr';
		var scrubVal = opts.scrub > 0 ? opts.scrub : 0.8;

		groups.forEach(function (group) {
			var track = group.container;
			if (!track || stripContainers.has(track)) {
				return;
			}
			stripContainers.add(track);

			var viewport = track.parentElement;
			if (!viewport) {
				return;
			}

			viewport.classList.add('gsap-woo-wrap-viewport');
			track.classList.add('gsap-woo-wrap-track');

			var getWrapBounds = function () {
				var overflow = track.scrollWidth - viewport.clientWidth;
				if (overflow > 10) {
					return { min: -overflow, max: 0 };
				}
				return { min: -140, max: 140 };
			};

			var bounds = getWrapBounds();
			var dirSign = direction === 'rtl' ? -1 : 1;
			var currentX = (bounds.min + bounds.max) / 2;

			function applyWrapCurve() {
				var vpRect = viewport.getBoundingClientRect();
				var vpCenter = vpRect.left + vpRect.width / 2;
				var halfW = Math.max(240, vpRect.width / 2);

				group.items.forEach(function (card) {
					var r = card.getBoundingClientRect();
					var cardCenter = r.left + r.width / 2;
					var ratio = Math.max(-1.25, Math.min(1.25, (cardCenter - vpCenter) / halfW));
					gsap.set(card, {
						rotationY: -ratio * 26,
						z: (1 - Math.min(1, Math.abs(ratio))) * 45 - Math.abs(ratio) * 75,
						scale: 1.04 - Math.abs(ratio) * 0.12,
						transformPerspective: 1150
					});
				});
			}

			gsap.set(track, { x: currentX });
			applyWrapCurve();

			ScrollTrigger.create({
				trigger: viewport,
				start: 'top 92%',
				end: 'bottom 8%',
				scrub: scrubVal,
				invalidateOnRefresh: true,
				onUpdate: function (self) {
					var b = getWrapBounds();
					var startVal = dirSign === 1 ? b.min : b.max;
					var endVal = dirSign === 1 ? b.max : b.min;
					currentX = startVal + (endVal - startVal) * self.progress;
					gsap.set(track, { x: currentX });
					applyWrapCurve();
				}
			});

			if (opts.wheelBoost !== false) {
				viewport.addEventListener(
					'wheel',
					function (e) {
						var delta = Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : e.deltaY;
						if (!delta) {
							return;
						}
						var b = getWrapBounds();
						var nextX = currentX + (delta > 0 ? 1 : -1) * Math.min(120, Math.abs(delta) * 0.9) * dirSign;
						var clampedX = Math.max(b.min, Math.min(b.max, nextX));

						if (Math.abs(clampedX - currentX) > 0.5) {
							e.preventDefault();
							currentX = clampedX;
							gsap.to(track, {
								x: currentX,
								duration: 0.42,
								ease: 'power3.out',
								overwrite: 'auto',
								onUpdate: applyWrapCurve
							});
						}
					},
					{ passive: false }
				);
			}
		});
	}

	/**
	 * Symmetrical Room Arrangement:
	 * Mirrored left & right gallery walls flanking an elevated center focal showcase.
	 */
	function animateSymmetricalRoom(cards, opts) {
		if (!cards || !cards.length) {
			return;
		}

		var groups = groupCardsIntoContainerRows(cards);
		var direction = opts.direction || 'alternate';
		var dist = typeof opts.scrubDistance === 'number' && !isNaN(opts.scrubDistance) ? opts.scrubDistance : 140;
		var scrubVal = opts.scrub > 0 ? opts.scrub : 0.8;
		var fadeWithScroll = Boolean(opts.fadeWithScroll);
		var dirSign = direction === 'rtl' ? -1 : 1;

		groups.forEach(function (group) {
			var container = group.container;
			clipGridContainer(container);
			container.classList.add('gsap-woo-symmetrical-grid');

			var items = group.items;
			for (var chunkStart = 0; chunkStart < items.length; chunkStart += 3) {
				var chunk = items.slice(chunkStart, chunkStart + 3);
				var rowFlip = Math.floor(chunkStart / 3) % 2 === 1 && direction === 'alternate' ? -1 : 1;

				chunk.forEach(function (card, colIdx) {
					var side = colIdx - 1; // -1 left wall, 0 center pedestal, +1 right wall
					var fromVars, toVars;

					if (side === 0) {
						fromVars = { y: dist * 0.35, scale: 0.92, z: -30, transformPerspective: 1100 };
						toVars = { y: -dist * 0.18, scale: 1.05, z: 30, ease: 'none' };
					} else {
						fromVars = {
							x: side * dist * 0.42 * dirSign * rowFlip,
							rotationY: -side * 18 * dirSign * rowFlip,
							scale: 0.92,
							transformPerspective: 1100
						};
						toVars = {
							x: -side * dist * 0.1 * dirSign * rowFlip,
							rotationY: side * 8 * dirSign * rowFlip,
							scale: 0.98,
							ease: 'none'
						};
					}

					if (fadeWithScroll) {
						fromVars.opacity = 0.2;
						toVars.opacity = 1;
					}

					gsap.fromTo(
						card,
						fromVars,
						Object.assign({}, toVars, {
							scrollTrigger: {
								trigger: chunk[0],
								start: 'top bottom',
								end: 'bottom top',
								scrub: scrubVal,
								invalidateOnRefresh: true
							}
						})
					);
				});
			}
		});
	}

	/**
	 * U-Shaped Gallery Layout — Interactive 3D Virtual Room:
	 * Minimalist 3-wall room (Center Triptych + angled Left & Right walls)
	 * with smooth scroll, mouse wheel, touch swipe, and configurable side-wall positioning.
	 */
	function interpolateRoomSlot(slotPos, slots) {
		var keys = [-1, 0, 1, 2, 3, 4, 5];
		var clamped = Math.max(-1, Math.min(5, slotPos));
		var lowIdx = 0;

		for (var i = 0; i < keys.length - 1; i++) {
			if (clamped >= keys[i] && clamped <= keys[i + 1]) {
				lowIdx = i;
				break;
			}
		}

		var a = slots[keys[lowIdx]];
		var b = slots[keys[lowIdx + 1]];
		var t = clamped - keys[lowIdx];

		return {
			x: a.x + (b.x - a.x) * t,
			y: a.y + (b.y - a.y) * t,
			z: a.z + (b.z - a.z) * t,
			w: a.w + (b.w - a.w) * t,
			h: a.h + (b.h - a.h) * t,
			rotY: a.rotY + (b.rotY - a.rotY) * t,
			opacity: a.opacity + (b.opacity - a.opacity) * t
		};
	}

	function animateUShapedGallery(cards, opts) {
		if (!cards || !cards.length) {
			return;
		}

		var groups = groupCardsIntoContainerRows(cards);
		var direction = opts.direction || 'ltr';
		var scrubVal = opts.scrub > 0 ? opts.scrub : 0.75;
		var staticOnly = Boolean(opts.staticOnly);
		var uCfg = opts.uRoom || (cfg.wooGrid && cfg.wooGrid.uRoom) || {};

		var perspective = typeof uCfg.perspective === 'number' ? uCfg.perspective : 1000;
		var centerGap = typeof uCfg.centerGap === 'number' ? uCfg.centerGap : 26;
		var centerScale = typeof uCfg.centerScale === 'number' ? uCfg.centerScale : 1.0;

		var leftX = typeof uCfg.leftX === 'number' ? uCfg.leftX : 430;
		var leftY = typeof uCfg.leftY === 'number' ? uCfg.leftY : 0;
		var leftW = typeof uCfg.leftW === 'number' ? uCfg.leftW : 250;
		var leftH = typeof uCfg.leftH === 'number' ? uCfg.leftH : 330;
		var leftRot = typeof uCfg.leftRot === 'number' ? uCfg.leftRot : (typeof uCfg.leftRotate === 'number' ? uCfg.leftRotate : 58);

		var rightX = typeof uCfg.rightX === 'number' ? uCfg.rightX : 430;
		var rightY = typeof uCfg.rightY === 'number' ? uCfg.rightY : 0;
		var rightW = typeof uCfg.rightW === 'number' ? uCfg.rightW : 250;
		var rightH = typeof uCfg.rightH === 'number' ? uCfg.rightH : 330;
		var rightRot = typeof uCfg.rightRot === 'number' ? uCfg.rightRot : (typeof uCfg.rightRotate === 'number' ? uCfg.rightRotate : -58);

		groups.forEach(function (group) {
			var stage = group.container;
			if (!stage || stripContainers.has(stage)) {
				return;
			}
			stripContainers.add(stage);

			var roomParent = stage.parentElement;
			if (!roomParent) {
				return;
			}

			var room = document.createElement('div');
			room.className = 'gsap-woo-u-room';
			room.style.setProperty('--gsap-u-perspective', perspective + 'px');
			room.style.setProperty('--gsap-u-left-wall-rot', leftRot + 'deg');
			room.style.setProperty('--gsap-u-right-wall-rot', rightRot + 'deg');

			var arch = document.createElement('div');
			arch.className = 'gsap-woo-u-architecture';
			arch.innerHTML =
				'<div class="gsap-woo-u-wall gsap-woo-u-wall--left"></div>' +
				'<div class="gsap-woo-u-wall gsap-woo-u-wall--center"></div>' +
				'<div class="gsap-woo-u-wall gsap-woo-u-wall--right"></div>' +
				'<div class="gsap-woo-u-floor"></div>';

			roomParent.insertBefore(room, stage);
			room.appendChild(arch);
			room.appendChild(stage);
			stage.classList.add('gsap-woo-u-stage');

			var nav = document.createElement('div');
			nav.className = 'gsap-woo-u-nav';
			nav.innerHTML =
				'<button type="button" data-u-dir="-1" aria-label="Previous">&#8249;</button>' +
				'<span>Scroll / Wheel / Swipe</span>' +
				'<button type="button" data-u-dir="1" aria-label="Next">&#8250;</button>';
			room.appendChild(nav);

			var items = group.items;
			var total = items.length;
			var cycleLen = Math.max(6, total);
			var dirSign = direction === 'rtl' ? -1 : 1;
			var state = { pos: 0, scrollDelta: 0, userDelta: 0 };
			var maxUserSteps = Math.max(4, total + 1);

			function getScaledSlots() {
				var width = room.clientWidth || 1160;
				var fit = Math.min(1, Math.max(0.32, width / 1160));

				var mainW = 200 * centerScale * fit;
				var mainH = 285 * centerScale * fit;
				var sideW = 136 * centerScale * fit;
				var sideH = 195 * centerScale * fit;
				var triptychX = mainW / 2 + centerGap * fit + sideW / 2;

				var lX = leftX * fit;
				var lY = leftY * fit;
				var lW = leftW * fit;
				var lH = leftH * fit;

				var rX = rightX * fit;
				var rY = rightY * fit;
				var rW = rightW * fit;
				var rH = rightH * fit;

				var sideZ = 105 * fit;

				return {
					'-1': {
						x: -(lX + 180 * fit),
						y: lY,
						z: -90 * fit,
						w: lW * 0.8,
						h: lH * 0.8,
						rotY: leftRot + 16,
						opacity: 0
					},
					'0': {
						x: -lX,
						y: lY,
						z: sideZ,
						w: lW,
						h: lH,
						rotY: leftRot,
						opacity: 1
					},
					'1': {
						x: -triptychX,
						y: 0,
						z: 0,
						w: sideW,
						h: sideH,
						rotY: 0,
						opacity: 1
					},
					'2': {
						x: 0,
						y: 0,
						z: 14 * fit,
						w: mainW,
						h: mainH,
						rotY: 0,
						opacity: 1
					},
					'3': {
						x: triptychX,
						y: 0,
						z: 0,
						w: sideW,
						h: sideH,
						rotY: 0,
						opacity: 1
					},
					'4': {
						x: rX,
						y: rY,
						z: sideZ,
						w: rW,
						h: rH,
						rotY: rightRot,
						opacity: 1
					},
					'5': {
						x: rX + 180 * fit,
						y: rY,
						z: -90 * fit,
						w: rW * 0.8,
						h: rH * 0.8,
						rotY: rightRot - 16,
						opacity: 0
					}
				};
			}

			function renderRoom() {
				var slots = getScaledSlots();
				var activePos = state.pos;

				for (var i = 0; i < total; i++) {
					var raw = (((i - activePos) % cycleLen) + cycleLen) % cycleLen;
					var slotPos = raw >= cycleLen - 1 ? raw - cycleLen : raw;
					var card = items[i];
					card.classList.add('gsap-woo-u-frame');

					if (slotPos <= -1 || slotPos >= 5) {
						gsap.set(card, {
							xPercent: -50,
							yPercent: -50,
							opacity: 0,
							zIndex: 1,
							pointerEvents: 'none'
						});
						continue;
					}

					var pose = interpolateRoomSlot(slotPos, slots);
					var distFromCenter = Math.abs(slotPos - 2);
					var zIdx = Math.round(30 - distFromCenter * 5);

					gsap.set(card, {
						xPercent: -50,
						yPercent: -50,
						x: pose.x,
						y: pose.y,
						z: pose.z,
						width: pose.w,
						height: pose.h,
						rotationY: pose.rotY,
						opacity: pose.opacity,
						zIndex: zIdx,
						pointerEvents: pose.opacity > 0.2 ? 'auto' : 'none',
						transformPerspective: perspective
					});
				}
			}

			function tweenToTotalPos() {
				var target = state.userDelta + state.scrollDelta;
				gsap.to(state, {
					pos: target,
					duration: Math.max(0.35, scrubVal),
					ease: 'power3.out',
					overwrite: 'auto',
					onUpdate: renderRoom
				});
			}

			renderRoom();

			// 1. Page Scroll (skip ScrollTrigger in Elementor live editor so editing never jumps).
			if (!staticOnly) {
				ScrollTrigger.create({
					trigger: room,
					start: 'top 92%',
					end: 'bottom 8%',
					scrub: scrubVal,
					invalidateOnRefresh: true,
					onUpdate: function (self) {
						state.scrollDelta = (self.progress - 0.5) * 2.2 * dirSign;
						state.pos = state.userDelta + state.scrollDelta;
						renderRoom();
					},
					onRefresh: renderRoom
				});
			}

			// 2. Mouse Wheel over the room transitions items smoothly across walls without trapping scroll at boundaries.
			if (opts.wheelBoost !== false) {
				room.addEventListener(
					'wheel',
					function (e) {
						var isHoriz = Math.abs(e.deltaX) > Math.abs(e.deltaY);
						var delta = isHoriz ? e.deltaX : e.deltaY;
						if (!delta) {
							return;
						}
						var step = (delta > 0 ? 1 : -1) * Math.min(0.45, Math.abs(delta) * 0.0045) * dirSign;
						var nextUser = state.userDelta + step;
						var clampedUser = Math.max(-maxUserSteps, Math.min(maxUserSteps, nextUser));

						if (isHoriz || Math.abs(clampedUser - state.userDelta) > 0.001) {
							e.preventDefault();
							state.userDelta = clampedUser;
							tweenToTotalPos();
						}
					},
					{ passive: false }
				);
			}

			// 3. Touch Swipe & Pointer Drag across the 3D room.
			var touchStartX = 0;
			var touchStartY = 0;
			var touchStartDelta = 0;
			var isSwipingHoriz = false;

			room.addEventListener(
				'touchstart',
				function (e) {
					if (!e.touches || !e.touches.length) {
						return;
					}
					touchStartX = e.touches[0].clientX;
					touchStartY = e.touches[0].clientY;
					touchStartDelta = state.userDelta;
					isSwipingHoriz = false;
				},
				{ passive: true }
			);

			room.addEventListener(
				'touchmove',
				function (e) {
					if (!e.touches || !e.touches.length) {
						return;
					}
					var dx = e.touches[0].clientX - touchStartX;
					var dy = e.touches[0].clientY - touchStartY;
					if (!isSwipingHoriz && Math.abs(dx) > Math.abs(dy) && Math.abs(dx) > 8) {
						isSwipingHoriz = true;
					}
					if (isSwipingHoriz) {
						e.preventDefault();
						state.userDelta = touchStartDelta - (dx / 150) * dirSign;
						state.pos = state.userDelta + state.scrollDelta;
						renderRoom();
					}
				},
				{ passive: false }
			);

			room.addEventListener(
				'touchend',
				function () {
					if (isSwipingHoriz) {
						state.userDelta = Math.round(state.userDelta);
						tweenToTotalPos();
					}
				},
				{ passive: true }
			);

			// 4. Prev / Next buttons inside room bar.
			nav.addEventListener('click', function (e) {
				var btn = e.target.closest('button[data-u-dir]');
				if (!btn) {
					return;
				}
				var dirBtn = parseInt(btn.getAttribute('data-u-dir'), 10) || 1;
				state.userDelta += dirBtn * dirSign;
				tweenToTotalPos();
			});

			window.addEventListener('resize', renderRoom);
		});
	}

	/**
	 * Batch-animate a list of elements (classic staggered reveal).
	 */
	function animateBatch(elements, opts) {
		if (!elements || !elements.length) {
			return;
		}
		var presetVars = getPresetVars(opts.preset, opts.distance);
		if (!presetVars) {
			return;
		}

		var duration = opts.duration > 0 ? opts.duration : 0.7;
		var stagger = opts.stagger >= 0 ? opts.stagger : 0.08;
		var ease = opts.ease || 'power3.out';
		var start = opts.start || 'top 88%';
		var once = opts.once !== false;

		gsap.set(elements, presetVars.from);

		ScrollTrigger.batch(elements, {
			start: start,
			once: once,
			onEnter: function (batch) {
				gsap.to(
					batch,
					Object.assign({}, presetVars.to, {
						duration: duration,
						ease: ease,
						stagger: stagger,
						overwrite: 'auto',
						clearProps: once ? 'transform,opacity' : ''
					})
				);
			},
			onLeaveBack: once
				? undefined
				: function (batch) {
						gsap.to(
							batch,
							Object.assign({}, presetVars.from, {
								duration: duration * 0.6,
								ease: 'power2.in',
								overwrite: 'auto'
							})
						);
				  },
			onEnterBack: once
				? undefined
				: function (batch) {
						gsap.to(
							batch,
							Object.assign({}, presetVars.to, {
								duration: duration,
								ease: ease,
								stagger: stagger,
								overwrite: 'auto'
							})
						);
				  }
		});
	}

	/**
	 * Animate a single element with ScrollTrigger.
	 */
	function animateSingle(el, opts) {
		if (!el) {
			return;
		}

		if (opts.preset === 'scrub-y') {
			var dist = typeof opts.distance === 'number' ? opts.distance : 40;
			gsap.fromTo(
				el,
				{ y: dist },
				{
					y: -dist,
					ease: 'none',
					scrollTrigger: {
						trigger: el,
						start: opts.start || 'top bottom',
						end: opts.end || 'bottom top',
						scrub: true
					}
				}
			);
			return;
		}

		var presetVars = getPresetVars(opts.preset, opts.distance);
		if (!presetVars) {
			return;
		}

		var duration = opts.duration > 0 ? opts.duration : 0.75;
		var delay = opts.delay > 0 ? opts.delay : 0;
		var ease = opts.ease || 'power3.out';
		var start = opts.start || 'top 85%';
		var once = opts.once !== false;

		gsap.fromTo(
			el,
			presetVars.from,
			Object.assign({}, presetVars.to, {
				duration: duration,
				delay: delay,
				ease: ease,
				clearProps: once ? 'transform,opacity' : '',
				scrollTrigger: {
					trigger: el,
					start: start,
					once: once,
					toggleActions: once ? 'play none none none' : 'play reverse play reverse'
				}
			})
		);
	}

	/**
	 * Bind smooth pointer-only GSAP hover lift & product image zoom.
	 */
	function bindHoverLift(elements) {
		if (!elements || !elements.length) {
			return;
		}
		if (window.matchMedia && !window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
			return;
		}

		for (var i = 0; i < elements.length; i++) {
			(function (card) {
				if (!card || hoverNodes.has(card)) {
					return;
				}
				hoverNodes.add(card);

				var img = card.querySelector(
					'img.attachment-woocommerce_thumbnail, img.wp-post-image, .elementor-post__thumbnail img, .elementor-widget-theme-post-featured-image img, img'
				);

				card.addEventListener('mouseenter', function () {
					gsap.to(card, { y: -6, duration: 0.28, ease: 'power2.out', overwrite: 'auto' });
					if (img) {
						gsap.to(img, { scale: 1.06, duration: 0.42, ease: 'power2.out', overwrite: 'auto' });
					}
				});

				card.addEventListener('mouseleave', function () {
					gsap.to(card, {
						y: 0,
						duration: 0.32,
						ease: 'power2.out',
						overwrite: 'auto',
						clearProps: 'transform'
					});
					if (img) {
						gsap.to(img, {
							scale: 1,
							duration: 0.38,
							ease: 'power2.out',
							overwrite: 'auto',
							clearProps: 'transform'
						});
					}
				});
			})(elements[i]);
		}
	}

	/**
	 * Scan and animate Elementor elements configured via Advanced -> GSAP Scroll Animation.
	 */
	function scanElementorElements(root) {
		var scope = root && root.querySelectorAll ? root : document;
		var nodes = [];

		if (scope !== document && scope.hasAttribute && scope.hasAttribute('data-gsap-anim')) {
			nodes.push(scope);
		}

		var found = scope.querySelectorAll('[data-gsap-anim]');
		for (var i = 0; i < found.length; i++) {
			nodes.push(found[i]);
		}

		for (var j = 0; j < nodes.length; j++) {
			var el = nodes[j];
			var raw = el.getAttribute('data-gsap-anim');
			if (!raw) {
				continue;
			}

			var opts;
			try {
				opts = JSON.parse(raw);
			} catch (e) {
				continue;
			}

			var gridPresets = [
				'grid-scrub',
				'wheel-strip',
				'five-panel-split',
				'polyptych',
				'wrap-around-gallery',
				'symmetrical-room',
				'u-shaped-gallery'
			];

			var childSelector = opts.childSelector ? opts.childSelector.trim() : '';
			if (!childSelector && gridPresets.indexOf(opts.preset) !== -1) {
				childSelector = '.product, .e-loop-item, .gsap-woo-card, .rg3d-frame';
			}

			if (childSelector !== '') {
				var childNodes;
				try {
					childNodes = el.querySelectorAll(childSelector);
				} catch (err) {
					continue;
				}
				var freshChildren = filterFreshNodes(childNodes, true);
				if (freshChildren.length) {
					if (opts.preset === 'grid-scrub') {
						animateGridScrollScrub(freshChildren, {
							direction: opts.direction || 'alternate',
							scrubDistance: opts.distance > 0 ? opts.distance : 140,
							scrub: typeof opts.scrub === 'number' ? opts.scrub : 0.8,
							wheelBoost: opts.wheelBoost !== false,
							fadeWithScroll: Boolean(opts.fadeWithScroll)
						});
					} else if (opts.preset === 'wheel-strip') {
						animateWheelStrip(freshChildren, {
							direction: opts.direction || 'ltr',
							scrub: typeof opts.scrub === 'number' ? opts.scrub : 0.8,
							wheelBoost: opts.wheelBoost !== false
						});
					} else if (opts.preset === 'five-panel-split') {
						animateFivePanelSplit(freshChildren, {
							direction: opts.direction || 'alternate',
							scrubDistance: opts.distance > 0 ? opts.distance : 140,
							scrub: typeof opts.scrub === 'number' ? opts.scrub : 0.8,
							fadeWithScroll: Boolean(opts.fadeWithScroll)
						});
					} else if (opts.preset === 'polyptych') {
						animatePolyptych(freshChildren, {
							direction: opts.direction || 'alternate',
							scrubDistance: opts.distance > 0 ? opts.distance : 140,
							scrub: typeof opts.scrub === 'number' ? opts.scrub : 0.8,
							fadeWithScroll: Boolean(opts.fadeWithScroll)
						});
					} else if (opts.preset === 'wrap-around-gallery') {
						animateWrapAroundGallery(freshChildren, {
							direction: opts.direction || 'ltr',
							scrub: typeof opts.scrub === 'number' ? opts.scrub : 0.8,
							wheelBoost: opts.wheelBoost !== false
						});
					} else if (opts.preset === 'symmetrical-room') {
						animateSymmetricalRoom(freshChildren, {
							direction: opts.direction || 'alternate',
							scrubDistance: opts.distance > 0 ? opts.distance : 140,
							scrub: typeof opts.scrub === 'number' ? opts.scrub : 0.8,
							fadeWithScroll: Boolean(opts.fadeWithScroll)
						});
					} else if (opts.preset === 'u-shaped-gallery') {
						animateUShapedGallery(freshChildren, {
							direction: opts.direction || 'ltr',
							scrub: typeof opts.scrub === 'number' ? opts.scrub : 0.8,
							wheelBoost: opts.wheelBoost !== false,
							uRoom: opts.uRoom
						});
					} else if (opts.preset === 'scrub-y') {
						for (var c = 0; c < freshChildren.length; c++) {
							animateSingle(freshChildren[c], opts);
						}
					} else {
						animateBatch(freshChildren, opts);
					}
				}
				if (opts.hoverLift && childNodes.length) {
					bindHoverLift(childNodes);
				}
			} else {
				var freshSelf = filterFreshNodes([el], true);
				if (freshSelf.length) {
					if (opts.preset === 'grid-scrub') {
						animateGridScrollScrub(freshSelf, {
							direction: opts.direction || 'ltr',
							scrubDistance: opts.distance > 0 ? opts.distance : 140,
							scrub: typeof opts.scrub === 'number' ? opts.scrub : 0.8,
							wheelBoost: true
						});
					} else {
						animateSingle(freshSelf[0], opts);
					}
				}
				if (opts.hoverLift) {
					bindHoverLift([el]);
				}
			}
		}
	}

	/**
	 * Scan and animate WooCommerce Product Grids & Single Product pages.
	 */
	function scanWooElements(root) {
		var scope = root && root.querySelectorAll ? root : document;
		var grid = cfg.wooGrid || {};
		var single = cfg.wooSingle || {};

		// 1. WooCommerce Product Grids / Elementor Product & Loop Grids.
		if (grid.enabled && grid.selector) {
			var cards = queryAllIncludingSelf(scope, grid.selector);

			if (cards.length) {
				var mode = grid.mode || 'scroll-scrub';
				var freshCards = filterFreshNodes(cards, false, true);

				if (freshCards.length) {
					if (mode === 'scroll-scrub') {
						animateGridScrollScrub(freshCards, {
							direction: grid.direction || 'alternate',
							scrubDistance: grid.scrubDistance || 140,
							scrub: typeof grid.scrub === 'number' ? grid.scrub : 0.8,
							wheelBoost: grid.wheelBoost !== false,
							fadeWithScroll: Boolean(grid.fadeWithScroll)
						});
					} else if (mode === 'wheel-strip') {
						animateWheelStrip(freshCards, {
							direction: grid.direction || 'ltr',
							scrub: typeof grid.scrub === 'number' ? grid.scrub : 0.8,
							wheelBoost: grid.wheelBoost !== false
						});
					} else if (mode === 'five-panel-split') {
						animateFivePanelSplit(freshCards, {
							direction: grid.direction || 'alternate',
							scrubDistance: grid.scrubDistance || 140,
							scrub: typeof grid.scrub === 'number' ? grid.scrub : 0.8,
							fadeWithScroll: Boolean(grid.fadeWithScroll)
						});
					} else if (mode === 'polyptych') {
						animatePolyptych(freshCards, {
							direction: grid.direction || 'alternate',
							scrubDistance: grid.scrubDistance || 140,
							scrub: typeof grid.scrub === 'number' ? grid.scrub : 0.8,
							fadeWithScroll: Boolean(grid.fadeWithScroll)
						});
					} else if (mode === 'wrap-around-gallery') {
						animateWrapAroundGallery(freshCards, {
							direction: grid.direction || 'ltr',
							scrub: typeof grid.scrub === 'number' ? grid.scrub : 0.8,
							wheelBoost: grid.wheelBoost !== false
						});
					} else if (mode === 'symmetrical-room') {
						animateSymmetricalRoom(freshCards, {
							direction: grid.direction || 'alternate',
							scrubDistance: grid.scrubDistance || 140,
							scrub: typeof grid.scrub === 'number' ? grid.scrub : 0.8,
							fadeWithScroll: Boolean(grid.fadeWithScroll)
						});
					} else if (mode === 'u-shaped-gallery') {
						animateUShapedGallery(freshCards, {
							direction: grid.direction || 'ltr',
							scrub: typeof grid.scrub === 'number' ? grid.scrub : 0.8,
							wheelBoost: grid.wheelBoost !== false,
							uRoom: grid.uRoom
						});
					} else if (grid.preset && grid.preset !== 'none') {
						animateBatch(freshCards, {
							preset: grid.preset,
							duration: grid.duration,
							stagger: grid.stagger,
							distance: grid.distance,
							ease: grid.ease,
							start: grid.start,
							once: grid.once
						});
					}
				}

				if (grid.hoverEnable) {
					bindHoverLift(cards);
				}
			}
		}

		// 2. WooCommerce Single Product Page.
		var isSingleContext =
			Boolean(cfg.isSingleProduct) ||
			Boolean(document.querySelector('.single-product .product, .elementor-location-single .product'));

		if (single.enabled && isSingleContext) {
			if (single.galleryPreset && single.galleryPreset !== 'none') {
				var galleries = queryAllIncludingSelf(
					scope,
					'.single-product .woocommerce-product-gallery, .elementor-widget-woocommerce-product-images'
				);
				var freshGalleries = filterFreshNodes(galleries, false);
				for (var g = 0; g < freshGalleries.length; g++) {
					animateSingle(freshGalleries[g], {
						preset: single.galleryPreset,
						duration: 0.85,
						distance: 45,
						ease: 'power3.out',
						start: 'top 90%',
						once: true
					});
				}
			}

			if (single.summaryPreset && single.summaryPreset !== 'none') {
				if (single.staggerSummary) {
					var summaryItems = queryAllIncludingSelf(
						scope,
						'.single-product .summary.entry-summary > *, .elementor-widget-woocommerce-product-title, .elementor-widget-woocommerce-product-rating, .elementor-widget-woocommerce-product-price, .elementor-widget-woocommerce-product-short-description, .elementor-widget-woocommerce-product-add-to-cart, .elementor-widget-woocommerce-product-meta'
					);
					var freshSummary = filterFreshNodes(summaryItems, false);
					if (freshSummary.length) {
						animateBatch(freshSummary, {
							preset: single.summaryPreset,
							duration: 0.65,
							stagger: 0.07,
							distance: 28,
							ease: 'power3.out',
							start: 'top 92%',
							once: true
						});
					}
				} else {
					var summaries = queryAllIncludingSelf(scope, '.single-product .summary.entry-summary');
					var freshSumBoxes = filterFreshNodes(summaries, false);
					for (var s = 0; s < freshSumBoxes.length; s++) {
						animateSingle(freshSumBoxes[s], {
							preset: single.summaryPreset,
							duration: 0.8,
							distance: 40,
							ease: 'power3.out',
							start: 'top 90%',
							once: true
						});
					}
				}
			}

			if (single.tabsPreset && single.tabsPreset !== 'none') {
				var tabs = queryAllIncludingSelf(
					scope,
					'.single-product .woocommerce-tabs, .elementor-widget-woocommerce-product-data-tabs'
				);
				var freshTabs = filterFreshNodes(tabs, false);
				for (var t = 0; t < freshTabs.length; t++) {
					animateSingle(freshTabs[t], {
						preset: single.tabsPreset,
						duration: 0.75,
						distance: 35,
						ease: 'power3.out',
						start: 'top 88%',
						once: true
					});
				}
			}

			if (single.relatedEnable) {
				var related = queryAllIncludingSelf(scope, '.related.products .product, .upsells.products .product');
				var freshRelated = filterFreshNodes(related, false);
				if (freshRelated.length) {
					animateBatch(freshRelated, {
						preset: grid.preset && grid.preset !== 'none' ? grid.preset : 'fade-up',
						duration: grid.duration || 0.7,
						stagger: grid.stagger || 0.08,
						distance: grid.distance || 40,
						ease: grid.ease || 'power3.out',
						start: grid.start || 'top 88%',
						once: true
					});
				}
			}
		}

		// 3. Custom Selectors from Plugin Settings.
		var custom = cfg.custom || {};
		if (custom.selector && custom.selector.trim() !== '' && custom.preset && custom.preset !== 'none') {
			var customNodes = queryAllIncludingSelf(scope, custom.selector);
			var freshCustom = filterFreshNodes(customNodes, false);
			if (freshCustom.length) {
				animateBatch(freshCustom, {
					preset: custom.preset,
					duration: custom.duration || 0.75,
					stagger: custom.stagger || 0.08,
					distance: 40,
					ease: 'power3.out',
					start: custom.start || 'top 85%',
					once: true
				});
			}
		}
	}

	/**
	 * When Elementor Editor Safe Mode is active:
	 * - Keep regular page widgets safe & visible.
	 * - Render ALL GSAP Widget modes (.gsap-woo-widget-wrap / .gsap-woo-room-shortcode-wrap)
	 *   cleanly in the live editor canvas so switching any mode in the side panel works!
	 */
	function scanEditorWidgets(root) {
		var scope = root && root.querySelectorAll ? root : document;
		var nodes = queryAllIncludingSelf(scope, '[data-gsap-anim]');
		for (var i = 0; i < nodes.length; i++) {
			var el = nodes[i];
			var raw = el.getAttribute('data-gsap-anim');
			if (!raw) {
				continue;
			}
			var opts;
			try {
				opts = JSON.parse(raw);
			} catch (e) {
				continue;
			}
			var isDedicatedWidget =
				el.classList.contains('gsap-woo-widget-wrap') ||
				el.classList.contains('gsap-woo-room-shortcode-wrap');

			if (!opts) {
				continue;
			}

			var childSel = opts.childSelector ? opts.childSelector.trim() : '';
			if (!childSel && opts.preset === 'u-shaped-gallery') {
				childSel = '.product, .e-loop-item, .gsap-woo-card, .rg3d-frame';
			}

			if (opts.preset === 'u-shaped-gallery' && childSel) {
				var children = el.querySelectorAll(childSel);
				var fresh = filterFreshNodes(children, true);
				if (fresh.length) {
					animateUShapedGallery(fresh, {
						direction: opts.direction || 'ltr',
						scrub: typeof opts.scrub === 'number' ? opts.scrub : 0.8,
						wheelBoost: opts.wheelBoost !== false,
						staticOnly: true,
						uRoom: opts.uRoom
					});
				}
			} else if (isDedicatedWidget && childSel) {
				var wChildren = el.querySelectorAll(childSel);
				var wFresh = filterFreshNodes(wChildren, true);
				if (wFresh.length) {
					if (opts.preset === 'grid-scrub') {
						animateGridScrollScrub(wFresh, {
							direction: opts.direction || 'alternate',
							scrubDistance: opts.distance > 0 ? opts.distance : 140,
							scrub: typeof opts.scrub === 'number' ? opts.scrub : 0.8,
							wheelBoost: opts.wheelBoost !== false,
							fadeWithScroll: false
						});
					} else if (opts.preset === 'wheel-strip') {
						animateWheelStrip(wFresh, {
							direction: opts.direction || 'ltr',
							scrub: typeof opts.scrub === 'number' ? opts.scrub : 0.8,
							wheelBoost: opts.wheelBoost !== false
						});
					} else if (opts.preset === 'five-panel-split') {
						animateFivePanelSplit(wFresh, {
							direction: opts.direction || 'alternate',
							scrubDistance: opts.distance > 0 ? opts.distance : 140,
							scrub: typeof opts.scrub === 'number' ? opts.scrub : 0.8,
							fadeWithScroll: false
						});
					} else if (opts.preset === 'polyptych') {
						animatePolyptych(wFresh, {
							direction: opts.direction || 'alternate',
							scrubDistance: opts.distance > 0 ? opts.distance : 140,
							scrub: typeof opts.scrub === 'number' ? opts.scrub : 0.8,
							fadeWithScroll: false
						});
					} else if (opts.preset === 'wrap-around-gallery') {
						animateWrapAroundGallery(wFresh, {
							direction: opts.direction || 'ltr',
							scrub: typeof opts.scrub === 'number' ? opts.scrub : 0.8,
							wheelBoost: opts.wheelBoost !== false
						});
					} else if (opts.preset === 'symmetrical-room') {
						animateSymmetricalRoom(wFresh, {
							direction: opts.direction || 'alternate',
							scrubDistance: opts.distance > 0 ? opts.distance : 140,
							scrub: typeof opts.scrub === 'number' ? opts.scrub : 0.8,
							fadeWithScroll: false
						});
					}
				}
				if (opts.hoverLift && wChildren.length) {
					bindHoverLift(wChildren);
				}
			}
		}

		var grid = cfg.wooGrid || {};
		if (grid.enabled && grid.mode === 'u-shaped-gallery' && grid.selector) {
			var cards = queryAllIncludingSelf(scope, grid.selector);
			var freshCards = filterFreshNodes(cards, false, true);
			if (freshCards.length) {
				animateUShapedGallery(freshCards, {
					direction: grid.direction || 'ltr',
					scrub: typeof grid.scrub === 'number' ? grid.scrub : 0.8,
					wheelBoost: true,
					staticOnly: true,
					uRoom: grid.uRoom
				});
			}
		}
	}

	/**
	 * Run full scan on a root element.
	 */
	function scanAll(root) {
		if (editorSafeMode) {
			scanEditorWidgets(root);
			return;
		}
		scanElementorElements(root);
		scanWooElements(root);
		watchImages(root);
	}

	/**
	 * Hook into Elementor frontend lifecycle safely.
	 */
	function bindElementorHooks() {
		if (!window.elementorFrontend || !window.elementorFrontend.hooks) {
			return;
		}
		window.elementorFrontend.hooks.addAction('frontend/element_ready/global', function ($scope) {
			var el = $scope && $scope[0] ? $scope[0] : document;
			scanAll(el);
			debouncedRefresh();
		});
	}

	/**
	 * Initialize all animations under matchMedia (reduced motion aware).
	 */
	function init() {
		if (editorSafeMode) {
			scanEditorWidgets(document);
			if (window.elementorFrontend && window.elementorFrontend.hooks) {
				bindElementorHooks();
			} else {
				window.addEventListener('elementor/frontend/init', bindElementorHooks, { once: true });
			}
			document.dispatchEvent(new CustomEvent('gsapWoo:ready', { detail: { editorSafeMode: true } }));
			return;
		}

		var mediaQuery = cfg.respectReducedMotion !== false
			? '(prefers-reduced-motion: no-preference)'
			: 'all';

		mm.add(mediaQuery, function () {
			scanAll(document);

			if (window.elementorFrontend && window.elementorFrontend.hooks) {
				bindElementorHooks();
			} else {
				window.addEventListener('elementor/frontend/init', bindElementorHooks, { once: true });
			}

			if (window.jQuery) {
				var $ = window.jQuery;
				$(document).on('elementor/popup/show', function () {
					scanAll(document);
					debouncedRefresh();
				});

				$(document.body).on(
					'wc_fragments_refreshed updated_wc_div yith-wcan-ajax-filtered facetwp-loaded jet-filter-content-rendered woof_ajax_done',
					function () {
						scanAll(document);
						debouncedRefresh();
					}
				);

				$(document).on('click', '.elementor-tab-title, .wc-tabs li a', function () {
					window.setTimeout(debouncedRefresh, 150);
				});
			}

			if (typeof window.MutationObserver === 'function' && document.body) {
				var observer = new window.MutationObserver(function (mutations) {
					var hasNewNodes = false;
					for (var i = 0; i < mutations.length; i++) {
						if (mutations[i].addedNodes && mutations[i].addedNodes.length) {
							for (var j = 0; j < mutations[i].addedNodes.length; j++) {
								var node = mutations[i].addedNodes[j];
								if (node.nodeType === 1 && (!node.classList || !node.classList.contains('pin-spacer'))) {
									hasNewNodes = true;
									break;
								}
							}
						}
						if (hasNewNodes) {
							break;
						}
					}
					if (!hasNewNodes) {
						return;
					}
					if (mutationTimer) {
						window.clearTimeout(mutationTimer);
					}
					mutationTimer = window.setTimeout(function () {
						scanAll(document);
						debouncedRefresh();
					}, 100);
				});

				observer.observe(document.body, { childList: true, subtree: true });

				return function () {
					observer.disconnect();
				};
			}
		});

		window.addEventListener('load', debouncedRefresh, { once: true });
		if (document.fonts && document.fonts.ready) {
			document.fonts.ready.then(debouncedRefresh);
		}

		document.dispatchEvent(new CustomEvent('gsapWoo:ready', { detail: { editorSafeMode: false } }));
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init, { once: true });
	} else {
		init();
	}
})(window, document);
