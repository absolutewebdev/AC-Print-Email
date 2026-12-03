(() => {
	'use strict';

	const messages = window.acpeMessages;
	let openDisclosure = null;
	let printExclusions = [];

	function closeDisclosure(restoreFocus = false) {
		if (!openDisclosure) return;

		const { button, panel } = openDisclosure;
		openDisclosure = null;
		button.setAttribute('aria-expanded', 'false');
		if (restoreFocus) button.focus();
		panel.hidden = true;
		panel.querySelector('.acpe-copy-field').hidden = true;
	}

	function toggleDisclosure(button) {
		const wasOpen = openDisclosure?.button === button;
		closeDisclosure();
		if (wasOpen) return;

		const panel = document.getElementById(button.getAttribute('aria-controls'));
		if (!panel) return;

		panel.hidden = false;
		button.setAttribute('aria-expanded', 'true');
		openDisclosure = { button, panel };
	}

	async function copyLink(button) {
		const toolbar = button.closest('.acpe-toolbar');
		const url = toolbar.dataset.acpeUrl || window.location.href;
		const status = toolbar.querySelector('.acpe-status');
		status.textContent = '';

		try {
			await navigator.clipboard.writeText(url);
			status.textContent = messages.copied;
		} catch {
			const panel = button.closest('.acpe-menu');
			if (panel.hidden) return;

			const field = panel.querySelector('.acpe-copy-field');
			field.value = url;
			field.hidden = false;
			field.focus();
			field.select();
			status.textContent = messages.manualCopy;
		}
	}

	function moveArchiveToolbar() {
		const holder = document.getElementById('acpe-archive-toolbar-holder');
		if (!holder) return;

		const toolbar = holder.querySelector('.acpe-toolbar');
		if (!toolbar) return;

		const afterHeader = document.querySelector('.bu-term-after-header');
		const header = document.querySelector('.bu-term-header');
		const main = document.querySelector('main, [role="main"], #main, #content');

		if (afterHeader) {
			afterHeader.append(toolbar);
		} else if (header) {
			header.after(toolbar);
		} else if (main) {
			main.prepend(toolbar);
		} else {
			holder.replaceWith(toolbar);
			return;
		}

		holder.remove();
	}

	function clearPrintExclusions() {
		for (const element of printExclusions) {
			element.classList.remove('acpe-print-exclude');
		}
		printExclusions = [];
	}

	function printCurrentPage(button) {
		clearPrintExclusions();

		const main = button.closest('main, [role="main"], #main, #content')
			|| document.querySelector('main, [role="main"], #main, #content');

		for (let ancestor = main; ancestor && ancestor !== document.body; ancestor = ancestor.parentElement) {
			for (const sibling of ancestor.parentElement.children) {
				if (sibling !== ancestor && !sibling.classList.contains('acpe-print-exclude')) {
					sibling.classList.add('acpe-print-exclude');
					printExclusions.push(sibling);
				}
			}
		}

		window.print();
	}

	function init() {
		document.querySelectorAll('[data-acpe-print-document]').forEach(button => {
			button.hidden = false;
			button.addEventListener('click', () => window.print());
		});

		moveArchiveToolbar();
		window.addEventListener('afterprint', clearPrintExclusions);

		document.addEventListener('click', event => {
			const target = event.target;
			if (openDisclosure && !openDisclosure.button.parentElement.contains(target)) {
				closeDisclosure();
			}

			const button = target.closest('button');
			if (!button?.closest('.acpe-toolbar[data-acpe]')) return;

			if (button.classList.contains('acpe-email-toggle')) {
				toggleDisclosure(button);
			} else if (button.classList.contains('acpe-copy')) {
				copyLink(button);
			} else if (button.classList.contains('acpe-print-current')) {
				printCurrentPage(button);
			}
		});

		document.addEventListener('focusout', event => {
			if (openDisclosure && event.relatedTarget
				&& !openDisclosure.button.parentElement.contains(event.relatedTarget)) {
				closeDisclosure();
			}
		});

		document.addEventListener('keydown', event => {
			if (event.key === 'Escape' && openDisclosure
				&& openDisclosure.button.parentElement.contains(event.target)) {
				event.preventDefault();
				closeDisclosure(true);
			}
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init, { once: true });
	} else {
		init();
	}
})();
