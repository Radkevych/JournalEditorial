/**
 * Journal Editorial theme: topic filter of the issue contents and the citation
 * panels (APA 7, BibTeX, RIS). Without this script the page still works: the
 * filter buttons stay hidden and "Cite" opens the article page.
 */
(function (d, w) {
	'use strict';

	function all(root, selector) {
		return Array.prototype.slice.call(root.querySelectorAll(selector));
	}

	// ---- Topic filter ----
	function applyFilter(bar, key) {
		var section = bar.closest ? bar.closest('.je_issue') : null;
		if (!section) { return; }
		var shown = 0;
		all(bar, '[data-je-topic-btn]').forEach(function (btn) {
			btn.setAttribute('aria-pressed', btn.getAttribute('data-je-topic-btn') === key ? 'true' : 'false');
		});
		all(section, '.je_article[data-je-topic]').forEach(function (li) {
			var show = key === 'all' || li.getAttribute('data-je-topic') === key;
			li.hidden = !show;
			if (show) {
				shown++;
				var num = li.querySelector('.je_article_num');
				if (num) { num.textContent = (shown < 10 ? '0' : '') + shown; }
			}
		});
	}

	// ---- Citation panel ----
	function selectTab(box, name, focus) {
		all(box, '[data-je-cite-tab]').forEach(function (tab) {
			var on = tab.getAttribute('data-je-cite-tab') === name;
			tab.setAttribute('aria-selected', on ? 'true' : 'false');
			tab.setAttribute('tabindex', on ? '0' : '-1');
			if (on && focus) { tab.focus(); }
		});
		all(box, '[data-je-cite-panel]').forEach(function (panel) {
			panel.hidden = panel.getAttribute('data-je-cite-panel') !== name;
		});
		var status = box.querySelector('.je_citebox_status');
		if (status) { status.textContent = ''; }
	}

	function copyText(text, done) {
		function fallback() {
			var area = d.createElement('textarea');
			area.value = text;
			area.setAttribute('readonly', '');
			area.style.position = 'fixed';
			area.style.top = '-1000px';
			d.body.appendChild(area);
			area.select();
			var ok = false;
			try { ok = d.execCommand('copy'); } catch (e) { ok = false; }
			d.body.removeChild(area);
			done(ok);
		}
		if (w.navigator && w.navigator.clipboard && w.isSecureContext) {
			w.navigator.clipboard.writeText(text).then(function () { done(true); }, fallback);
		} else {
			fallback();
		}
	}

	function init() {
		all(d, '[data-je-cite-toggle]').forEach(function (link) {
			link.setAttribute('role', 'button');
			link.setAttribute('aria-expanded', 'false');
		});

		d.addEventListener('click', function (e) {
			var t = e.target.closest ? e.target.closest('[data-je-topic-btn],[data-je-cite-toggle],[data-je-cite-tab],[data-je-cite-copy]') : null;
			if (!t) { return; }

			if (t.hasAttribute('data-je-topic-btn')) {
				var bar = t.parentNode;
				var key = t.getAttribute('data-je-topic-btn');
				applyFilter(bar, t.getAttribute('aria-pressed') === 'true' && key !== 'all' ? 'all' : key);
			} else if (t.hasAttribute('data-je-cite-toggle')) {
				var box = d.getElementById(t.getAttribute('data-je-cite-toggle'));
				if (!box) { return; }
				e.preventDefault();
				var open = box.hidden;
				box.hidden = !open;
				t.setAttribute('aria-expanded', open ? 'true' : 'false');
			} else if (t.hasAttribute('data-je-cite-tab')) {
				selectTab(t.closest('[data-je-cite]'), t.getAttribute('data-je-cite-tab'), false);
			} else if (t.hasAttribute('data-je-cite-copy')) {
				var wrap = t.closest('[data-je-cite]');
				var panel = all(wrap, '[data-je-cite-panel]').filter(function (p) { return !p.hidden; })[0];
				if (!panel) { return; }
				var text = panel.getAttribute('data-je-copy') || panel.textContent;
				var status = wrap.querySelector('.je_citebox_status');
				copyText(text, function (ok) {
					if (!status) { return; }
					status.textContent = ok ? t.getAttribute('data-je-copied') : '';
					w.setTimeout(function () { status.textContent = ''; }, 2500);
				});
			}
		});

		// Arrow keys move between the citation tabs
		d.addEventListener('keydown', function (e) {
			var tab = e.target.closest ? e.target.closest('[data-je-cite-tab]') : null;
			if (!tab || (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft')) { return; }
			var box = tab.closest('[data-je-cite]');
			var tabs = all(box, '[data-je-cite-tab]');
			var i = tabs.indexOf(tab) + (e.key === 'ArrowRight' ? 1 : -1);
			i = (i + tabs.length) % tabs.length;
			e.preventDefault();
			selectTab(box, tabs[i].getAttribute('data-je-cite-tab'), true);
		});
	}

	if (d.readyState === 'loading') {
		d.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})(document, window);
