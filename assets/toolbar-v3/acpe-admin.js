jQuery(function ($) {
	'use strict';

	const preview = document.querySelector('#acpe-preview .acpe-toolbar');
	const mode = document.getElementById('acpe-display-mode');
	const showBorders = document.getElementById('acpe-show-borders');
	const foreground = document.getElementById('acpe-text-color');
	const background = document.getElementById('acpe-menu-bg');
	const warning = document.querySelector('[data-acpe-low-contrast]');
	const providers = Array.from(document.getElementsByName('acpe_providers[]'));
	if (!preview || !mode || !showBorders || !foreground || !background) return;

	function hexColor(input, fallback) {
		const value = input.value.trim();
		return /^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i.test(value) ? value : fallback;
	}

	function luminance(color) {
		let hex = color.slice(1);
		if (hex.length === 3) hex = [...hex].map(digit => digit + digit).join('');

		const channels = hex.match(/../g).map(pair => {
			const value = parseInt(pair, 16) / 255;
			return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
		});
		return (0.2126 * channels[0]) + (0.7152 * channels[1]) + (0.0722 * channels[2]);
	}

	function contrast(first, second) {
		const a = luminance(first);
		const b = luminance(second);
		return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
	}

	function refresh() {
		const textColor = hexColor(foreground, '#000000');
		const menuColor = hexColor(background, '#ffffff');
		const selected = providers.filter(provider => provider.checked).map(provider => provider.value);

		preview.classList.remove('acpe-mode-both', 'acpe-mode-icons', 'acpe-mode-labels');
		preview.classList.add('acpe-mode-' + mode.value);
		preview.classList.toggle('acpe-borderless', !showBorders.checked);
		preview.style.setProperty('--acpe-text', textColor);
		preview.style.setProperty('--acpe-menu-bg', menuColor);
		preview.querySelector('.acpe-email').hidden = selected.length === 0;
		for (const option of preview.querySelectorAll('[data-acpe-provider]')) {
			option.hidden = !selected.includes(option.dataset.acpeProvider);
		}

		const lowContrast = contrast(textColor, '#ffffff') < 4.5
			|| (selected.length > 0 && contrast(textColor, menuColor) < 4.5);
		warning.hidden = !lowContrast;
	}

	$('.acpe-color-field').wpColorPicker({
		change: () => window.requestAnimationFrame(refresh),
		clear: () => window.requestAnimationFrame(refresh)
	});

	for (const control of [mode, showBorders, foreground, background, ...providers]) {
		control.addEventListener('input', refresh);
		control.addEventListener('change', refresh);
	}
	refresh();
});
