/**
 * GSAP & ScrollTrigger Studio — Admin UI Tabs, Live Range Badges & Interactive Preview
 */
(function (window, document) {
	'use strict';

	var TAB_STORAGE_KEY = 'gsap_woo_active_tab';
	var previewTriggers = [];
	var previewWheelHandler = null;
	var previewStripX = 0;

	function initTabs() {
		var tabs = document.querySelectorAll('.gsap-tab');
		var panels = document.querySelectorAll('.gsap-panel');
		if (!tabs.length) {
			return;
		}

		function activateTab(tabId) {
			tabs.forEach(function (t) {
				var active = t.getAttribute('data-tab') === tabId;
				t.classList.toggle('is-active', active);
				t.setAttribute('aria-selected', active ? 'true' : 'false');
			});
			panels.forEach(function (p) {
				p.classList.toggle('is-active', p.getAttribute('data-panel') === tabId);
			});
			try {
				window.localStorage.setItem(TAB_STORAGE_KEY, tabId);
			} catch (e) {}
		}

		tabs.forEach(function (tab) {
			tab.addEventListener('click', function () {
				activateTab(tab.getAttribute('data-tab'));
			});
		});

		try {
			var savedTab = window.localStorage.getItem(TAB_STORAGE_KEY);
			if (savedTab && document.querySelector('.gsap-tab[data-tab="' + savedTab + '"]')) {
				activateTab(savedTab);
			}
		} catch (e) {}
	}

	function syncModeVisibility() {
		var selectedRadio = document.querySelector('input[name$="[woo_grid_mode]"]:checked');
		var mode = selectedRadio ? selectedRadio.value : 'scroll-scrub';

		document.querySelectorAll('.gsap-mode-card').forEach(function (card) {
			var radio = card.querySelector('input[type="radio"]');
			card.classList.toggle('is-selected', Boolean(radio && radio.checked));
		});

		document.querySelectorAll('[data-show-for-modes]').forEach(function (block) {
			var allowed = (block.getAttribute('data-show-for-modes') || '').split(',');
			block.style.display = allowed.indexOf(mode) !== -1 ? '' : 'none';
		});
	}

	function initInputsAndDirtyState() {
		var form = document.getElementById('gsap-settings-form');
		var dirtyEl = document.getElementById('gsap-dirty-indicator');

		function markDirty() {
			if (dirtyEl) {
				dirtyEl.textContent = 'Unsaved changes';
				dirtyEl.classList.add('is-dirty');
			}
		}

		document.querySelectorAll('input[type="range"][id]').forEach(function (range) {
			var badge = document.querySelector('[data-val-for="' + range.id + '"]');
			if (!badge) {
				return;
			}
			var txt = badge.textContent.trim();
			var unit = 's';
			if (txt.slice(-2) === 'px') {
				unit = 'px';
			} else if (txt.slice(-3) === 'deg') {
				unit = 'deg';
			} else if (txt.slice(-1) === 'x') {
				unit = 'x';
			}
			range.addEventListener('input', function () {
				badge.textContent = range.value + unit;
			});
		});

		document.querySelectorAll('[data-append-selector]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var input = document.getElementById('woo_grid_selector');
				if (!input) {
					return;
				}
				var sel = btn.getAttribute('data-append-selector');
				var parts = input.value
					.split(',')
					.map(function (s) {
						return s.trim();
					})
					.filter(Boolean);
				if (parts.indexOf(sel) === -1) {
					parts.push(sel);
					input.value = parts.join(', ');
					markDirty();
				}
			});
		});

		if (form) {
			form.addEventListener('change', function (e) {
				markDirty();
				if (e.target && e.target.name && e.target.name.indexOf('woo_grid_mode') !== -1) {
					syncModeVisibility();
				}
				if (e.target && e.target.hasAttribute('data-preview-bind')) {
					rebuildPreview();
				}
			});

			form.addEventListener('input', function (e) {
				markDirty();
				if (e.target && e.target.hasAttribute('data-preview-bind')) {
					rebuildPreview();
				}
			});
		}

		syncModeVisibility();
	}

	function readPreviewConfig() {
		var modeRadio = document.querySelector('input[name$="[woo_grid_mode]"]:checked');
		var dirEl = document.getElementById('gsap_grid_direction');
		var distEl = document.getElementById('gsap_scrub_distance');
		var scrubEl = document.getElementById('gsap_scrub_smooth');
		var fadeEl = document.querySelector('input[name$="[woo_grid_fade_with_scroll]"]');
		var presetEl = document.getElementById('woo_grid_preset');
		var hoverEl = document.querySelector('input[name$="[woo_grid_hover_enable]"]');
		var enabledEl = document.querySelector('input[name$="[woo_grid_enable]"]');

		var uPerspEl = document.getElementById('u_room_perspective');
		var uGapEl = document.getElementById('u_center_gap');
		var uScaleEl = document.getElementById('u_center_scale');
		var uLeftXEl = document.getElementById('u_left_x');
		var uLeftYEl = document.getElementById('u_left_y');
		var uLeftWEl = document.getElementById('u_left_width');
		var uLeftHEl = document.getElementById('u_left_height');
		var uLeftRotEl = document.getElementById('u_left_rotate');
		var uRightXEl = document.getElementById('u_right_x');
		var uRightYEl = document.getElementById('u_right_y');
		var uRightWEl = document.getElementById('u_right_width');
		var uRightHEl = document.getElementById('u_right_height');
		var uRightRotEl = document.getElementById('u_right_rotate');

		return {
			enabled: enabledEl ? enabledEl.checked : true,
			mode: modeRadio ? modeRadio.value : 'scroll-scrub',
			direction: dirEl ? dirEl.value : 'alternate',
			scrubDistance: distEl ? parseInt(distEl.value, 10) || 140 : 140,
			scrub: scrubEl ? parseFloat(scrubEl.value) : 0.8,
			fadeWithScroll: fadeEl ? fadeEl.checked : false,
			preset: presetEl ? presetEl.value : 'fade-up',
			hoverEnable: hoverEl ? hoverEl.checked : true,
			uRoom: {
				perspective: uPerspEl ? parseInt(uPerspEl.value, 10) || 1000 : 1000,
				centerGap: uGapEl ? parseInt(uGapEl.value, 10) : 26,
				centerScale: uScaleEl ? parseFloat(uScaleEl.value) || 1.0 : 1.0,
				leftX: uLeftXEl ? parseInt(uLeftXEl.value, 10) || 430 : 430,
				leftY: uLeftYEl ? parseInt(uLeftYEl.value, 10) || 0 : 0,
				leftW: uLeftWEl ? parseInt(uLeftWEl.value, 10) || 250 : 250,
				leftH: uLeftHEl ? parseInt(uLeftHEl.value, 10) || 330 : 330,
				leftRotate: uLeftRotEl ? parseInt(uLeftRotEl.value, 10) : 58,
				rightX: uRightXEl ? parseInt(uRightXEl.value, 10) || 430 : 430,
				rightY: uRightYEl ? parseInt(uRightYEl.value, 10) || 0 : 0,
				rightW: uRightWEl ? parseInt(uRightWEl.value, 10) || 250 : 250,
				rightH: uRightHEl ? parseInt(uRightHEl.value, 10) || 330 : 330,
				rightRotate: uRightRotEl ? parseInt(uRightRotEl.value, 10) : -58
			}
		};
	}

	function cleanupPreview() {
		var grid = document.getElementById('gsap-preview-grid');
		var scroller = document.getElementById('gsap-preview-scroller');

		previewTriggers.forEach(function (st) {
			if (st && typeof st.kill === 'function') {
				st.kill();
			}
		});
		previewTriggers = [];

		if (scroller && previewWheelHandler) {
			scroller.removeEventListener('wheel', previewWheelHandler);
			previewWheelHandler = null;
		}
		previewStripX = 0;

		if (grid && window.gsap) {
			grid.classList.remove(
				'is-wheel-strip',
				'is-five-panel',
				'is-polyptych',
				'is-wrap-gallery',
				'is-symmetrical-room',
				'is-u-gallery'
			);
			var oldArch = grid.querySelector('.gsap-woo-u-architecture');
			if (oldArch && oldArch.parentNode) {
				oldArch.parentNode.removeChild(oldArch);
			}
			window.gsap.killTweensOf(grid);
			window.gsap.set(grid, { clearProps: 'all' });
			var cards = grid.querySelectorAll('.gsap-demo-product');
			window.gsap.killTweensOf(cards);
			window.gsap.set(cards, { clearProps: 'all' });
		}
	}

	function rebuildPreview() {
		if (typeof window.gsap === 'undefined' || typeof window.ScrollTrigger === 'undefined') {
			return;
		}

		var gsap = window.gsap;
		var ScrollTrigger = window.ScrollTrigger;
		gsap.registerPlugin(ScrollTrigger);

		cleanupPreview();

		var scroller = document.getElementById('gsap-preview-scroller');
		var grid = document.getElementById('gsap-preview-grid');
		if (!scroller || !grid) {
			return;
		}

		var cfg = readPreviewConfig();
		if (!cfg.enabled) {
			return;
		}

		var cards = Array.prototype.slice.call(grid.querySelectorAll('.gsap-demo-product'));
		if (!cards.length) {
			return;
		}

		// Scale down travel distance slightly to fit inside the compact admin preview box.
		var previewDist = Math.round(cfg.scrubDistance * 0.45);
		var scrubVal = cfg.scrub > 0 ? cfg.scrub : true;

		if (cfg.mode === 'scroll-scrub') {
			var row1 = cards.slice(0, 3);
			var row2 = cards.slice(3, 6);
			var rows = [row1, row2];

			rows.forEach(function (rowCards, idx) {
				var moveRight =
					cfg.direction === 'ltr' || (cfg.direction === 'alternate' && idx % 2 === 0);
				var fromX = moveRight ? -previewDist : previewDist;
				var toX = moveRight ? previewDist : -previewDist;

				var fromVars = { x: fromX };
				var toVars = { x: toX, ease: 'none' };

				if (cfg.fadeWithScroll) {
					fromVars.opacity = 0.25;
					toVars.opacity = 1;
				}

				var tween = gsap.fromTo(
					rowCards,
					fromVars,
					Object.assign({}, toVars, {
						scrollTrigger: {
							trigger: grid,
							scroller: scroller,
							start: 'top 95%',
							end: 'bottom 5%',
							scrub: scrubVal,
							invalidateOnRefresh: true
						}
					})
				);
				if (tween && tween.scrollTrigger) {
					previewTriggers.push(tween.scrollTrigger);
				}
			});
		} else if (cfg.mode === 'wheel-strip') {
			grid.classList.add('is-wheel-strip');
			var maxShift = Math.max(80, grid.scrollWidth - scroller.clientWidth + 32);
			var dirSign = cfg.direction === 'rtl' ? -1 : 1;

			if (dirSign === 1) {
				gsap.set(grid, { x: -maxShift * 0.5 });
				previewStripX = -maxShift * 0.5;
			} else {
				gsap.set(grid, { x: 0 });
				previewStripX = 0;
			}

			previewWheelHandler = function (e) {
				var delta = Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : e.deltaY;
				if (!delta) {
					return;
				}
				e.preventDefault();
				var step = (delta > 0 ? 1 : -1) * Math.min(80, Math.abs(delta) * 0.7) * dirSign;
				previewStripX = Math.max(-maxShift, Math.min(0, previewStripX + step));
				gsap.to(grid, {
					x: previewStripX,
					duration: Math.max(0.25, cfg.scrub || 0.45),
					ease: 'power3.out',
					overwrite: 'auto'
				});
			};
			scroller.addEventListener('wheel', previewWheelHandler, { passive: false });
		} else if (cfg.mode === 'five-panel-split') {
			grid.classList.add('is-five-panel');
			var panelCards = cards.slice(0, 5);
			var dirSign5 = cfg.direction === 'rtl' ? -1 : 1;
			var panelDist = Math.round(cfg.scrubDistance * 0.35);

			panelCards.forEach(function (panel, idx) {
				var offsetFromCenter = idx - 2; // -2, -1, 0, +1, +2
				var isEven = idx % 2 === 0;
				var fromX = offsetFromCenter * panelDist * 0.32 * dirSign5;
				var toX = -offsetFromCenter * panelDist * 0.12 * dirSign5;
				var fromY = isEven ? panelDist * 0.55 : -panelDist * 0.55;
				var toY = isEven ? -panelDist * 0.35 : panelDist * 0.35;
				var fromScale = idx === 2 ? 0.9 : 0.96;
				var toScale = idx === 2 ? 1.05 : 1;

				var fromVars5 = { x: fromX, y: fromY, scale: fromScale };
				var toVars5 = { x: toX, y: toY, scale: toScale, ease: 'none' };
				if (cfg.fadeWithScroll) {
					fromVars5.opacity = 0.25;
					toVars5.opacity = 1;
				}

				var tween5 = gsap.fromTo(
					panel,
					fromVars5,
					Object.assign({}, toVars5, {
						scrollTrigger: {
							trigger: grid,
							scroller: scroller,
							start: 'top 95%',
							end: 'bottom 5%',
							scrub: scrubVal,
							invalidateOnRefresh: true
						}
					})
				);
				if (tween5 && tween5.scrollTrigger) {
					previewTriggers.push(tween5.scrollTrigger);
				}
			});
		} else if (cfg.mode === 'polyptych') {
			grid.classList.add('is-polyptych');
			var polyCards = cards.slice(0, 5);
			var dirSignP = cfg.direction === 'rtl' ? -1 : 1;
			var polyDist = Math.round(cfg.scrubDistance * 0.35);

			polyCards.forEach(function (panel, idx) {
				var norm = idx - 2; // -2, -1, 0, +1, +2
				var isOdd = idx % 2 === 1;
				var fromRotY = -norm * 18 * dirSignP;
				var toRotY = norm * 6 * dirSignP;
				var fromX = norm * polyDist * 0.35 * dirSignP;
				var toX = -norm * polyDist * 0.1 * dirSignP;
				var fromY = idx === 2 ? -polyDist * 0.2 : (isOdd ? polyDist * 0.42 : -polyDist * 0.3);
				var toY = idx === 2 ? polyDist * 0.2 : (isOdd ? -polyDist * 0.32 : polyDist * 0.28);

				var fromVarsP = {
					x: fromX,
					y: fromY,
					rotationY: fromRotY,
					scale: idx === 2 ? 0.94 : 0.9,
					transformPerspective: 900
				};
				var toVarsP = {
					x: toX,
					y: toY,
					rotationY: toRotY,
					scale: idx === 2 ? 1.04 : 1,
					ease: 'none'
				};
				if (cfg.fadeWithScroll) {
					fromVarsP.opacity = 0.25;
					toVarsP.opacity = 1;
				}

				var tweenP = gsap.fromTo(
					panel,
					fromVarsP,
					Object.assign({}, toVarsP, {
						scrollTrigger: {
							trigger: grid,
							scroller: scroller,
							start: 'top 95%',
							end: 'bottom 5%',
							scrub: scrubVal,
							invalidateOnRefresh: true
						}
					})
				);
				if (tweenP && tweenP.scrollTrigger) {
					previewTriggers.push(tweenP.scrollTrigger);
				}
			});
		} else if (cfg.mode === 'wrap-around-gallery') {
			grid.classList.add('is-wrap-gallery');
			var maxWrapShift = Math.max(120, grid.scrollWidth - scroller.clientWidth + 40);
			var dirSignW = cfg.direction === 'rtl' ? -1 : 1;
			var wrapX = dirSignW === 1 ? -maxWrapShift * 0.55 : 0;

			function applyWrapArc() {
				var vpRect = scroller.getBoundingClientRect();
				var vpCenter = vpRect.left + vpRect.width / 2;
				var halfW = Math.max(120, vpRect.width / 2);

				cards.forEach(function (card) {
					var r = card.getBoundingClientRect();
					var cardCenter = r.left + r.width / 2;
					var ratio = Math.max(-1.2, Math.min(1.2, (cardCenter - vpCenter) / halfW));
					gsap.set(card, {
						rotationY: -ratio * 28,
						z: (1 - Math.min(1, Math.abs(ratio))) * 45 - Math.abs(ratio) * 65,
						scale: 1.04 - Math.abs(ratio) * 0.14,
						transformPerspective: 900
					});
				});
			}

			gsap.set(grid, { x: wrapX });
			applyWrapArc();

			var stWrap = ScrollTrigger.create({
				trigger: grid,
				scroller: scroller,
				start: 'top 95%',
				end: 'bottom 5%',
				scrub: scrubVal,
				invalidateOnRefresh: true,
				onUpdate: function (self) {
					var startVal = dirSignW === 1 ? -maxWrapShift : 0;
					var endVal = dirSignW === 1 ? 0 : -maxWrapShift;
					wrapX = startVal + (endVal - startVal) * self.progress;
					gsap.set(grid, { x: wrapX });
					applyWrapArc();
				}
			});
			previewTriggers.push(stWrap);

			previewWheelHandler = function (e) {
				var delta = Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : e.deltaY;
				if (!delta) {
					return;
				}
				e.preventDefault();
				var step = (delta > 0 ? 1 : -1) * Math.min(80, Math.abs(delta) * 0.7) * dirSignW;
				wrapX = Math.max(-maxWrapShift, Math.min(0, wrapX + step));
				gsap.to(grid, {
					x: wrapX,
					duration: Math.max(0.25, cfg.scrub || 0.45),
					ease: 'power3.out',
					overwrite: 'auto',
					onUpdate: applyWrapArc
				});
			};
			scroller.addEventListener('wheel', previewWheelHandler, { passive: false });
		} else if (cfg.mode === 'symmetrical-room') {
			grid.classList.add('is-symmetrical-room');
			var symDist = Math.round(cfg.scrubDistance * 0.35);
			var symDir = cfg.direction === 'rtl' ? -1 : 1;

			for (var sRow = 0; sRow < cards.length; sRow += 3) {
				var rowSlice = cards.slice(sRow, sRow + 3);
				var rowFlip = Math.floor(sRow / 3) % 2 === 1 && cfg.direction === 'alternate' ? -1 : 1;

				rowSlice.forEach(function (card, colIdx) {
					var side = colIdx - 1; // -1 left, 0 center, +1 right
					var fromS, toS;

					if (side === 0) {
						fromS = { y: symDist * 0.35, scale: 0.92, z: -25, transformPerspective: 950 };
						toS = { y: -symDist * 0.2, scale: 1.06, z: 25, ease: 'none' };
					} else {
						fromS = {
							x: side * symDist * 0.42 * symDir * rowFlip,
							rotationY: -side * 18 * symDir * rowFlip,
							scale: 0.92,
							transformPerspective: 950
						};
						toS = {
							x: -side * symDist * 0.1 * symDir * rowFlip,
							rotationY: side * 8 * symDir * rowFlip,
							scale: 0.98,
							ease: 'none'
						};
					}

					if (cfg.fadeWithScroll) {
						fromS.opacity = 0.25;
						toS.opacity = 1;
					}

					var tweenS = gsap.fromTo(
						card,
						fromS,
						Object.assign({}, toS, {
							scrollTrigger: {
								trigger: grid,
								scroller: scroller,
								start: 'top 95%',
								end: 'bottom 5%',
								scrub: scrubVal,
								invalidateOnRefresh: true
							}
						})
					);
					if (tweenS && tweenS.scrollTrigger) {
						previewTriggers.push(tweenS.scrollTrigger);
					}
				});
			}
		} else if (cfg.mode === 'u-shaped-gallery') {
			grid.classList.add('is-u-gallery');
			var u = cfg.uRoom;
			grid.style.setProperty('--gsap-u-perspective', u.perspective + 'px');
			grid.style.setProperty('--gsap-u-left-wall-rot', u.leftRotate + 'deg');
			grid.style.setProperty('--gsap-u-right-wall-rot', u.rightRotate + 'deg');

			var arch = document.createElement('div');
			arch.className = 'gsap-woo-u-architecture';
			arch.innerHTML =
				'<div class="gsap-woo-u-wall gsap-woo-u-wall--left"></div>' +
				'<div class="gsap-woo-u-wall gsap-woo-u-wall--center"></div>' +
				'<div class="gsap-woo-u-wall gsap-woo-u-wall--right"></div>' +
				'<div class="gsap-woo-u-floor"></div>';
			grid.insertBefore(arch, grid.firstChild);

			var uTotal = cards.length;
			var uCycle = Math.max(6, uTotal);
			var uDir = cfg.direction === 'rtl' ? -1 : 1;
			var uState = { pos: 0 };

			function getPreviewSlots() {
				var fit = Math.min(0.42, Math.max(0.28, (grid.clientWidth || 380) / 1160));
				var mainW = 200 * u.centerScale * fit;
				var mainH = 285 * u.centerScale * fit;
				var sideW = 136 * u.centerScale * fit;
				var sideH = 195 * u.centerScale * fit;
				var tGap = mainW / 2 + (isNaN(u.centerGap) ? 26 : u.centerGap) * fit + sideW / 2;

				var lX = u.leftX * fit;
				var lY = u.leftY * fit;
				var lW = u.leftW * fit;
				var lH = u.leftH * fit;
				var rX = u.rightX * fit;
				var rY = u.rightY * fit;
				var rW = u.rightW * fit;
				var rH = u.rightH * fit;
				var sideZ = 105 * fit;

				return {
					'-1': { x: -(lX + 180 * fit), y: lY, z: -90 * fit, w: lW * 0.8, h: lH * 0.8, rotY: u.leftRotate + 16, opacity: 0 },
					'0': { x: -lX, y: lY, z: sideZ, w: lW, h: lH, rotY: u.leftRotate, opacity: 1 },
					'1': { x: -tGap, y: 0, z: 0, w: sideW, h: sideH, rotY: 0, opacity: 1 },
					'2': { x: 0, y: 0, z: 14 * fit, w: mainW, h: mainH, rotY: 0, opacity: 1 },
					'3': { x: tGap, y: 0, z: 0, w: sideW, h: sideH, rotY: 0, opacity: 1 },
					'4': { x: rX, y: rY, z: sideZ, w: rW, h: rH, rotY: u.rightRotate, opacity: 1 },
					'5': { x: rX + 180 * fit, y: rY, z: -90 * fit, w: rW * 0.8, h: rH * 0.8, rotY: u.rightRotate - 16, opacity: 0 }
				};
			}

			function interpPreviewSlot(slotPos, slots) {
				var keys = [-1, 0, 1, 2, 3, 4, 5];
				var c = Math.max(-1, Math.min(5, slotPos));
				var low = 0;
				for (var k = 0; k < keys.length - 1; k++) {
					if (c >= keys[k] && c <= keys[k + 1]) {
						low = k;
						break;
					}
				}
				var a = slots[keys[low]];
				var b = slots[keys[low + 1]];
				var t = c - keys[low];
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

			function renderPreviewRoom() {
				var slots = getPreviewSlots();
				for (var i = 0; i < uTotal; i++) {
					var raw = (((i - uState.pos) % uCycle) + uCycle) % uCycle;
					var sPos = raw >= uCycle - 1 ? raw - uCycle : raw;
					var card = cards[i];

					if (sPos <= -1 || sPos >= 5) {
						gsap.set(card, { xPercent: -50, yPercent: -50, opacity: 0, zIndex: 1 });
						continue;
					}
					var p = interpPreviewSlot(sPos, slots);
					gsap.set(card, {
						xPercent: -50,
						yPercent: -50,
						x: p.x,
						y: p.y,
						z: p.z,
						width: p.w,
						height: p.h,
						rotationY: p.rotY,
						opacity: p.opacity,
						zIndex: Math.round(30 - Math.abs(sPos - 2) * 5),
						transformPerspective: u.perspective
					});
				}
			}

			renderPreviewRoom();

			var stU = ScrollTrigger.create({
				trigger: grid,
				scroller: scroller,
				start: 'top 95%',
				end: 'bottom 5%',
				scrub: scrubVal,
				invalidateOnRefresh: true,
				onUpdate: function (self) {
					uState.pos = (self.progress - 0.5) * 3 * uDir;
					renderPreviewRoom();
				}
			});
			previewTriggers.push(stU);

			previewWheelHandler = function (e) {
				var delta = Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : e.deltaY;
				if (!delta) {
					return;
				}
				e.preventDefault();
				var step = (delta > 0 ? 1 : -1) * Math.min(0.45, Math.abs(delta) * 0.005) * uDir;
				gsap.to(uState, {
					pos: uState.pos + step,
					duration: Math.max(0.3, cfg.scrub || 0.45),
					ease: 'power3.out',
					overwrite: 'auto',
					onUpdate: renderPreviewRoom
				});
			};
			scroller.addEventListener('wheel', previewWheelHandler, { passive: false });
		} else if (cfg.mode === 'batch-reveal' && cfg.preset !== 'none') {
			var fromState = { opacity: 0, y: 26 };
			if (cfg.preset === 'fade-left') {
				fromState = { opacity: 0, x: 26 };
			} else if (cfg.preset === 'fade-right') {
				fromState = { opacity: 0, x: -26 };
			} else if (cfg.preset === 'zoom-in') {
				fromState = { opacity: 0, scale: 0.88 };
			}

			gsap.set(cards, fromState);
			var batchList = ScrollTrigger.batch(cards, {
				scroller: scroller,
				start: 'top 90%',
				onEnter: function (batch) {
					gsap.to(batch, {
						opacity: 1,
						x: 0,
						y: 0,
						scale: 1,
						duration: 0.55,
						stagger: 0.08,
						ease: 'power3.out',
						overwrite: 'auto'
					});
				},
				onLeaveBack: function (batch) {
					gsap.to(batch, Object.assign({}, fromState, { duration: 0.35, overwrite: 'auto' }));
				}
			});
			previewTriggers = previewTriggers.concat(batchList);
		}

		// Hover preview.
		cards.forEach(function (card) {
			if (card.dataset.hoverBound) {
				return;
			}
			card.dataset.hoverBound = '1';
			card.addEventListener('mouseenter', function () {
				var current = readPreviewConfig();
				if (!current.hoverEnable) {
					return;
				}
				gsap.to(card, { y: -5, duration: 0.25, ease: 'power2.out', overwrite: 'auto' });
			});
			card.addEventListener('mouseleave', function () {
				gsap.to(card, { y: 0, duration: 0.3, ease: 'power2.out', overwrite: 'auto' });
			});
		});

		ScrollTrigger.refresh();
	}

	function initPreviewControls() {
		var replayBtn = document.getElementById('gsap-preview-replay');
		var scroller = document.getElementById('gsap-preview-scroller');

		if (replayBtn && scroller) {
			replayBtn.addEventListener('click', function () {
				scroller.scrollTop = 0;
				rebuildPreview();
			});
		}

		rebuildPreview();
	}

	function initMediaPicker() {
		var selectBtn = document.getElementById('gsap-room-select-media');
		var clearBtn = document.getElementById('gsap-room-clear-media');
		var thumbsWrap = document.getElementById('gsap-room-media-thumbs');
		var idsInput = document.getElementById('room_media_ids');

		if (!selectBtn || !thumbsWrap || !idsInput || typeof window.wp === 'undefined' || !window.wp.media) {
			return;
		}

		var frame = null;

		function syncIds() {
			var ids = [];
			thumbsWrap.querySelectorAll('.gsap-media-thumb').forEach(function (node) {
				var id = node.getAttribute('data-id');
				if (id) {
					ids.push(id);
				}
			});
			idsInput.value = ids.join(',');
			var dirtyEl = document.getElementById('gsap-dirty-indicator');
			if (dirtyEl) {
				dirtyEl.textContent = 'Unsaved changes';
				dirtyEl.classList.add('is-dirty');
			}
		}

		selectBtn.addEventListener('click', function (e) {
			e.preventDefault();
			if (frame) {
				frame.open();
				return;
			}
			frame = window.wp.media({
				title: 'Select 3D Room Gallery Images',
				button: { text: 'Use Selected Images' },
				multiple: true
			});
			frame.on('select', function () {
				var selection = frame.state().get('selection');
				selection.each(function (att) {
					var data = att.toJSON();
					if (thumbsWrap.querySelector('[data-id="' + data.id + '"]')) {
						return;
					}
					var url = data.sizes && data.sizes.thumbnail ? data.sizes.thumbnail.url : data.url;
					var div = document.createElement('div');
					div.className = 'gsap-media-thumb';
					div.setAttribute('data-id', String(data.id));
					div.innerHTML =
						'<img src="' +
						url +
						'" alt="" /><button type="button" class="gsap-media-remove" title="Remove">&times;</button>';
					thumbsWrap.appendChild(div);
				});
				syncIds();
			});
			frame.open();
		});

		if (clearBtn) {
			clearBtn.addEventListener('click', function () {
				thumbsWrap.innerHTML = '';
				syncIds();
			});
		}

		thumbsWrap.addEventListener('click', function (e) {
			var btn = e.target.closest('.gsap-media-remove');
			if (!btn) {
				return;
			}
			var item = btn.closest('.gsap-media-thumb');
			if (item && item.parentNode) {
				item.parentNode.removeChild(item);
				syncIds();
			}
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		initTabs();
		initInputsAndDirtyState();
		initMediaPicker();
		initPreviewControls();
	});
})(window, document);
