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

	const autoplay = new Map();
	const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

	function updateAutoplay(action) {
		autoplay.forEach((controller, carousel) => {
			if (carousel.isConnected) controller[action]();
			else autoplay.delete(carousel);
		});
	}

	function start(scope) {
		const editorMode = !!window.elementorFrontend?.isEditMode?.();
		scope.querySelectorAll('.ccel-carousel').forEach((carousel) => {
			const controller = initialize(carousel, editorMode);
			if (controller && Number(carousel.dataset.delay)) autoplay.set(carousel, controller);
		});
	}

	document.addEventListener('visibilitychange', () => updateAutoplay('schedule'));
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
