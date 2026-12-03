/* Xy Server Inspector – admin page behaviour. No dependencies. */
(function () {
	'use strict';

	var C = window.SRVI || {};
	var T = C.i18n || {};
	var results = { nodes: null, urls: null, resets: [] };

	function $(sel, root) { return (root || document).querySelector(sel); }
	function $all(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c];
		});
	}
	/* Fills %s / %d / %1$d placeholders in translated strings. */
	function fmt(str) {
		var args = Array.prototype.slice.call(arguments, 1);
		var i = 0;
		return String(str || '').replace(/%(?:(\d+)\$)?[sd]/g, function (m, n) {
			var v = n ? args[n - 1] : args[i++];
			return v == null ? '' : v;
		});
	}
	function ts(t) {
		return t ? new Date(t * 1000).toISOString().replace('T', ' ').slice(0, 16) + ' UTC' : '–';
	}
	function say(msg) {
		var el = $('#srvi-toast');
		if (!el) { return; }
		el.textContent = msg;
		clearTimeout(say.t);
		say.t = setTimeout(function () { el.textContent = ''; }, 5000);
	}
	function grid(head, rows, badCols) {
		badCols = badCols || {};
		return '<table class="srvi-grid"><thead><tr>' +
			head.map(function (h) { return '<th scope="col">' + esc(h) + '</th>'; }).join('') +
			'</tr></thead><tbody>' +
			rows.map(function (r) {
				return '<tr>' + r.map(function (c, i) {
					var bad = badCols[i] && badCols[i](c);
					return '<td' + (bad ? ' class="srvi-bad"' : '') + '>' + esc(c) + '</td>';
				}).join('') + '</tr>';
			}).join('') + '</tbody></table>';
	}
	function ajax(action) {
		var body = new URLSearchParams({ action: action, nonce: C.nonce });
		return fetch(C.ajax, { method: 'POST', body: body, credentials: 'same-origin', cache: 'no-store' })
			.then(function (r) {
				return r.json().catch(function () { return null; }).then(function (j) { return { status: r.status, j: j }; });
			});
	}

	/* ---------- Views: one at a time, chosen by the URL hash ---------- */

	var views = $all('.srvi-view');
	var navLinks = $all('.srvi-nav a[data-view]');
	var main = $('#srvi-main');
	var filter = $('#srvi-filter');
	var current = 'overview';

	function show(name, rowId) {
		if (!views.some(function (v) { return v.getAttribute('data-view') === name; })) { name = 'overview'; }
		current = name;
		if (filter && filter.value) { clearFilter(); }
		views.forEach(function (v) { v.hidden = v.getAttribute('data-view') !== name; });
		navLinks.forEach(function (a) {
			if (a.getAttribute('data-view') === name) { a.setAttribute('aria-current', 'page'); } else { a.removeAttribute('aria-current'); }
		});
		var row = rowId && document.getElementById(rowId);
		if (row) {
			row.scrollIntoView({ block: 'center' });
			row.classList.remove('srvi-flash');
			void row.offsetWidth;
			row.classList.add('srvi-flash');
			row.focus({ preventScroll: true });
		} else if (main) {
			var top = main.getBoundingClientRect().top + window.pageYOffset - 48;
			if (window.pageYOffset > top) { window.scrollTo(0, top); }
		}
	}

	function route() {
		var h = decodeURIComponent(location.hash.slice(1)).split('/');
		show(h[0] || 'overview', h[1]);
	}

	window.addEventListener('hashchange', route);
	route();

	/* ---------- Hide and show findings (stored per user) ---------- */

	var shownList = $('#srvi-findings-list');
	var hiddenList = $('#srvi-hidden-list');
	var I = C.icons || {};

	function navCount(p, c) {
		var out = '';
		if (p) { out += '<span class="srvi-flag-problem"><span class="srvi-dot" aria-hidden="true"></span>' + p + '<span class="screen-reader-text"> ' + esc(T.problems) + '</span></span>'; }
		if (c) { out += '<span class="srvi-flag-check">' + (I.info14 || '') + c + '<span class="screen-reader-text"> ' + esc(T.toCheck) + '</span></span>'; }
		return out;
	}

	function recount() {
		var per = {}, p = 0, c = 0;
		$all('li[data-id]', shownList).forEach(function (li) {
			var sec = li.getAttribute('data-sec');
			per[sec] = per[sec] || [0, 0];
			if (li.getAttribute('data-flag') === 'problem') { per[sec][0]++; p++; } else { per[sec][1]++; c++; }
		});
		$all('[data-count-for]').forEach(function (el) {
			var k = el.getAttribute('data-count-for');
			var n = k === 'overview' ? [p, c] : (per[k] || [0, 0]);
			el.innerHTML = navCount(n[0], n[1]);
		});
		var parts = [];
		if (p) { parts.push(fmt(p === 1 ? T.oneProblem : T.manyProblems, p)); }
		if (c) { parts.push(fmt(c === 1 ? T.oneCheck : T.manyChecks, c)); }
		$('#srvi-health-title').textContent = parts.length ? parts.join(' · ') : T.allClear;
		var health = $('#srvi-health');
		health.classList.remove('srvi-health-problem', 'srvi-health-check', 'srvi-health-ok');
		health.classList.add(p ? 'srvi-health-problem' : (c ? 'srvi-health-check' : 'srvi-health-ok'));
		$('#srvi-findings-empty').hidden = !!(p + c);
		var nHidden = $all('li[data-id]', hiddenList).length;
		$('#srvi-hidden-count').textContent = nHidden;
		$('#srvi-hidden-panel').hidden = !nHidden;
	}

	function place(li, hide) {
		var btn = $('.srvi-eye', li);
		var name = li.getAttribute('data-name');
		btn.innerHTML = hide ? I.eye : I.eyeoff;
		btn.setAttribute('aria-label', fmt(hide ? T.showLabel : T.hideLabel, name));
		btn.setAttribute('title', hide ? T.show : T.hide);
		var target = hide ? hiddenList : shownList;
		var problem = li.getAttribute('data-flag') === 'problem';
		var before = problem ? $all('li[data-flag="check"]', target)[0] : null;
		target.insertBefore(li, before || null);
	}

	function setHidden(li, hide) {
		var next = li.nextElementSibling || li.previousElementSibling;
		place(li, hide);
		recount();
		var focusTo = next && next.closest('ul') !== li.closest('ul') ? $('.srvi-eye', next) : $('.srvi-eye', li);
		if (focusTo) { focusTo.focus(); }
		var body = new URLSearchParams({ action: 'srvi_hide_finding', nonce: C.nonce, id: li.getAttribute('data-id'), hide: hide ? '1' : '' });
		fetch(C.ajax, { method: 'POST', body: body, credentials: 'same-origin', cache: 'no-store' })
			.then(function (r) { return r.json(); })
			.then(function (j) { if (!j || !j.success) { throw new Error('save'); } })
			.catch(function () {
				place(li, !hide);
				recount();
				say(T.hideFailed);
			});
	}

	[shownList, hiddenList].forEach(function (list) {
		if (!list) { return; }
		list.addEventListener('click', function (e) {
			var btn = e.target.closest('.srvi-eye');
			if (!btn) { return; }
			var li = btn.closest('li');
			setHidden(li, li.parentNode === shownList);
		});
	});

	/* ---------- Search across all report views ---------- */

	var info = $('#srvi-search-info');
	var none = $('#srvi-nomatch');

	function clearFilter() {
		filter.value = '';
		applyFilter();
	}

	function applyFilter() {
		var q = filter.value.trim().toLowerCase();
		var hits = 0;
		if (!q) {
			$all('.srvi-hidden').forEach(function (el) { el.classList.remove('srvi-hidden'); });
			views.forEach(function (v) { v.hidden = v.getAttribute('data-view') !== current; });
			navLinks.forEach(function (a) {
				if (a.getAttribute('data-view') === current) { a.setAttribute('aria-current', 'page'); }
			});
			info.hidden = true;
			none.hidden = true;
			return;
		}
		navLinks.forEach(function (a) { a.removeAttribute('aria-current'); });
		views.forEach(function (v) {
			if (!v.classList.contains('srvi-searchable')) { v.hidden = true; return; }
			var viewHits = 0;
			$all('.srvi-panel', v).forEach(function (panel) {
				var shown = 0;
				$all('tbody tr, .srvi-tips li', panel).forEach(function (tr) {
					var hit = tr.textContent.toLowerCase().indexOf(q) !== -1;
					tr.classList.toggle('srvi-hidden', !hit);
					if (hit) { shown++; }
				});
				panel.classList.toggle('srvi-hidden', !shown);
				viewHits += shown;
			});
			v.hidden = !viewHits;
			hits += viewHits;
		});
		info.textContent = fmt(T.matches, hits);
		info.hidden = !hits;
		none.textContent = fmt(T.noMatch, filter.value.trim());
		none.hidden = !!hits;
	}

	if (filter) {
		filter.addEventListener('input', applyFilter);
		filter.addEventListener('keydown', function (e) {
			if (e.key === 'Escape') { clearFilter(); }
		});
	}

	/* ---------- Export ---------- */

	function toMarkdown() {
		var r = C.report || {};
		var out = ['# Xy Server Inspector report', '', (r.site || '') + ' · ' + (r.generated || '') + ' · ' + ((r.node && r.node.host) || ''), ''];
		var secs = r.sections || {};
		Object.keys(secs).forEach(function (k) {
			out.push('## ' + secs[k][0], '');
			out.push('| Item | Value | Note |', '|---|---|---|');
			secs[k][1].forEach(function (row) {
				var v = Array.isArray(row.value) ? row.value.join('; ') : row.value;
				var flag = row.flag ? '**' + row.flag + '** ' : '';
				out.push('| ' + [row.label, v, flag + (row.note || '')].map(function (c) {
					return String(c == null ? '' : c).replace(/\|/g, '\\|').replace(/\n/g, ' ');
				}).join(' | ') + ' |');
			});
			out.push('');
		});
		if (results.nodes) {
			out.push('## Which server answers?', '', results.nodes.verdict, '');
		}
		if (results.urls) {
			out.push('## What do visitors get?', '', results.urls.verdict, '');
			results.urls.rows.forEach(function (row) { out.push('- ' + row.join(' · ')); });
			out.push('');
		}
		return out.join('\n');
	}

	var copyBtn = $('#srvi-copy');
	if (copyBtn) {
		copyBtn.addEventListener('click', function () {
			var md = toMarkdown();
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(md).then(function () { say(T.copied); }, function () { say(T.copyFailed); });
			} else {
				say(T.copyFailed);
			}
		});
	}

	var dl = $('#srvi-download');
	if (dl) {
		dl.addEventListener('click', function () {
			var blob = new Blob([JSON.stringify({ report: C.report, probes: results }, null, 2)], { type: 'application/json' });
			var a = document.createElement('a');
			var host = (C.report && C.report.node && C.report.node.host) || 'server';
			a.href = URL.createObjectURL(blob);
			a.download = 'server-inspector-' + host + '-' + new Date().toISOString().slice(0, 16).replace(/[:T]/g, '-') + '.json';
			document.body.appendChild(a);
			a.click();
			a.remove();
			setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000);
		});
	}

	/* ---------- Probe runner with a stop button ---------- */

	var probeLines = {};
	function healthProbe(line) {
		var el = $('#srvi-health-probe');
		if (!el) { return; }
		probeLines[line.split(' ')[0]] = line;
		el.textContent = Object.keys(probeLines).map(function (k) { return probeLines[k]; }).join(' ');
	}

	function runner(runId, stopId, progressId, task) {
		var run = $(runId), stop = $(stopId), prog = $(progressId);
		if (!run) { return; }
		var stopped = false;
		run.addEventListener('click', async function () {
			stopped = false;
			run.disabled = true;
			stop.hidden = false;
			try {
				await task(function (msg) { prog.textContent = msg; }, function () { return stopped; });
				prog.textContent = stopped ? T.stopped : '';
			} finally {
				run.disabled = false;
				stop.hidden = true;
			}
		});
		stop.addEventListener('click', function () { stopped = true; });
	}

	runner('#srvi-run-nodes', '#srvi-stop-nodes', '#srvi-nodes-progress', async function (progress, isStopped) {
		var n = Math.max(1, Math.min(200, +$('#srvi-n-nodes').value || 30));
		var groups = {}, order = [], fails = 0, done = 0;
		for (var i = 0; i < n && !isStopped(); i++) {
			progress(fmt(T.request, i + 1, n));
			try {
				var res = await ajax('srvi_probe');
				if (!res.j || !res.j.success) { fails++; continue; }
				var d = res.j.data;
				var key = [d.node.host, d.node.addr, d.node.sapi, d.node.php, d.theme.md5 || '-', d.theme.opcache.state, d.plugin].join('|');
				if (!groups[key]) { groups[key] = { count: 0, pids: {}, d: d }; order.push(key); }
				groups[key].count++;
				groups[key].pids[d.node.pid] = 1;
				done++;
			} catch (e) { fails++; }
		}
		var hosts = {}, md5s = {}, stale = false;
		order.forEach(function (k) {
			var d = groups[k].d;
			hosts[d.node.host + ' ' + d.node.addr] = 1;
			md5s[d.theme.md5] = 1;
			if (d.theme.opcache.state === 'STALE') { stale = true; }
		});
		var nHosts = Object.keys(hosts).length;
		var verdict = (nHosts <= 1 ? fmt(T.oneServer, done) : fmt(T.manyServers, nHosts, done)) +
			(Object.keys(md5s).length > 1 ? ' ' + T.differs : '') +
			(stale ? ' ' + T.stale : '') +
			(fails ? ' ' + fmt(T.failed, fails) : '');
		var rows = order.map(function (k) {
			var g = groups[k], d = g.d;
			return [g.count, d.node.host + ' · ' + d.node.addr, d.node.sapi + ' · PHP ' + d.node.php, Object.keys(g.pids).length,
				(d.theme.md5 || '–') + ' · ' + ts(d.theme.mtime), d.theme.opcache.state, d.plugin,
				d.opcache ? ts(d.opcache.last_restart) : '–'];
		});
		results.nodes = { verdict: verdict, groups: order.map(function (k) { return { count: groups[k].count, pids: Object.keys(groups[k].pids), sample: groups[k].d }; }) };
		$('#srvi-nodes-out').innerHTML = '<p class="srvi-verdict">' + esc(verdict) + '</p>' + grid(
			[T.colAnswers, T.colServer, 'PHP', T.colWorkers, T.colFunctions, T.colOpcache, T.colPlugin, T.colReset],
			rows,
			{ 5: function (v) { return v === 'STALE'; } }
		);
		var fact = fmt(T.servers, nHosts);
		['#srvi-servers-fact', '#srvi-servers-advice'].forEach(function (id) { var el = $(id); if (el) { el.textContent = fact; } });
		healthProbe(T.probeNodes + ' ' + verdict);
	});

	runner('#srvi-run-urls', '#srvi-stop-urls', '#srvi-urls-progress', async function (progress, isStopped) {
		var n = Math.max(1, Math.min(100, +$('#srvi-n-urls').value || 10));
		var urls = $('#srvi-urls').value.split('\n').map(function (s) { return s.trim(); }).filter(Boolean);
		var rows = [], total = 0, not200 = 0, noHeader = 0, data = [];
		for (var u = 0; u < urls.length && !isStopped(); u++) {
			var per = {}, perOrder = [];
			for (var i = 0; i < n && !isStopped(); i++) {
				progress(urls[u] + ' · ' + fmt(T.request, i + 1, n));
				var url = new URL(urls[u], location.origin);
				url.searchParams.set('srvi', C.token);
				url.searchParams.set('srvi_cb', Date.now() + '-' + i);
				var t0 = performance.now(), status, node = null, theme = '', cdn = '';
				try {
					var r = await fetch(url.toString(), { credentials: 'omit', cache: 'no-store', redirect: 'manual' });
					status = r.type === 'opaqueredirect' ? T.redirect : r.status;
					node = r.headers.get('x-srvi-node');
					theme = r.headers.get('x-srvi-theme') || '';
					cdn = r.headers.get('cf-cache-status') || r.headers.get('x-cache') || '';
					await r.text();
				} catch (e) { status = 'error'; }
				var ms = performance.now() - t0;
				var host = node ? ((node.match(/host=([^;]*)/) || [])[1] || '?') : (status === T.redirect ? T.redirect : T.noHeader);
				var key = host + '|' + theme;
				if (!per[key]) { per[key] = { host: host, theme: theme, st: {}, ms: [], cdn: {} }; perOrder.push(key); }
				per[key].st[status] = (per[key].st[status] || 0) + 1;
				per[key].ms.push(ms);
				if (cdn) { per[key].cdn[cdn] = (per[key].cdn[cdn] || 0) + 1; }
				total++;
				if (status !== 200 && status !== T.redirect) { not200++; }
				if (!node && status !== T.redirect) { noHeader++; }
				data.push({ url: urls[u], status: status, node: node, theme: theme, cdn: cdn, ms: Math.round(ms) });
			}
			perOrder.forEach(function (k) {
				var p = per[k];
				var avg = p.ms.reduce(function (a, b) { return a + b; }, 0) / p.ms.length;
				var counts = function (o) { return Object.keys(o).map(function (s) { return s + ' × ' + o[s]; }).join(', '); };
				rows.push([urls[u], p.host, counts(p.st), p.theme || '–', counts(p.cdn) || '–', Math.round(avg) + ' ms']);
			});
		}
		var verdict = fmt(T.urlsDone, total, not200, noHeader);
		results.urls = { verdict: verdict, rows: rows, requests: data };
		healthProbe(T.probeUrls + ' ' + verdict);
		$('#srvi-urls-out').innerHTML = '<p class="srvi-verdict">' + esc(verdict) + '</p>' + grid(
			[T.colUrl, T.colServer, T.colStatus, 'functions.php · OPcache', T.colCdn, T.colTime],
			rows,
			{ 1: function (v) { return v === T.noHeader; } }
		);
	});

	/* ---------- Leftover cache files ---------- */

	var cleanup = $('#srvi-cleanup');
	if (cleanup) {
		cleanup.addEventListener('click', async function () {
			var rows = $all('[data-leftover]');
			var paths = rows.map(function (tr) { return tr.getAttribute('data-leftover'); });
			if (!paths.length || !window.confirm(T.confirmCleanup + '\n\n' + paths.map(function (p) { return 'wp-content/' + p; }).join('\n'))) { return; }
			var prog = $('#srvi-cleanup-progress');
			cleanup.disabled = true;
			prog.textContent = T.working;
			try {
				var body = new URLSearchParams({ action: 'srvi_cleanup', nonce: C.nonce });
				paths.forEach(function (p) { body.append('paths[]', p); });
				var r = await fetch(C.ajax, { method: 'POST', body: body, credentials: 'same-origin', cache: 'no-store' });
				var j = await r.json().catch(function () { return null; });
				if (!j || !j.success) { prog.textContent = 'HTTP ' + r.status; return; }
				j.data.results.forEach(function (res) {
					var tr = rows.filter(function (x) { return x.getAttribute('data-leftover') === res.path; })[0];
					if (!tr) { return; }
					var cell = $('.srvi-leftover-result', tr);
					cell.innerHTML = res.ok
						? '<span class="srvi-flag srvi-flag-ok"><span class="srvi-dot" aria-hidden="true"></span>' + esc(fmt(T.deleted, res.files)) + '</span>'
						: '<span class="srvi-flag srvi-flag-problem"><span class="srvi-dot" aria-hidden="true"></span>' + esc(res.error) + '</span>';
				});
				results.cleanup = j.data;
				prog.textContent = fmt(T.cleanupDone, j.data.node.host, j.data.node.addr);
			} catch (e) {
				prog.textContent = String(e);
			} finally {
				cleanup.disabled = false;
			}
		});
	}

	/* ---------- OPcache reset ---------- */

	$all('.srvi-reset').forEach(function (reset) {
		reset.addEventListener('click', async function () {
			if (!window.confirm(T.confirmReset)) { return; }
			reset.disabled = true;
			var out = $('.srvi-reset-out', reset.closest('.srvi-panel-body'));
			try {
				var res = await ajax('srvi_opcache_reset');
				var d = res.j && res.j.data;
				var line = d ? d.node.host + ' · ' + d.node.addr + ' · PHP worker ' + d.node.pid + ': ' + (d.ok ? T.resetOk : T.resetNo) : 'HTTP ' + res.status;
				results.resets.push({ at: new Date().toISOString(), result: line });
				var li = document.createElement('li');
				li.textContent = new Date().toLocaleTimeString() + ' · ' + line;
				out.appendChild(li);
			} catch (e) {
				say(String(e));
			} finally {
				reset.disabled = false;
			}
		});
	});
})();
