// addrwatch web interface.
// Data comes from api.php (POST, JSON) and is rendered with textContent only,
// so values stored in the database can never be interpreted as HTML.
'use strict';

(function () {
	const API_URL = 'api.php';
	const DEBOUNCE_MS = 350;

	const COLUMNS = {
		latest: [['tstamp', 'Timestamp'], ['ip_address', 'IP address'], ['mac_address', 'Mac address'],
			['interface', 'Interface'], ['vlan_tag', 'Vlan'], ['origin', 'Type']],
		subnet: [['last_change', 'Last change'], ['ip_address', 'IP address'], ['mac_address', 'Mac address'],
			['vlan_tag', 'Vlan'], ['changes', 'Changes']],
	};
	COLUMNS.search = COLUMNS.latest;

	const $ = (id) => document.getElementById(id);
	const form = $('search'), ipInput = $('ip_address'), macInput = $('mac_address');
	const statusEl = $('status'), thead = $('thead'), tbody = $('tbody');

	let controller = null;
	let debounceTimer = null;

	function el(tag, text, attrs) {
		const node = document.createElement(tag);
		if (text !== undefined && text !== null) node.textContent = String(text);
		if (attrs) for (const k in attrs) node.setAttribute(k, attrs[k]);
		return node;
	}

	// a.b.c.d -> a.b.c.0 (IPv4 only; IPv6 rows get no /24 link)
	function network24(ip) {
		const m = /^(\d{1,3})\.(\d{1,3})\.(\d{1,3})\.\d{1,3}$/.exec(ip);
		return m ? m[1] + '.' + m[2] + '.' + m[3] + '.0' : null;
	}

	function setStatus(text, isError) {
		statusEl.textContent = text;
		statusEl.className = 'small mb-2 ' + (isError ? 'text-danger' : 'text-body-secondary');
	}

	function render(data) {
		const cols = COLUMNS[data.mode] || COLUMNS.latest;

		const headRow = el('tr');
		cols.forEach(([, title]) => headRow.appendChild(el('th', title, { scope: 'col' })));
		thead.replaceChildren(headRow);

		const frag = document.createDocumentFragment();
		data.rows.forEach((row) => {
			const tr = el('tr');
			cols.forEach(([key]) => {
				const td = el('td', row[key]);
				if (key === 'ip_address' && data.mode !== 'subnet') {
					const net = network24(String(row[key]));
					if (net) {
						const a = el('a', '/24', { href: '?subnet=' + encodeURIComponent(net), 'data-subnet': net });
						td.append(' ', a);
					}
				}
				tr.appendChild(td);
			});
			frag.appendChild(tr);
		});
		tbody.replaceChildren(frag);

		let msg;
		if (data.mode === 'subnet') msg = data.rows.length + ' known pairs in ' + data.query.subnet.replace(/\.\d+$/, '.0/24');
		else if (data.mode === 'search') msg = data.rows.length + ' records found';
		else msg = 'Last ' + data.rows.length + ' records';
		if (data.truncated) msg += ' (truncated, refine the search)';
		setStatus(msg, false);
	}

	async function load(query) {
		if (controller) controller.abort();
		controller = new AbortController();
		tbody.classList.add('is-loading');
		setStatus('Loading…', false);
		try {
			const resp = await fetch(API_URL, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
				body: JSON.stringify(query),
				credentials: 'same-origin',
				signal: controller.signal,
			});
			let data;
			try { data = await resp.json(); } catch (e) { data = {}; }
			if (!resp.ok) throw new Error(data.error || ('HTTP ' + resp.status));
			data.query = query;
			render(data);
		} catch (err) {
			if (err.name === 'AbortError') return;
			tbody.replaceChildren();
			setStatus('Error: ' + err.message, true);
		} finally {
			tbody.classList.remove('is-loading');
		}
	}

	// Build the query from the URL (?ip_address=&mac_address= or ?subnet=)
	function queryFromUrl() {
		const p = new URLSearchParams(location.search);
		if (p.get('subnet')) return { subnet: p.get('subnet') };
		const q = {};
		if (p.get('ip_address')) q.ip_address = p.get('ip_address');
		if (p.get('mac_address')) q.mac_address = p.get('mac_address');
		return q;
	}

	function navigate(query, push) {
		const url = '?' + new URLSearchParams(query).toString();
		if (push) history.pushState(query, '', url === '?' ? location.pathname : url);
		else history.replaceState(query, '', url === '?' ? location.pathname : url);
		ipInput.value = query.ip_address || '';
		macInput.value = query.mac_address || '';
		load(query);
	}

	function formQuery() {
		const q = {};
		const ip = ipInput.value.trim(), mac = macInput.value.trim();
		if (ip) q.ip_address = ip;
		if (mac) q.mac_address = mac;
		return q;
	}

	function formValid() {
		let ok = true;
		[ipInput, macInput].forEach((input) => {
			const valid = input.checkValidity();
			input.classList.toggle('is-invalid', !valid);
			ok = ok && valid;
		});
		return ok;
	}

	form.addEventListener('submit', (e) => {
		e.preventDefault();
		clearTimeout(debounceTimer);
		if (formValid()) navigate(formQuery(), true);
	});

	// live search while typing
	[ipInput, macInput].forEach((input) => input.addEventListener('input', () => {
		clearTimeout(debounceTimer);
		if (!formValid()) return;
		debounceTimer = setTimeout(() => navigate(formQuery(), false), DEBOUNCE_MS);
	}));

	$('reset').addEventListener('click', () => {
		clearTimeout(debounceTimer);
		ipInput.classList.remove('is-invalid');
		macInput.classList.remove('is-invalid');
		navigate({}, true);
	});

	// "/24" links: load the subnet view in the background
	tbody.addEventListener('click', (e) => {
		const a = e.target.closest('a[data-subnet]');
		if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
		e.preventDefault();
		navigate({ subnet: a.getAttribute('data-subnet') }, true);
	});

	window.addEventListener('popstate', () => navigate(queryFromUrl(), false));

	navigate(queryFromUrl(), false);
})();
