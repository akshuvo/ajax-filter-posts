/** Existing portable import flow: read-only review, then a separate explicit import action. */
(function () {
	'use strict';
	function init() {
		const data = window.gridmasterImport || {}, messages = data.messages || {};
		const modal = document.getElementById('gm-import-modal');
		const trigger = document.getElementById('gm-import-grid-trigger');
		if (!modal || !trigger) return;
		const close = document.getElementById('gm-import-close');
		const file = document.getElementById('gm-import-file');
		const text = document.getElementById('gm-import-json-text');
		const review = document.getElementById('gm-import-review');
		const submit = document.getElementById('gm-import-submit');
		const status = document.getElementById('gm-import-status');
		const issues = document.getElementById('gm-import-issues');
		let controller = null, reader = null, generation = 0, reviewed = null, reviewing = false, reading = false, writing = false, overflow = '';
		const limit = 5 * 1024 * 1024;
		function announce(message, kind = '') {
			status.textContent = message || '';
			status.className = 'gm-import-status' + (kind ? ' is-' + kind : '');
			status.setAttribute('aria-live', kind === 'error' ? 'assertive' : 'polite');
		}
		function controls() {
			review.disabled = reviewing || reading || writing;
			review.textContent = reviewing ? messages.reviewing : messages.review;
			submit.disabled = !reviewed || reviewing || reading || writing;
			close.disabled = writing; text.disabled = writing; file.disabled = writing;
			modal.setAttribute('aria-busy', reviewing || reading || writing ? 'true' : 'false');
		}
		function invalidate() {
			generation++; if (controller) controller.abort(); controller = null;
			reviewed = null; reviewing = false; issues.replaceChildren(); issues.hidden = true;
			controls();
		}
		function cancelRead() {
			if (reader && reader.readyState === 1) reader.abort();
			reader = null; reading = false;
		}
		function setOpen(open) {
			if (!open && writing) return;
			cancelRead(); invalidate(); announce('');
			modal.style.display = open ? 'block' : 'none'; modal.setAttribute('aria-hidden', open ? 'false' : 'true');
			if (open) { overflow = document.body.style.overflow; document.body.style.overflow = 'hidden'; text.focus(); }
			else { document.body.style.overflow = overflow; trigger.focus(); }
		}
		trigger.addEventListener('click', () => setOpen(true));
		close.addEventListener('click', () => setOpen(false));
		modal.addEventListener('click', event => { if (event.target === modal) setOpen(false); });
		document.addEventListener('keydown', event => {
			if (modal.getAttribute('aria-hidden') !== 'false') return;
			if (event.key === 'Escape') { event.preventDefault(); setOpen(false); return; }
			if (event.key !== 'Tab') return;
			const focusable = [...modal.querySelectorAll('button, input, textarea, a[href], [tabindex="0"]')].filter(node => !node.disabled && node.getClientRects().length);
			if (!focusable.length) { event.preventDefault(); return; }
			const first = focusable[0], last = focusable[focusable.length - 1];
			if (!modal.contains(document.activeElement) || (event.shiftKey && document.activeElement === first) || (!event.shiftKey && document.activeElement === last)) {
				event.preventDefault(); (event.shiftKey ? last : first).focus();
			}
		});
		text.addEventListener('input', () => { cancelRead(); invalidate(); announce(messages.changed); });
		file.addEventListener('change', () => {
			cancelRead(); invalidate();
			const selected = file.files && file.files[0];
			if (!selected) return;
			text.value = '';
			if (selected.size > limit) { announce(messages.limit, 'error'); return; }
			const current = generation, active = reader = new FileReader();
			reading = true; controls(); announce(messages.reading);
			active.onload = () => {
				if (generation !== current || reader !== active) return;
				text.value = String(active.result || ''); reading = false; reader = null; controls(); announce(messages.changed);
			};
			active.onerror = () => { if (reader === active) { reading = false; reader = null; controls(); announce(messages.readError, 'error'); } };
			active.readAsText(selected);
		});
		async function request(endpoint, payload, signal) {
			const response = await fetch(data.restUrl + endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': data.nonce }, body: JSON.stringify(payload), signal });
			const body = await response.json();
			if (!response.ok) { const error = new Error(body && body.message || messages.failed); error.isServerError = true; throw error; }
			return body;
		}
		review.addEventListener('click', async () => {
			cancelRead(); invalidate();
			const raw = text.value.trim();
			if (!raw) { announce(messages.empty, 'error'); return; }
			if (new Blob([raw]).size > limit) { announce(messages.limit, 'error'); return; }
			let parsed;
			try { parsed = JSON.parse(raw); } catch (error) { announce(messages.invalid, 'error'); return; }
			const current = generation, active = controller = new AbortController(); reviewing = true; controls(); announce(messages.reviewing);
			try {
				const result = await request('grids/import/validate', parsed, active.signal);
				if (current !== generation) return;
				if (!result || result.schema_version !== 1 || !Array.isArray(result.items) || !Number.isInteger(result.total) || result.total < 1 || result.total > 100 || result.items.length !== result.total) throw new Error(messages.failed);
				let count = 0, blocked = false;
				result.items.forEach(item => {
					if (!Array.isArray(item.issues)) throw new Error(messages.failed);
					item.issues.forEach(issue => {
						if (['invalid_entry', 'invalid_config', 'invalid_card'].includes(issue.code)) blocked = true;
						if (++count > 1000 || typeof issue.message !== 'string') throw new Error(messages.failed);
						const row = document.createElement('li'); row.textContent = wp.i18n.sprintf(messages.issue, item.index + 1, issue.message); issues.appendChild(row);
					});
				});
				issues.hidden = !count;
				reviewed = blocked ? null : { raw, parsed };
				announce(blocked ? messages.invalidDefinition : count ? messages.warnings : messages.ready, blocked ? 'error' : count ? '' : 'success');
			} catch (error) {
				if (current === generation && error.name !== 'AbortError') { issues.replaceChildren(); issues.hidden = true; announce(error.message || messages.failed, 'error'); }
			} finally { if (current === generation) { controller = null; reviewing = false; controls(); } }
		});
		submit.addEventListener('click', async () => {
			if (!reviewed || writing || reviewed.raw !== text.value.trim()) { invalidate(); announce(messages.changed); return; }
			const payload = reviewed.parsed; writing = true; controls(); announce(messages.importing);
			const writeController = new AbortController();
			const writeTimeout = window.setTimeout(() => writeController.abort(), 30000);
			try {
				const result = await request('grids/import', payload, writeController.signal);
				if (!Number.isInteger(result.imported) || result.imported < 1) throw new Error(messages.uncertain);
				announce(wp.i18n.sprintf(messages.imported, result.imported), 'success');
				window.setTimeout(() => window.location.reload(), 500);
			} catch (error) {
				reviewed = null; announce(error.isServerError ? error.message : messages.uncertain, 'error');
			} finally { window.clearTimeout(writeTimeout); writing = false; controls(); }
		});
		window.addEventListener('pagehide', () => { cancelRead(); invalidate(); });
		controls();
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
