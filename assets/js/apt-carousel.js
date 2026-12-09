/*
 * APT carousel: native scroll + scroll snap, with previous/next buttons,
 * one marker per slide and a polite status message.
 *
 * Looping (3+ slides) parks an end slide next to the current one with CSS
 * `order` driven by the track's --current property, instead of cloning slides.
 * Controls only start scrolling; all state is derived from where scrolling
 * settles. With data-autoplay="ms" (the home page) it also moves by itself,
 * with a pause/play button.
 */
(function () {
	'use strict';

	function nextFrames() {
		return new Promise(function (resolve) {
			requestAnimationFrame(function () { requestAnimationFrame(resolve); });
		});
	}

	function initCarousel(root) {
		var track = root.querySelector('.apt-carousel-track');
		var slides = Array.prototype.slice.call(track.children);
		var count = slides.length;
		if (!count) {
			return;
		}
		var prevBtn = root.querySelector('[data-direction="previous"]');
		var nextBtn = root.querySelector('[data-direction="next"]');
		var status = root.querySelector('.apt-carousel-status');
		var markersNav = root.querySelector('.apt-carousel-markers');
		var loops = count >= 3;

		var current = 0;          // settled slide (original index)
		var lastAnnounced = null;
		var pending = null;       // slide a click is scrolling to
		var requestedFrom = null; // scrollLeft when that scroll was requested
		var queued = null;        // previous/next held until slides are parked again
		var userScrolled = false;
		var retried = false;      // a marker trip has already been re-aimed once
		var compensatedAt = -1e9; // time of the last instant compensating scroll
		var frame = 0;

		slides.forEach(function (slide, i) { slide.dataset.index = i; });

		if (!(window.CSS && CSS.supports('order: sibling-count()'))) {
			track.style.setProperty('--children-count', count);
		}

		// ---- markers -----------------------------------------------------
		var markers = slides.map(function (slide, i) {
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'apt-carousel-marker';
			b.setAttribute('aria-label', slide.dataset.markerName || ('Go to slide ' + (i + 1)));
			b.addEventListener('click', function () { goTo(i); });
			markersNav.appendChild(b);
			return b;
		});

		function setActiveMarker(index) {
			markers.forEach(function (m, i) {
				if (i === index) {
					m.setAttribute('aria-current', 'true');
				} else {
					m.removeAttribute('aria-current');
				}
			});
		}

		// ---- geometry (visual order, inline axis only) -------------------
		// The current slide sits at the track's start edge: no previous slide
		// peeks in, the next one shows (and fades) at the end edge.
		function trackStart() {
			return track.getBoundingClientRect().left;
		}
		function slideStart(slide) {
			return slide.getBoundingClientRect().left;
		}
		function nearestIndex() {
			var c = trackStart();
			var best = 0;
			var bestDist = Infinity;
			slides.forEach(function (s, i) {
				var d = Math.abs(slideStart(s) - c);
				if (d < bestDist) { bestDist = d; best = i; }
			});
			return best;
		}
		function visualOrder() {
			return slides.slice().sort(function (a, b) {
				return a.getBoundingClientRect().left - b.getBoundingClientRect().left;
			});
		}
		function visualNeighbour(index, step) {
			var order = visualOrder();
			var pos = order.indexOf(slides[index]);
			var target = order[pos + step];
			return target ? Number(target.dataset.index) : null;
		}
		function scrollToSlide(index) {
			requestedFrom = track.scrollLeft;
			track.scrollBy({ left: slideStart(slides[index]) - trackStart(), behavior: 'auto' });
		}

		// ---- parking (looping) ------------------------------------------
		// Change --current (or clear it) without the visible content moving:
		// measure the anchor slide, reorder, scroll back by the difference.
		function park(value, anchorIndex, lockOverflow) {
			var anchor = slides[anchorIndex];
			var before = anchor.getBoundingClientRect().left;
			track.style.scrollSnapType = 'none';
			if (lockOverflow) {
				track.style.overflowX = 'hidden';
			}
			if (value === null) {
				track.style.removeProperty('--current');
			} else {
				track.style.setProperty('--current', value);
			}
			var diff = anchor.getBoundingClientRect().left - before;
			if (diff) {
				compensatedAt = performance.now();
				track.scrollBy({ left: diff, behavior: 'instant' });
			}
			track.style.scrollSnapType = '';
			if (lockOverflow) {
				nextFrames().then(function () { track.style.overflowX = ''; });
			}
		}

		// ---- finite fallback (fewer than 3 slides) -----------------------
		function updateButtons() {
			if (loops) {
				return;
			}
			var atStart = current === 0;
			var atEnd = current === count - 1;
			if (atStart && document.activeElement === prevBtn) { nextBtn.focus(); }
			if (atEnd && document.activeElement === nextBtn) { prevBtn.focus(); }
			prevBtn.disabled = atStart;
			nextBtn.disabled = atEnd;
		}

		// ---- controls ----------------------------------------------------
		function step(direction, automatic) {
			if (!automatic) {
				userScrolled = true;
			}
			var base = pending !== null ? pending : current;
			var target = visualNeighbour(base, direction);
			if (target === null) {
				if (loops) {
					// Mid-trip with slides in DOM order: replay once parked again.
					queued = direction;
				}
				return;
			}
			pending = target;
			setActiveMarker(target);
			scrollToSlide(target);
		}

		function goTo(index) {
			userScrolled = true;
			queued = null;
			if (index === current && pending === null) {
				return;
			}
			if (loops) {
				// Put every slide back in DOM order so the trip runs in sequence.
				park(null, nearestIndex(), false);
			}
			pending = index;
			setActiveMarker(index);
			scrollToSlide(index);
		}

		prevBtn.addEventListener('click', function () { step(-1); });
		nextBtn.addEventListener('click', function () { step(1); });

		// ---- scroll tracking ----------------------------------------------
		track.addEventListener('scroll', function () {
			if (pending !== null || frame) {
				return;
			}
			frame = requestAnimationFrame(function () {
				frame = 0;
				setActiveMarker(nearestIndex());
			});
		}, { passive: true });

		['pointerdown', 'wheel', 'touchstart', 'keydown'].forEach(function (type) {
			track.addEventListener(type, function () { userScrolled = true; }, { passive: true });
		});

		function settle(event) {
			// The scrollend of an instant compensating scroll lands within a frame
			// or two. Acting on it could cancel the scroll that started right
			// after it, and parking already left the state correct.
			if (event && event.type === 'scrollend' && performance.now() - compensatedAt < 100) {
				return;
			}
			var index = nearestIndex();
			// A settle at the spot a new scroll was just requested from belongs to
			// an earlier scroll; the requested one has not moved yet.
			if (pending !== null && index !== pending && requestedFrom !== null && Math.abs(track.scrollLeft - requestedFrom) < 1) {
				return;
			}
			// A marker trip runs with slides in DOM order, where an end slide can't
			// be centred. Park around where we stopped, then finish the trip once.
			var retarget = (loops && pending !== null && index !== pending && !retried) ? pending : null;
			pending = null;
			requestedFrom = null;
			current = index;
			if (retarget !== null) {
				retried = true;
				park(index, index, false);
				pending = retarget;
				setActiveMarker(retarget);
				scrollToSlide(retarget);
				return;
			}
			retried = false;
			setActiveMarker(index);
			if (userScrolled && index !== lastAnnounced) {
				status.textContent = 'Slide ' + (index + 1) + ' of ' + count;
			}
			lastAnnounced = index;
			userScrolled = false;

			if (loops) {
				var replay = queued;
				var wanted = String(index);
				if (track.style.getPropertyValue('--current') !== wanted) {
					park(index, index, replay === null);
				}
				if (replay !== null) {
					queued = null;
					step(replay);
				}
			}
			updateButtons();
		}

		if ('onscrollend' in window) {
			track.addEventListener('scrollend', settle);
		} else {
			var timer = 0;
			track.addEventListener('scroll', function () {
				clearTimeout(timer);
				timer = setTimeout(function () { settle(null); }, 120);
			}, { passive: true });
		}

		// ---- initial state (silent) ---------------------------------------
		current = loops ? 0 : nearestIndex();
		lastAnnounced = current;
		setActiveMarker(current);
		if (loops) {
			// Park the last slide before the first, then put the first slide at
			// the start edge.
			park(0, 0, false);
			track.scrollBy({ left: slideStart(slides[0]) - trackStart(), behavior: 'instant' });
			// A scroll made while the page is still being laid out can be dropped:
			// re-apply the start position on the next frame and after load,
			// unless the visitor has already moved the carousel.
			var moved = false;
			track.addEventListener('pointerdown', function () { moved = true; }, { once: true });
			var align = function () {
				if (moved || current !== 0) {
					return;
				}
				var d = slideStart(slides[0]) - trackStart();
				if (Math.abs(d) > 1) {
					track.style.scrollSnapType = 'none';
					track.scrollLeft += d;
					track.style.scrollSnapType = '';
				}
			};
			requestAnimationFrame(function () { requestAnimationFrame(align); });
			window.addEventListener('load', align, { once: true });
		}
		updateButtons();

		// ---- automatic rotation (data-autoplay="ms") ------------------------
		// Moves on by itself; waits while the pointer or keyboard focus is on
		// it or the tab is hidden; stops for good once the visitor moves it
		// (arrows, markers, swipe). The pause/play button can stop or restart it
		// (WCAG 2.2.2). Off from the start when reduced motion is asked for.
		var every = parseInt(root.getAttribute('data-autoplay'), 10) || 0;
		var toggle = root.querySelector('.apt-carousel-pause');
		if (every && count > 1 && toggle) {
			markersNav.appendChild(toggle); // sits at the end of the dots row
			var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
			var playing = !reduce;
			var held = false; // pointer or focus inside
			var timer = 0;
			var label = toggle.querySelector('.screen-reader-text');
			var render = function () {
				toggle.classList.toggle('is-paused', !playing);
				if (label) {
					label.textContent = playing ? 'Pause the slides' : 'Play the slides';
				}
			};
			var schedule = function () {
				clearTimeout(timer);
				if (playing) {
					timer = setTimeout(function () {
						if (playing && !held && !document.hidden && pending === null) {
							step(1, true);
						}
						schedule();
					}, every);
				}
			};
			var stop = function () {
				if (playing) {
					playing = false;
					clearTimeout(timer);
					render();
				}
			};
			toggle.addEventListener('click', function () {
				playing = !playing;
				render();
				schedule();
			});
			[prevBtn, nextBtn].concat(markers).forEach(function (b) { b.addEventListener('click', stop); });
			['pointerdown', 'wheel', 'touchstart'].forEach(function (type) {
				track.addEventListener(type, stop, { passive: true });
			});
			track.addEventListener('keydown', stop);
			root.addEventListener('pointerenter', function () { held = true; });
			root.addEventListener('pointerleave', function () { held = false; });
			root.addEventListener('focusin', function (e) { held = e.target !== toggle; });
			root.addEventListener('focusout', function () { held = false; });
			render();
			schedule();
		} else if (toggle) {
			toggle.hidden = true;
		}
	}

	document.querySelectorAll('.apt-carousel').forEach(initCarousel);
})();
