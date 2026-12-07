(() => {
	'use strict';

	const initialized = new WeakSet();

	function initialize(carousel, editorMode) {
		if (initialized.has(carousel)) return;
		initialized.add(carousel);

		const slides = Array.from(carousel.querySelectorAll('.ccel-slide'));
		const navigation = carousel.querySelector('.ccel-nav');
		if (slides.length < 2 || !navigation) return;

		const dots = Array.from(navigation.querySelectorAll('[data-ccel-to]'));
		const toggle = navigation.querySelector('[data-ccel-toggle]');
		const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
		const delay = Number(carousel.dataset.delay);
		let index = 0;
		let timer;
		let paused = editorMode || motion.matches;
		let pointerInside = false;
		let manuallyResumed = false;

		function schedule() {
			window.clearTimeout(timer);
			const active = document.activeElement;
			const focusInside = carousel.contains(active);
			const usingPlayButton = manuallyResumed && active === toggle;
			if (!delay || paused || document.hidden || !carousel.isConnected ||
				((pointerInside || focusInside) && !usingPlayButton)) return;
			timer = window.setTimeout(() => {
				if (carousel.isConnected) show(index + 1);
			}, delay);
		}

		function updateDots() {
			dots.forEach((dot, dotIndex) => {
				dot.setAttribute('aria-current', String(dotIndex === index));
			});
		}

		function show(next) {
			next = (next + slides.length) % slides.length;
			if (next !== index) {
				slides[index].hidden = true;
				slides[index].classList.remove('ccel-entering');
				index = next;
				slides[index].hidden = false;
				slides[index].classList.add('ccel-entering');
				updateDots();
				tickCountdowns();
			}
			schedule();
		}

		function updateToggle() {
			if (toggle) toggle.textContent = paused ? 'Play' : 'Pause';
		}

		navigation.addEventListener('click', (event) => {
			const button = event.target.closest('button');
			if (!button) return;
			if (button === toggle) {
				paused = !paused;
				manuallyResumed = !paused;
				updateToggle();
				schedule();
			} else if ('ccelStep' in button.dataset) {
				show(index + Number(button.dataset.ccelStep));
			} else if ('ccelTo' in button.dataset) {
				show(Number(button.dataset.ccelTo));
			}
		});
		if (delay) {
			carousel.addEventListener('mouseenter', () => {
				pointerInside = true;
				schedule();
			});
			carousel.addEventListener('mouseleave', () => {
				pointerInside = false;
				schedule();
			});
			carousel.addEventListener('focusin', schedule);
			carousel.addEventListener('focusout', () => window.setTimeout(schedule, 0));
		}

		updateToggle();
		updateDots();
		navigation.hidden = false;
		schedule();

		return {
			schedule,
			reduceMotion() {
				if (motion.matches) {
					paused = true;
					updateToggle();
					schedule();
				}
			},
		};
	}

	const countdowns = new Map();
	let countdownTimer;

	function renderDigits(container, value) {
		const digits = String(value).padStart(2, '0');
		while (container.children.length > digits.length) {
			container.lastElementChild.remove();
		}
		for (let index = 0; index < digits.length; index++) {
			const existing = container.children[index];
			if (existing?.textContent === digits[index]) continue;
			const digit = document.createElement('span');
			digit.className = 'ccel-digit';
			digit.textContent = digits[index];
			if (existing) {
				digit.classList.add('ccel-digit-changing');
				existing.replaceWith(digit);
			} else {
				container.append(digit);
			}
		}
	}

	function tickCountdowns() {
		const now = Date.now();
		countdowns.forEach(({deadline, face, slots}, display) => {
			if (!display.isConnected || deadline <= now) {
				display.classList.remove('ccel-countdown-active');
				face.hidden = true;
				countdowns.delete(display);
				return;
			}
			if (display.closest('[hidden]')) return;

			const seconds = Math.ceil((deadline - now) / 1000);
			const values = [
				Math.floor(seconds / 86400),
				Math.floor(seconds / 3600) % 24,
				Math.floor(seconds / 60) % 60,
				seconds % 60,
			];
			slots.forEach((slot, index) => renderDigits(slot, values[index]));
			face.hidden = false;
			display.classList.add('ccel-countdown-active');
		});
		if (!countdowns.size && countdownTimer !== undefined) {
			window.clearInterval(countdownTimer);
			countdownTimer = undefined;
		}
	}

	function startCountdowns(scope) {
		scope.querySelectorAll('[data-ccel-deadline]').forEach((display) => {
			if (countdowns.has(display)) return;
			const deadline = Number(display.dataset.ccelDeadline) * 1000;
			const face = display.querySelector('.ccel-countdown');
			const slots = Array.from(face.querySelectorAll('.ccel-digits'));
			if (Number.isFinite(deadline) && deadline > Date.now()) {
				countdowns.set(display, {deadline, face, slots});
			}
		});
		tickCountdowns();
		if (countdowns.size && countdownTimer === undefined) {
			countdownTimer = window.setInterval(tickCountdowns, 250);
		}
	}

	const autoplay = new Map();
	const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

	function updateAutoplay(action) {
		autoplay.forEach((controller, carousel) => {
			if (carousel.isConnected) controller[action]();
			else autoplay.delete(carousel);
		});
	}

	const timedBadges = new Map();
	let badgeTimer;

	function updateBadges() {
		window.clearTimeout(badgeTimer);
		const now = Date.now();
		let nextUpdate = Infinity;

		timedBadges.forEach(({start, ending, end, labels}, badge) => {
			if (!badge.isConnected) {
				timedBadges.delete(badge);
				return;
			}
			const state = now < start || now >= end ? '' : now >= ending ? 'ending' : 'live';
			labels.forEach((label) => {
				label.hidden = label.dataset.ccelBadgeState !== state;
			});
			const next = Math.min(...[start, ending, end].filter(time => time > now));
			if (!Number.isFinite(next)) timedBadges.delete(badge);
			else nextUpdate = Math.min(nextUpdate, next);
		});

		if (Number.isFinite(nextUpdate)) {
			badgeTimer = window.setTimeout(updateBadges, Math.min(nextUpdate - now, 2147483647));
		}
	}

	function startBadges(scope) {
		scope.querySelectorAll('.ccel-badges[data-ccel-badge-end]').forEach((badge) => {
			timedBadges.set(badge, {
				start: badge.dataset.ccelBadgeStart ? Number(badge.dataset.ccelBadgeStart) * 1000 : -Infinity,
				ending: badge.dataset.ccelBadgeEnding ? Number(badge.dataset.ccelBadgeEnding) * 1000 : Infinity,
				end: badge.dataset.ccelBadgeEnd ? Number(badge.dataset.ccelBadgeEnd) * 1000 : Infinity,
				labels: badge.querySelectorAll('[data-ccel-badge-state]'),
			});
		});
		updateBadges();
	}

	function start(scope) {
		startCountdowns(scope);
		startBadges(scope);
		const editorMode = !!window.elementorFrontend?.isEditMode?.();
		scope.querySelectorAll('.ccel-carousel').forEach((carousel) => {
			const controller = initialize(carousel, editorMode);
			if (controller && Number(carousel.dataset.delay)) autoplay.set(carousel, controller);
		});
	}

	document.addEventListener('visibilitychange', () => {
		updateAutoplay('schedule');
		if (!document.hidden) updateBadges();
	});
	reducedMotion.addEventListener('change', () => updateAutoplay('reduceMotion'));
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', () => start(document), { once: true });
	} else {
		start(document);
	}

	function registerElementorHook() {
		window.elementorFrontend.hooks.addAction(
			'frontend/element_ready/ccel-competition-carousel.default',
			(scope) => start(scope[0])
		);
	}
	if (window.elementorFrontend?.hooks) {
		registerElementorHook();
	} else if (window.jQuery) {
		window.jQuery(window).one('elementor/frontend/init', registerElementorHook);
	}
})();
