(function () {
	'use strict';

	// عمداً منتظر ایونت «load» صفحه می‌مانیم (نه DOMContentLoaded) و کمی تأخیر
	// اضافه می‌کنیم تا محتوا و ساختار اصلی صفحه اول بیاید و ویجت استوری با
	// یک فاصله‌ی کوچک و نرم بعد از آن ظاهر شود؛ نه هم‌زمان با بقیه‌ی صفحه.
	var PLS_REVEAL_DELAY = 250; // میلی‌ثانیه

	function bootstrap() {
		document.querySelectorAll('.pls-stories').forEach(function (container) {
			try {
				initContainer(container);
			} catch (err) {
				// حتی اگر مقداردهی اولیه‌ی این نوار استوری با خطا مواجه شد، بقیه‌ی
				// نوارهای استوری صفحه (و همین نوار از نظر بصری) باید همچنان نمایان شوند.
				if (window.console && console.error) {
					console.error('Storino: initContainer failed', err);
				}
			}
			// یک فریم بعد کلاس reveal اضافه شود تا ترنزیشن opacity واقعاً اجرا شود
			requestAnimationFrame(function () {
				container.classList.add('pls-widget-ready');
			});
		});
	}

	if (document.readyState === 'complete') {
		setTimeout(bootstrap, PLS_REVEAL_DELAY);
	} else {
		window.addEventListener('load', function () {
			setTimeout(bootstrap, PLS_REVEAL_DELAY);
		});
	}

	// شبکه‌ی ایمنی: اگر به هر دلیلی (خطای جاوااسکریپت، مسدودشدن اسکریپت و ...)
	// bootstrap اجرا نشود، بعد از ۴ ثانیه ویجت را به‌صورت دستی نمایان می‌کنیم
	// تا هیچ‌وقت به‌طور نامحدود مخفی نماند.
	setTimeout(function () {
		document.querySelectorAll('.pls-stories:not(.pls-widget-ready)').forEach(function (container) {
			container.classList.add('pls-widget-ready');
		});
	}, 4000);

	function getCustomIcon(container, key) {
		var el = container.querySelector('.pls-icon-defs [data-icon="' + key + '"]');
		var html = el ? el.innerHTML.trim() : '';
		return html;
	}

	function bindRowDragScroll(container) {
		var row = container.querySelector('.pls-row');
		if (!row) return;

		// روی دستگاه‌های لمسی، اسکرول افقی به‌صورت بومی با انگشت کار می‌کند؛
		// این رفتار مخصوص ماوس فقط برای اشاره‌گرهای دقیق (دسکتاپ) فعال می‌شود.
		if (window.matchMedia && window.matchMedia('(pointer: coarse)').matches) {
			return;
		}

		var isDown = false;
		var startX = 0;
		var startScroll = 0;

		row.addEventListener('mousedown', function (e) {
			isDown = true;
			row._plsMoved = false;
			startX = e.pageX;
			startScroll = row.scrollLeft;
			row.classList.add('pls-dragging');
		});

		window.addEventListener('mousemove', function (e) {
			if (!isDown) return;
			var dx = e.pageX - startX;
			if (Math.abs(dx) > 5) row._plsMoved = true;
			row.scrollLeft = startScroll - dx;
		});

		window.addEventListener('mouseup', function () {
			if (!isDown) return;
			isDown = false;
			row.classList.remove('pls-dragging');
		});

		// چرخ ماوس عمودی هم باعث اسکرول افقی ردیف شود (رفتار رایج در نوارهای افقی دسکتاپ)
		row.addEventListener('wheel', function (e) {
			if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
				row.scrollLeft += e.deltaY;
				e.preventDefault();
			}
		}, { passive: false });
	}

	function ensureBubbleImagesLoaded(container) {
		var imgs = container.querySelectorAll('.pls-bubble-img[data-src-original]');
		imgs.forEach(function (img) {
			var real = img.getAttribute('data-src-original');
			if (!real) return;

			function reveal() {
				img.classList.add('pls-loaded');
			}

			function fix() {
				if (img.src !== real || !img.naturalWidth) {
					img.src = real;
				}
				if (img.complete && img.naturalWidth) {
					reveal();
				}
			}

			if (img.complete && img.naturalWidth) {
				reveal();
			} else if (img.complete) {
				fix();
			} else {
				img.addEventListener('load', reveal, { once: true });
				img.addEventListener('load', fix, { once: true });
				img.addEventListener('error', fix, { once: true });
			}
			// یک بار دیگر با کمی تأخیر چک می‌کنیم، برای مواردی که افزونه‌ی کش/لیزی‌لود
			// با تأخیر (بعد از رندر اولیه) src را دوباره بازنویسی می‌کند
			setTimeout(fix, 1200);
		});
	}

	function initContainer(container) {
		ensureBubbleImagesLoaded(container);

		bindRowDragScroll(container);

		var storyIds = (container.dataset.storyIds || '').split(',').filter(Boolean).map(Number);
		var options  = {
			loadMode:   container.dataset.loadMode || 'lazy',
			autoplay:   parseInt(container.dataset.autoplay, 10) || 5,
			videoMuted: container.dataset.videoMuted !== '0',
			showArrows: container.dataset.showArrows !== '0',
			holdPause:  container.dataset.holdPause !== '0',
			bottomBar:  container.dataset.bottomBar !== '0',
			container:  container,
			icons: {
				prev:   getCustomIcon(container, 'prev'),
				next:   getCustomIcon(container, 'next'),
				close:  getCustomIcon(container, 'close'),
				mute:   getCustomIcon(container, 'mute'),
				unmute: getCustomIcon(container, 'unmute'),
			},
		};

		container.querySelectorAll('.pls-bubble').forEach(function (bubble) {
			bubble.addEventListener('click', function () {
				var row = container.querySelector('.pls-row');
				if (row && row._plsMoved) { return; } // این کلیک در واقع پایان یک درگ بود، استوری باز نشود
				var id = parseInt(bubble.dataset.storyId, 10);
				openViewer(container, storyIds, id, options);
			});
			bubble.addEventListener('keydown', function (e) {
				if (e.key === 'Enter' || e.key === ' ') {
					e.preventDefault();
					bubble.click();
				}
			});
		});
	}

	/* ============================================================
	   Viewer state
	   ============================================================ */
	var V = {
		container: null,
		overlay: null,
		stage: null,
		frame: null,
		options: null,
		storyIds: [],
		storyIndex: 0,
		slideIndex: 0,
		slidesCache: {},
		progress: { active: false, playing: false, isVideo: false, videoEl: null, elapsedMs: 0, durationMs: 0, lastTs: 0, rafId: null },
		holdTimer: null,
		holdEngaged: false,
		suppressClick: false,
		requestToken: 0, // برای نادیده گرفتن پاسخ AJAX دیرهنگام اگر کاربر سریع جابه‌جا شود
		lastDirection: 'next',
	};

	function openViewer(container, storyIds, startId, options) {
		V.container  = container;
		V.storyIds   = storyIds;
		V.storyIndex = Math.max(0, storyIds.indexOf(startId));
		V.slideIndex = 0;
		V.options    = options;

		buildOverlay();
		loadAndRenderStory();
		document.addEventListener('keydown', onKeydown);
	}

	function buildOverlay() {
		var ic = V.options.icons || {};
		var iconMute   = ic.mute   || '🔇';
		var iconUnmute = ic.unmute || '🔊';
		var iconClose  = ic.close  || '✕';
		var iconPrev   = ic.prev   || '\u2039';
		var iconNext   = ic.next   || '\u203A';

		var overlay = document.createElement('div');
		overlay.className = 'pls-viewer-overlay';
		overlay.innerHTML =
			'<div class="pls-viewer-frame">' +
				'<div class="pls-viewer-stage">' +
					'<div class="pls-progress"></div>' +
					'<div class="pls-viewer-head">' +
						'<span class="pls-title"></span>' +
						'<div style="display:flex;gap:8px;">' +
							'<button type="button" class="pls-viewer-mute" title="صدا">' + iconMute + '</button>' +
							'<button type="button" class="pls-viewer-close" title="بستن">' + iconClose + '</button>' +
						'</div>' +
					'</div>' +
					'<div class="pls-viewer-media"></div>' +
					'<div class="pls-viewer-scrim"></div>' +
					'<div class="pls-viewer-caption"></div>' +
					'<div class="pls-viewer-cta"></div>' +
					'<div class="pls-nav-zone prev"></div>' +
					'<div class="pls-nav-zone next"></div>' +
					'<div class="pls-timebar"' + (V.options.bottomBar ? '' : ' hidden') + '><div class="pls-timebar-track"><div class="pls-timebar-fill"></div></div></div>' +
				'</div>' +
				'<button type="button" class="pls-arrow pls-arrow-prev"' + (V.options.showArrows ? '' : ' hidden') + '>' + iconPrev + '</button>' +
				'<button type="button" class="pls-arrow pls-arrow-next"' + (V.options.showArrows ? '' : ' hidden') + '>' + iconNext + '</button>' +
			'</div>';

		// داخل کانتینر ویجت اضافه می‌شود (نه document.body) تا استایل‌های تب استایل المنتور روی آن اعمال شوند
		V.container.appendChild(overlay);
		lockBodyScroll();

		V.overlay = overlay;
		V.frame   = overlay.querySelector('.pls-viewer-frame');
		V.stage   = overlay.querySelector('.pls-viewer-stage');

		overlay.querySelector('.pls-viewer-close').addEventListener('click', closeViewer);
		overlay.addEventListener('click', function (e) {
			if (e.target === overlay) closeViewer();
		});
		overlay.querySelector('.pls-nav-zone.prev').addEventListener('click', onTapPrev);
		overlay.querySelector('.pls-nav-zone.next').addEventListener('click', onTapNext);
		overlay.querySelector('.pls-arrow-prev').addEventListener('click', function (e) { e.stopPropagation(); goPrevStorySwipe(); });
		overlay.querySelector('.pls-arrow-next').addEventListener('click', function (e) { e.stopPropagation(); goNextStorySwipe(); });
		overlay.querySelector('.pls-viewer-mute').addEventListener('click', toggleMute);

		bindGestures();

		// جلوگیری از باز شدن منوی «ذخیره تصویر/دانلود فیلم» گوشی هنگام نگه‌داشتن انگشت
		V.stage.addEventListener('contextmenu', function (e) { e.preventDefault(); });
		V.stage.addEventListener('dragstart', function (e) { e.preventDefault(); });
		V.stage.addEventListener('selectstart', function (e) { e.preventDefault(); });
	}

	function onTapPrev() { if (V.suppressClick) return; goPrevStorySwipe(); }
	function onTapNext() { if (V.suppressClick) return; goNextStorySwipe(); }

	/* ============================================================
	   حرکات لمسی: نگه‌داشتن = مکث، کشیدن افقی = سوییچ بین استوری‌ها
	   ============================================================ */
	function bindGestures() {
		var stage = V.stage;
		var startX = 0, startY = 0, dragging = false, moved = false;
		var usingTouch = false;

		function doStart(clientX, clientY, targetEl) {
			if ( targetEl && targetEl.closest && targetEl.closest('.pls-arrow, .pls-viewer-close, .pls-viewer-mute') ) return false;
			startX = clientX; startY = clientY;
			dragging = true; moved = false;
			clearTimeout(V.holdTimer);
			if (V.options.holdPause) {
				V.holdTimer = setTimeout(function () {
					if (!moved) {
						V.holdEngaged = true;
						pauseProgress();
					}
				}, 180);
			}
			return true;
		}

		function doMove(clientX, clientY) {
			if (!dragging) return;
			var dx = clientX - startX;
			var dy = clientY - startY;
			if (!moved && (Math.abs(dx) > 12 || Math.abs(dy) > 12)) {
				moved = true;
				clearTimeout(V.holdTimer);
				if (V.holdEngaged) { V.holdEngaged = false; resumeProgress(); }
			}
			if (moved && Math.abs(dx) > Math.abs(dy)) {
				var clamped = Math.max(-70, Math.min(70, dx));
				V.stage.style.transform = 'translateX(' + clamped + 'px)';
				V.stage.style.opacity = String(1 - Math.abs(clamped) / 140);
			}
		}

		function doEnd(clientX) {
			clearTimeout(V.holdTimer);
			dragging = false;

			if (V.holdEngaged) {
				V.holdEngaged = false;
				resumeProgress();
				V.suppressClick = true;
				setTimeout(function () { V.suppressClick = false; }, 60);
			}

			if (moved) {
				var dx = (clientX || 0) - startX;
				V.stage.style.transition = 'transform .18s ease, opacity .18s ease';
				V.stage.style.transform = '';
				V.stage.style.opacity = '';
				setTimeout(function () { V.stage.style.transition = ''; }, 200);

				if (Math.abs(dx) > 55) {
					V.suppressClick = true;
					setTimeout(function () { V.suppressClick = false; }, 60);
					if (dx < 0) goNextStorySwipe(); else goPrevStorySwipe();
				}
			}
		}

		function doCancel() {
			clearTimeout(V.holdTimer);
			dragging = false;
			if (V.holdEngaged) { V.holdEngaged = false; resumeProgress(); }
			V.stage.style.transition = 'transform .18s ease, opacity .18s ease';
			V.stage.style.transform = '';
			V.stage.style.opacity = '';
			setTimeout(function () { V.stage.style.transition = ''; }, 200);
		}

		/* ---- لمسی (موبایل/تبلت) — مسیر اصلی؛ مستقیماً روی touch events تا از
		   باگ‌های شناخته‌شده‌ی Pointer Events در سافاری آیفون عبور کند ---- */
		stage.addEventListener('touchstart', function (e) {
			usingTouch = true;
			var t = e.touches && e.touches[0];
			if (!t) return;
			doStart(t.clientX, t.clientY, e.target);
		}, { passive: true });

		stage.addEventListener('touchmove', function (e) {
			var t = e.touches && e.touches[0];
			if (!t) return;
			doMove(t.clientX, t.clientY);
		}, { passive: true });

		stage.addEventListener('touchend', function (e) {
			var t = e.changedTouches && e.changedTouches[0];
			doEnd(t ? t.clientX : 0);
		}, { passive: true });

		stage.addEventListener('touchcancel', doCancel, { passive: true });

		/* ---- ماوس (دسکتاپ) — فقط وقتی اصلاً لمسی استفاده نشده باشد ---- */
		stage.addEventListener('mousedown', function (e) {
			if (usingTouch) return;
			if (doStart(e.clientX, e.clientY, e.target) === false) return;

			function onMove(e2) { doMove(e2.clientX, e2.clientY); }
			function onUp(e2) {
				doEnd(e2.clientX);
				window.removeEventListener('mousemove', onMove);
				window.removeEventListener('mouseup', onUp);
			}
			window.addEventListener('mousemove', onMove);
			window.addEventListener('mouseup', onUp);
		});
	}

	function onKeydown(e) {
		if (e.key === 'Escape') closeViewer();
		if (e.key === 'ArrowRight') goPrevStorySwipe();
		if (e.key === 'ArrowLeft') goNextStorySwipe();
	}

	function closeViewer() {
		stopProgress();
		document.removeEventListener('keydown', onKeydown);
		if (V.overlay) {
			V.overlay.remove();
			V.overlay = null;
		}
		unlockBodyScroll();
	}

	/* ============================================================
	   قفل اسکرول پس‌زمینه — روش امن برای سافاری آیفون
	   صرفاً overflow:hidden روی body در iOS Safari مانع از رابرباند/اسکرول
	   پس‌زمینه نمی‌شود؛ روش مطمئن، ثابت‌کردن body با position:fixed و بازگرداندن
	   موقعیت اسکرول قبلی هنگام بستن است.
	   ============================================================ */
	var savedScrollY = 0;

	function lockBodyScroll() {
		savedScrollY = window.scrollY || window.pageYOffset || 0;
		document.body.style.position = 'fixed';
		document.body.style.top = '-' + savedScrollY + 'px';
		document.body.style.left = '0';
		document.body.style.right = '0';
		document.body.style.width = '100%';
		document.body.style.overflow = 'hidden';
	}

	function unlockBodyScroll() {
		document.body.style.position = '';
		document.body.style.top = '';
		document.body.style.left = '';
		document.body.style.right = '';
		document.body.style.width = '';
		document.body.style.overflow = '';
		window.scrollTo(0, savedScrollY);
	}

	function currentStoryId() { return V.storyIds[V.storyIndex]; }

	/* پاک کردن کامل صحنه قبل از رفتن به استوری بعدی/قبلی — تا محتوای استوری قبلی
	   هیچ‌وقت همزمان با پیام «در حال بارگذاری» یا محتوای استوری جدید دیده نشود */
	function clearStageVisuals() {
		stopProgress();
		var media = V.stage.querySelector('.pls-viewer-media');
		media.innerHTML = '';
		V.stage.querySelector('.pls-viewer-caption').textContent = '';
		V.stage.querySelector('.pls-viewer-cta').innerHTML = '';
		V.stage.querySelector('.pls-title').textContent = '';
		renderProgressBars(0);
	}

	function loadAndRenderStory() {
		var id = currentStoryId();
		if (!id) { closeViewer(); return; }

		clearStageVisuals();

		var token = ++V.requestToken;

		if (V.slidesCache[id]) {
			renderProgressBars(V.slidesCache[id].length);
			renderSlide();
			return;
		}

		if (V.options.loadMode === 'eager') {
			var bubble = V.container.querySelector('.pls-bubble[data-story-id="' + id + '"]');
			var scriptTag = bubble ? bubble.querySelector('.pls-slides-data') : null;
			var slides = [];
			try { slides = scriptTag ? JSON.parse(scriptTag.textContent) : []; } catch (e) { slides = []; }
			V.slidesCache[id] = slides;
			renderProgressBars(slides.length);
			renderSlide();
		} else {
			showLoading(true);
			var body = new URLSearchParams();
			body.append('action', 'pls_get_story');
			body.append('nonce', PLS_DATA.nonce);
			body.append('story_id', id);

			fetch(PLS_DATA.ajax_url, { method: 'POST', body: body })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (token !== V.requestToken) return; // کاربر قبل از رسیدن پاسخ، جای دیگری رفته
					showLoading(false);
					var slides = (res && res.success) ? res.data.slides : [];
					V.slidesCache[id] = slides;
					renderProgressBars(slides.length);
					renderSlide();
				})
				.catch(function () {
					if (token !== V.requestToken) return;
					showLoading(false);
					V.slidesCache[id] = [];
					renderProgressBars(0);
				});
		}
	}

	function showLoading(state) {
		var media = V.stage.querySelector('.pls-viewer-media');
		var existing = media.querySelector('.pls-viewer-loading');
		if (state && !existing) {
			var d = document.createElement('div');
			d.className = 'pls-viewer-loading';
			d.textContent = 'در حال بارگذاری...';
			media.appendChild(d);
		} else if (!state && existing) {
			existing.remove();
		}
	}

	function renderProgressBars(count) {
		var bar = V.stage.querySelector('.pls-progress');
		bar.innerHTML = '';
		for (var i = 0; i < count; i++) {
			var seg = document.createElement('div');
			seg.className = 'pls-progress-seg';
			seg.innerHTML = '<div class="pls-progress-fill"></div>';
			bar.appendChild(seg);
		}
	}

	/* ============================================================
	   موتور پیشرفت (rAF-based)
	   ============================================================ */
	function stopProgress() {
		V.progress.active = false;
		if (V.progress.rafId) cancelAnimationFrame(V.progress.rafId);
		V.progress.rafId = null;
	}

	function pauseProgress() {
		if (!V.progress.active) return;
		V.progress.playing = false;
		if (V.progress.isVideo && V.progress.videoEl) V.progress.videoEl.pause();
	}
	function resumeProgress() {
		if (!V.progress.active) return;
		V.progress.playing = true;
		V.progress.lastTs = performance.now();
		if (V.progress.isVideo && V.progress.videoEl) V.progress.videoEl.play().catch(function () {});
	}

	function startProgress(durationSeconds, isVideo, videoEl) {
		stopProgress();
		V.progress = {
			active: true, playing: true, isVideo: !!isVideo, videoEl: videoEl || null,
			elapsedMs: 0, durationMs: durationSeconds * 1000, lastTs: performance.now(), rafId: null,
		};
		tick();
	}

	function tick() {
		if (!V.progress.active) return;
		var now = performance.now();
		var pct;

		if (V.progress.isVideo && V.progress.videoEl) {
			var vd = V.progress.videoEl.duration;
			pct = (vd && !isNaN(vd) && vd > 0) ? (V.progress.videoEl.currentTime / vd) * 100 : 0;
			if (V.progress.videoEl.ended) { stopProgress(); goNextStorySwipe(); return; }
		} else {
			if (V.progress.playing) V.progress.elapsedMs += now - V.progress.lastTs;
			V.progress.lastTs = now;
			pct = Math.min(100, (V.progress.elapsedMs / V.progress.durationMs) * 100);
			if (pct >= 100) { stopProgress(); goNextStorySwipe(); return; }
		}

		setFillPct(pct);
		V.progress.rafId = requestAnimationFrame(tick);
	}

	function setFillPct(pct) {
		var segs = V.stage.querySelectorAll('.pls-progress-seg');
		var seg = segs[V.slideIndex];
		if (seg) seg.querySelector('.pls-progress-fill').style.width = pct + '%';
		var tbFill = V.stage.querySelector('.pls-timebar-fill');
		if (tbFill) tbFill.style.width = pct + '%';
	}

	function markProgress() {
		var segs = V.stage.querySelectorAll('.pls-progress-seg');
		segs.forEach(function (seg, i) {
			seg.classList.remove('done');
			var fill = seg.querySelector('.pls-progress-fill');
			if (i < V.slideIndex) { seg.classList.add('done'); fill.style.width = '100%'; }
			else { fill.style.width = '0%'; }
		});
	}

	/* ============================================================
	   رندر اسلاید
	   ============================================================ */
	function renderSlide() {
		stopProgress();
		var id = currentStoryId();
		var slides = V.slidesCache[id] || [];

		if (!slides.length || V.slideIndex >= slides.length) { goNextStory(); return; }
		if (V.slideIndex < 0) { goPrevStory(true); return; }

		var slide = slides[V.slideIndex];
		var media = V.stage.querySelector('.pls-viewer-media');
		media.innerHTML = '';
		media.classList.remove('pls-anim-next', 'pls-anim-prev');
		void media.offsetWidth; // reflow تا انیمیشن دوباره اجرا شود
		media.classList.add(V.lastDirection === 'prev' ? 'pls-anim-prev' : 'pls-anim-next');

		var titleBubble = V.container.querySelector('.pls-bubble[data-story-id="' + id + '"] .pls-bubble-title');
		V.stage.querySelector('.pls-title').textContent = titleBubble ? titleBubble.textContent : '';

		var caption = V.stage.querySelector('.pls-viewer-caption');
		caption.textContent = slide.caption || '';
		caption.style.display = slide.caption ? 'block' : 'none';

		var ctaWrap = V.stage.querySelector('.pls-viewer-cta');
		ctaWrap.innerHTML = '';
		if (slide.link) {
			var a = document.createElement('a');
			a.href = slide.link;
			a.target = '_blank';
			a.rel = 'noopener';
			a.innerHTML = '<span class="pls-cta-icon">↗</span><span>' + escapeHtml(slide.link_text || 'مشاهده') + '</span>';
			ctaWrap.appendChild(a);
		}

		markProgress();
		updateArrowVisibility();

		if (slide.type === 'video') {
			var video = document.createElement('video');
			video.src = slide.src;
			if (slide.poster) video.poster = slide.poster;
			video.muted = V.options.videoMuted;
			video.playsInline = true;
			video.autoplay = true;
			video.controls = false;
			video.draggable = false;
			video.setAttribute('controlsList', 'nodownload noremoteplayback');
			video.setAttribute('disablePictureInPicture', '');
			media.appendChild(video);

			updateMuteIcon();

			video.addEventListener('loadedmetadata', function () {
				startProgress(video.duration || 6, true, video);
			});
			video.play().catch(function () {});
		} else {
			var img = document.createElement('img');
			img.src = slide.src;
			img.draggable = false;
			media.appendChild(img);
			startProgress(V.options.autoplay || 5, false, null);
		}
	}

	function escapeHtml(str) {
		var d = document.createElement('div');
		d.textContent = str;
		return d.innerHTML;
	}

	function updateArrowVisibility() {
		var prevBtn = V.overlay.querySelector('.pls-arrow-prev');
		var nextBtn = V.overlay.querySelector('.pls-arrow-next');
		if (!V.options.showArrows) return;
		var atVeryStart = (V.storyIndex === 0 && V.slideIndex === 0);
		var isLastStory = (V.storyIndex === V.storyIds.length - 1);
		var slides = V.slidesCache[currentStoryId()] || [];
		var atVeryEnd = isLastStory && (V.slideIndex === slides.length - 1);
		prevBtn.classList.toggle('is-disabled', atVeryStart);
		nextBtn.classList.toggle('is-disabled', atVeryEnd);
	}

	/* سوییچ بین استوری‌ها: همیشه اول کاملاً صحنه را پاک می‌کند (loadAndRenderStory
	   خودش clearStageVisuals صدا می‌زند) تا محتوای استوری قبلی هیچ‌وقت باقی نماند */
	function goNextStorySwipe() { V.lastDirection = 'next'; goNextSlide(); }
	function goPrevStorySwipe() { V.lastDirection = 'prev'; goPrevSlide(); }

	function goNextSlide() { V.slideIndex++; renderSlide(); }
	function goPrevSlide() {
		V.slideIndex--;
		if (V.slideIndex < 0) goPrevStory(true);
		else renderSlide();
	}
	function goNextStory() {
		V.storyIndex++;
		V.slideIndex = 0;
		if (V.storyIndex >= V.storyIds.length) closeViewer();
		else loadAndRenderStory();
	}
	function goPrevStory(jumpToLastSlide) {
		V.storyIndex--;
		if (V.storyIndex < 0) { closeViewer(); return; }
		var id = currentStoryId();
		if (V.slidesCache[id]) {
			clearStageVisuals();
			V.slideIndex = jumpToLastSlide ? V.slidesCache[id].length - 1 : 0;
			renderProgressBars(V.slidesCache[id].length);
			renderSlide();
		} else {
			V.slideIndex = 0;
			loadAndRenderStory();
		}
	}

	function toggleMute() {
		var video = V.stage.querySelector('video');
		V.options.videoMuted = !V.options.videoMuted;
		if (video) video.muted = V.options.videoMuted;
		updateMuteIcon();
	}
	function updateMuteIcon() {
		var btn = V.stage.querySelector('.pls-viewer-mute');
		var video = V.stage.querySelector('video');
		if (!btn) return;
		if (!video) { btn.style.display = 'none'; return; }
		btn.style.display = 'flex';
		var ic = (V.options && V.options.icons) || {};
		var customMuted   = ic.mute   || '🔇';
		var customUnmuted = ic.unmute || '🔊';
		btn.innerHTML = V.options.videoMuted ? customMuted : customUnmuted;
	}
})();
