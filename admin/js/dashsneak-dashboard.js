/**
 * Dashsneak Analytics Dashboard
 *
 * Renders 4 analytics cards: Top Pages, First User Source, Traffic Sources,
 * New vs Returning Users. Supports date range filter, sidebar card manager,
 * and CSV export.
 *
 * @package Dashsneak
 */
(function () {
	'use strict';

	/* ── Globals from wp_localize_script ─────────────────────── */

	var config         = window.dashsneakData || {};
	var restUrl        = config.restUrl || '';
	var nonce          = config.nonce || '';
	var layout         = config.layout || ['top-pages','first-user-source','traffic-sources','new-vs-returning','blog-pages'];
	var widgetLabels   = config.widgetLabels || {};
	var visibilityState = config.visibility || {};

	/* ── Active date range ───────────────────────────────────── */

	var activeDateRange = {
		startDate: config.defaultStartDate || '',
		endDate:   config.defaultEndDate   || ''
	};

	/* ── Widget state & data ─────────────────────────────────── */

	var widgetStates = {
		'top-pages':         'loading',
		'first-user-source': 'loading',
		'traffic-sources':   'loading',
		'new-vs-returning':  'loading',
		'blog-pages':        'loading'
	};
	var widgetData = {};

	/* ── Pagination state (rows per page) ────────────────────── */
	var PAGE_SIZE = 10;
	var paginationState = {};

	/* ── Endpoints ───────────────────────────────────────────── */

	var endpoints = {
		'top-pages':         '/top-pages',
		'first-user-source': '/first-user-source',
		'traffic-sources':   '/traffic-sources',
		'new-vs-returning':  '/new-vs-returning',
		'blog-pages':        '/blog-pages'
	};

	var allWidgetIds = ['top-pages','first-user-source','traffic-sources','new-vs-returning','blog-pages'];

	/* ── Helpers ─────────────────────────────────────────────── */

	function el(tag, attrs, children) {
		var node = document.createElement(tag);
		if (attrs) {
			Object.keys(attrs).forEach(function (k) {
				if (k === 'className')   { node.className = attrs[k]; }
				else if (k === 'textContent') { node.textContent = attrs[k]; }
				else if (k === 'innerHTML')   { node.innerHTML = attrs[k]; }
				else { node.setAttribute(k, attrs[k]); }
			});
		}
		if (children) {
			children.forEach(function (c) { if (c) { node.appendChild(c); } });
		}
		return node;
	}

	function loadingHtml() {
		return '<div class="dashsneak-loading"><div class="dashsneak-spinner"></div></div>';
	}

	function errorHtml(message) {
		return '<div class="dashsneak-error">' + escapeHtml(message) + '</div>';
	}

	function escapeHtml(str) {
		var div = document.createElement('div');
		div.appendChild(document.createTextNode(str));
		return div.innerHTML;
	}

	function formatTimestamp(iso) {
		if (!iso) { return ''; }
		return new Date(iso).toLocaleString();
	}

	function formatNumber(n) {
		if (n >= 1000) { return (n / 1000).toFixed(1).replace(/\.0$/, '') + 'K'; }
		return String(n);
	}

	/* ── Widget shell ────────────────────────────────────────── */

	function createWidgetShell(widgetId) {
		var header = el('div', { className: 'dashsneak-widget-header' }, [
			el('h2', { textContent: widgetLabels[widgetId] || widgetId }),
			el('span', { className: 'dashsneak-widget-timestamp', 'data-ts': widgetId })
		]);
		var body = el('div', { className: 'dashsneak-widget-body', innerHTML: loadingHtml() });
		body.setAttribute('data-body', widgetId);
		return el('div', { className: 'dashsneak-widget', 'data-widget-id': widgetId }, [header, body]);
	}

	/* ── Paginated table renderer ────────────────────────────── */

	function renderPaginatedTable(widgetId, container, headers, rows, renderRow) {
		if (!paginationState[widgetId]) { paginationState[widgetId] = 0; }

		function draw() {
			container.innerHTML = '';
			var page     = paginationState[widgetId];
			var total    = rows.length;
			var start    = page * PAGE_SIZE;
			var end      = Math.min(start + PAGE_SIZE, total);
			var pageRows = rows.slice(start, end);

			var thead = el('thead', null, [
				el('tr', null, headers.map(function (h) { return el('th', { textContent: h }); }))
			]);
			var tbody = el('tbody', null, pageRows.map(renderRow));
			var table = el('table', { className: 'dashsneak-table dashsneak-table--ga' }, [thead, tbody]);

			// Fade-in the table
			table.classList.add('dashsneak-fade-in');
			container.appendChild(table);

			// Animate rows staggered
			var trs = tbody.querySelectorAll('tr');
			trs.forEach(function (tr, i) {
				tr.style.animationDelay = (i * 30) + 'ms';
				tr.classList.add('dashsneak-row-in');
			});

			if (total > PAGE_SIZE) {
				var totalPages = Math.ceil(total / PAGE_SIZE);
				var bar = el('div', { className: 'dashsneak-pagination' });

				var prevBtn = el('button', { className: 'dashsneak-page-btn', textContent: '‹ Prev' });
				prevBtn.disabled = (page === 0);
				prevBtn.addEventListener('click', function () {
					paginationState[widgetId]--;
					draw();
				});

				var info = el('span', {
					className: 'dashsneak-page-info',
					textContent: 'Page ' + (page + 1) + ' of ' + totalPages
				});

				var nextBtn = el('button', { className: 'dashsneak-page-btn', textContent: 'Next ›' });
				nextBtn.disabled = (page >= totalPages - 1);
				nextBtn.addEventListener('click', function () {
					paginationState[widgetId]++;
					draw();
				});

				bar.appendChild(prevBtn);
				bar.appendChild(info);
				bar.appendChild(nextBtn);
				container.appendChild(bar);
			}
		}

		draw();
	}

	/* ── Shared: render a card with optional search + table ──── */

	function renderSearchableTable(widgetId, body, tsEl, allRows, headers, buildRow, searchFn, cachedAt) {
		body.innerHTML = '';

		// Search bar
		var searchInput = el('input', {
			type: 'text',
			className: 'dashsneak-card-search',
			placeholder: 'Search\u2026'
		});
		body.appendChild(el('div', { className: 'dashsneak-card-search-wrap' }, [searchInput]));

		var tableWrap = el('div', { className: 'dashsneak-card-table-wrap' });
		body.appendChild(tableWrap);

		function drawFiltered(query) {
			var filtered = query ? allRows.filter(function (r) { return searchFn(r, query); }) : allRows;
			paginationState[widgetId] = 0;
			if (!filtered.length) {
				tableWrap.innerHTML = '<div class="dashsneak-search-message">No results match your search.</div>';
				return;
			}
			renderPaginatedTable(widgetId, tableWrap, headers, filtered, buildRow);
		}

		drawFiltered('');

		searchInput.addEventListener('input', function () {
			drawFiltered(searchInput.value.trim());
		});

		if (cachedAt && tsEl) { tsEl.textContent = 'Last updated: ' + formatTimestamp(cachedAt); }
	}

	/* ── Card 1: Top pages/screens ───────────────────────────── */

	function renderTopPages(body, tsEl, data) {
		if (!data.data || !data.data.length) {
			body.innerHTML = '<div class="dashsneak-search-message">No page data available.</div>';
			return;
		}
		var maxViews = data.data[0].views || 1;
		var headers  = ['Page Title and Screen Class', 'Views', 'Active Users', 'Event Count', 'Bounce Rate'];

		function buildRow(r) {
			var titleCell = el('td', { className: 'dashsneak-cell--title' });
			titleCell.appendChild(el('span', { textContent: r.pageTitle || r.screenClass || '(unknown)' }));
			titleCell.appendChild(el('div', { className: 'dashsneak-bar-track' }, [
				el('div', { className: 'dashsneak-bar-fill', style: 'width:' + Math.min(100, (r.views / maxViews) * 100) + '%' })
			]));
			return el('tr', null, [
				titleCell,
				el('td', { textContent: formatNumber(r.views) }),
				el('td', { textContent: formatNumber(r.activeUsers) }),
				el('td', { textContent: formatNumber(r.eventCount) }),
				el('td', { textContent: r.bounceRate + '%' })
			]);
		}

		renderSearchableTable('top-pages', body, tsEl, data.data, headers, buildRow,
			function (r, q) { return (r.pageTitle || r.screenClass || '').toLowerCase().indexOf(q.toLowerCase()) !== -1; },
			data.cached_at
		);
	}

	/* ── Card 2: Active users by First user source / medium ──── */

	function renderFirstUserSource(body, tsEl, data) {
		if (!data.data || !data.data.length) {
			body.innerHTML = '<div class="dashsneak-search-message">No first user source data available.</div>';
			return;
		}
		var max     = data.data[0].activeUsers || 1;
		var headers = ['First User Source / Medium', 'Active Users'];

		function buildRow(r) {
			var label   = (r.firstUserSource || '(direct)') + ' / ' + (r.firstUserMedium || '(none)');
			var srcCell = el('td', { className: 'dashsneak-cell--title' });
			srcCell.appendChild(el('span', { className: 'dashsneak-source-label', textContent: label }));
			srcCell.appendChild(el('div', { className: 'dashsneak-bar-track' }, [
				el('div', { className: 'dashsneak-bar-fill', style: 'width:' + Math.min(100, (r.activeUsers / max) * 100) + '%' })
			]));
			return el('tr', null, [srcCell, el('td', { textContent: formatNumber(r.activeUsers) })]);
		}

		renderSearchableTable('first-user-source', body, tsEl, data.data, headers, buildRow,
			function (r, q) {
				var label = ((r.firstUserSource || '') + ' ' + (r.firstUserMedium || '')).toLowerCase();
				return label.indexOf(q.toLowerCase()) !== -1;
			},
			data.cached_at
		);
	}

	/* ── Card 3: Sessions by Session source / medium ─────────── */

	function renderTrafficSources(body, tsEl, data) {
		if (!data.data || !data.data.length) {
			body.innerHTML = '<div class="dashsneak-search-message">No traffic source data available.</div>';
			return;
		}
		var max     = data.data[0].sessions || 1;
		var headers = ['Session Source / Medium', 'Sessions'];

		function buildRow(r) {
			var label   = (r.sessionSource || '(direct)') + ' / ' + (r.sessionMedium || '(none)');
			var srcCell = el('td', { className: 'dashsneak-cell--title' });
			srcCell.appendChild(el('span', { className: 'dashsneak-source-label', textContent: label }));
			srcCell.appendChild(el('div', { className: 'dashsneak-bar-track' }, [
				el('div', { className: 'dashsneak-bar-fill', style: 'width:' + Math.min(100, (r.sessions / max) * 100) + '%' })
			]));
			return el('tr', null, [srcCell, el('td', { textContent: formatNumber(r.sessions) })]);
		}

		renderSearchableTable('traffic-sources', body, tsEl, data.data, headers, buildRow,
			function (r, q) {
				var label = ((r.sessionSource || '') + ' ' + (r.sessionMedium || '')).toLowerCase();
				return label.indexOf(q.toLowerCase()) !== -1;
			},
			data.cached_at
		);
	}

	/* ── Card 4: New vs Returning users (data table) ─────────── */

	function renderNewVsReturning(body, tsEl, data) {
		if (!data.data || !data.data.length) {
			body.innerHTML = '<div class="dashsneak-search-message">No new vs returning data available.</div>';
			return;
		}
		var headers = ['Date', 'New Users', 'Returning Users', 'Total'];

		function formatDate(raw) {
			if (raw && raw.length === 8) {
				return raw.slice(0, 4) + '-' + raw.slice(4, 6) + '-' + raw.slice(6, 8);
			}
			return raw;
		}

		function buildRow(r) {
			var total    = (r.new || 0) + (r.returning || 0);
			var maxTotal = (data.data[0].new || 0) + (data.data[0].returning || 0) || 1;
			var dateCell = el('td', { className: 'dashsneak-cell--title' });
			dateCell.appendChild(el('span', { textContent: formatDate(r.date) }));
			dateCell.appendChild(el('div', { className: 'dashsneak-bar-track' }, [
				el('div', { className: 'dashsneak-bar-fill', style: 'width:' + Math.min(100, (total / maxTotal) * 100) + '%' })
			]));
			return el('tr', null, [
				dateCell,
				el('td', { textContent: formatNumber(r.new || 0) }),
				el('td', { textContent: formatNumber(r.returning || 0) }),
				el('td', { textContent: formatNumber(total) })
			]);
		}

		renderSearchableTable('new-vs-returning', body, tsEl, data.data, headers, buildRow,
			function (r, q) { return formatDate(r.date).indexOf(q) !== -1; },
			data.cached_at
		);
	}

	/* ── Card 5: Top Blog Pages (post_type = blog) ───────────── */

	function renderBlogPages(body, tsEl, data) {
		if (!data.data || !data.data.length) {
			body.innerHTML = '<div class="dashsneak-search-message">No blog page data available.</div>';
			return;
		}
		var maxViews = data.data[0].views || 1;
		var headers  = ['Blog Post Title', 'Path', 'Views', 'Active Users', 'Event Count', 'Bounce Rate'];

		function buildRow(r) {
			var titleCell = el('td', { className: 'dashsneak-cell--title' });
			titleCell.appendChild(el('span', { textContent: r.pageTitle || r.pagePath || '(unknown)' }));
			titleCell.appendChild(el('div', { className: 'dashsneak-bar-track' }, [
				el('div', { className: 'dashsneak-bar-fill', style: 'width:' + Math.min(100, (r.views / maxViews) * 100) + '%' })
			]));
			return el('tr', null, [
				titleCell,
				el('td', { className: 'dashsneak-cell--path', textContent: r.pagePath }),
				el('td', { textContent: formatNumber(r.views) }),
				el('td', { textContent: formatNumber(r.activeUsers) }),
				el('td', { textContent: formatNumber(r.eventCount) }),
				el('td', { textContent: r.bounceRate + '%' })
			]);
		}

		renderSearchableTable('blog-pages', body, tsEl, data.data, headers, buildRow,
			function (r, q) {
				var haystack = ((r.pageTitle || '') + ' ' + (r.pagePath || '')).toLowerCase();
				return haystack.indexOf(q.toLowerCase()) !== -1;
			},
			data.cached_at
		);
	}

	/* ── Export button state ─────────────────────────────────── */

	function updateExportButton() {
		var btn = document.getElementById('dashsneak-export-csv');
		var msg = document.getElementById('dashsneak-export-message');
		if (!btn || !msg) { return; }
		var anyLoading = allWidgetIds.some(function (id) { return widgetStates[id] === 'loading'; });
		var allError   = allWidgetIds.every(function (id) { return widgetStates[id] === 'error'; });
		if (anyLoading) {
			btn.disabled = true; msg.style.display = 'none';
		} else if (allError) {
			btn.disabled = true; msg.style.display = 'block';
		} else {
			btn.disabled = false; msg.style.display = 'none';
		}
	}

	/* ── CSV export ──────────────────────────────────────────── */

	function escapeCsvField(value) {
		var str = String(value);
		if (str.indexOf(',') !== -1 || str.indexOf('"') !== -1 || str.indexOf('\n') !== -1) {
			return '"' + str.replace(/"/g, '""') + '"';
		}
		return str;
	}

	function exportCSV() {
		var sections = [];

		// Report_Header: date range metadata block (always first)
		sections.push(escapeCsvField('Report Date Range') + ',' + escapeCsvField(activeDateRange.startDate + ' to ' + activeDateRange.endDate));
		sections.push('');

		function addSection(title, headers, dataRows) {
			if (!dataRows || !dataRows.length) { return; }
			sections.push([escapeCsvField(title)]);
			sections.push(headers.map(escapeCsvField).join(','));
			dataRows.forEach(function (r) { sections.push(r.map(escapeCsvField).join(',')); });
			sections.push('');
		}

		if (widgetData['top-pages'] && widgetData['top-pages'].data) {
			addSection('Top Pages/Screens',
				['Page Title', 'Screen Class', 'Views', 'Active Users', 'Event Count', 'Bounce Rate'],
				widgetData['top-pages'].data.map(function (r) {
					return [r.pageTitle, r.screenClass, r.views, r.activeUsers, r.eventCount, r.bounceRate + '%'];
				})
			);
		}

		if (widgetData['first-user-source'] && widgetData['first-user-source'].data) {
			addSection('Active Users by First User Source / Medium',
				['First User Source', 'First User Medium', 'Active Users'],
				widgetData['first-user-source'].data.map(function (r) {
					return [r.firstUserSource, r.firstUserMedium, r.activeUsers];
				})
			);
		}

		if (widgetData['traffic-sources'] && widgetData['traffic-sources'].data) {
			addSection('Sessions by Session Source / Medium',
				['Session Source', 'Session Medium', 'Sessions'],
				widgetData['traffic-sources'].data.map(function (r) {
					return [r.sessionSource, r.sessionMedium, r.sessions];
				})
			);
		}

		if (widgetData['new-vs-returning'] && widgetData['new-vs-returning'].data) {
			addSection('New vs Returning Users',
				['Date', 'New Users', 'Returning Users'],
				widgetData['new-vs-returning'].data.map(function (r) {
					return [r.date, r.new, r.returning];
				})
			);
		}

		if (widgetData['blog-pages'] && widgetData['blog-pages'].data) {
			addSection('Top Blog Pages',
				['Blog Post Title', 'Path', 'Views', 'Active Users', 'Event Count', 'Bounce Rate'],
				widgetData['blog-pages'].data.map(function (r) {
					return [r.pageTitle, r.pagePath, r.views, r.activeUsers, r.eventCount, r.bounceRate + '%'];
				})
			);
		}

		// sections always has 2 header rows; only alert if no widget sections were added
		if (sections.length <= 2) { alert('No data available to export.'); return; }

		var csv      = sections.join('\n');
		var filename = 'analytics-export-' + activeDateRange.startDate + '-' + activeDateRange.endDate + '.csv';
		var a        = document.createElement('a');
		a.href       = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv);
		a.download   = filename;
		document.body.appendChild(a);
		a.click();
		document.body.removeChild(a);
	}

	/* ── Fetch & render dispatcher ───────────────────────────── */

	function fetchWidget(widgetId) {
		var body  = document.querySelector('[data-body="' + widgetId + '"]');
		var tsEl  = document.querySelector('[data-ts="' + widgetId + '"]');
		if (!body) { return; }

		widgetStates[widgetId] = 'loading';
		updateExportButton();
		body.classList.add('is-loading');
		body.innerHTML = loadingHtml();

		var endpoint = endpoints[widgetId];
		var datePart = 'startDate=' + encodeURIComponent(activeDateRange.startDate) +
			'&endDate=' + encodeURIComponent(activeDateRange.endDate);
		var url = restUrl + endpoint + (endpoint.indexOf('?') !== -1 ? '&' : '?') + datePart;

		fetch(url, {
			method: 'GET',
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': nonce }
		}).then(function (res) {
			if (!res.ok) { return res.json().then(function (err) { return Promise.reject(err); }); }
			return res.json();
		}).then(function (data) {
			widgetData[widgetId]   = data;
			widgetStates[widgetId] = 'loaded';
			updateExportButton();
			body.classList.remove('is-loading');
			// Reset pagination on fresh load
			paginationState[widgetId] = 0;
			switch (widgetId) {
				case 'top-pages':         renderTopPages(body, tsEl, data);         break;
				case 'first-user-source': renderFirstUserSource(body, tsEl, data);  break;
				case 'traffic-sources':   renderTrafficSources(body, tsEl, data);   break;
				case 'new-vs-returning':  renderNewVsReturning(body, tsEl, data);   break;
				case 'blog-pages':        renderBlogPages(body, tsEl, data);        break;
			}
		}).catch(function () {
			widgetStates[widgetId] = 'error';
			updateExportButton();
			body.classList.remove('is-loading');
			body.innerHTML = errorHtml('Unable to load data.');
		});
	}

	/* ── Drag-and-drop layout ────────────────────────────────── */

	function initSortable(grid, saveCallback) {
		/* global Sortable */
		Sortable.create(grid, {
			animation: 150,
			ghostClass: 'sortable-ghost',
			dragClass: 'sortable-drag',
			handle: '.dashsneak-widget-header',
			onEnd: function () { saveCallback(); }
		});
	}

	function apiPost(endpoint, body) {
		return fetch(restUrl + endpoint, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': nonce, 'Content-Type': 'application/json' },
			body: JSON.stringify(body)
		}).then(function (res) {
			if (!res.ok) { return res.json().then(function (err) { return Promise.reject(err); }); }
			return res.json();
		});
	}

	/* ── Init ────────────────────────────────────────────────── */

	document.addEventListener('DOMContentLoaded', function () {
		var grid = document.getElementById('dashsneak-widget-grid');
		if (!grid) { return; }

		/* ── Toolbar ─────────────────────────────────────────── */

		var startInput = el('input', { type: 'date', id: 'dashsneak-start-date', value: config.defaultStartDate || '' });
		var endInput   = el('input', { type: 'date', id: 'dashsneak-end-date',   value: config.defaultEndDate   || '' });
		var applyBtn   = el('button', { id: 'dashsneak-apply-dates', className: 'button button-primary', textContent: 'Apply' });
		var dateValidation = el('div', { id: 'dashsneak-date-validation', className: 'dashsneak-date-validation' });
		dateValidation.style.display = 'none';

		var exportBtn = el('button', { id: 'dashsneak-export-csv', className: 'button', textContent: 'Export CSV' });
		exportBtn.disabled = true;
		var exportMessage = el('div', { id: 'dashsneak-export-message', className: 'dashsneak-export-message', textContent: 'No data available to export.' });
		exportMessage.style.display = 'none';
		exportBtn.addEventListener('click', exportCSV);

		var sidebarToggle = el('button', { id: 'dashsneak-sidebar-toggle', className: 'button dashsneak-sidebar-toggle-btn', textContent: '☰ Manage Cards' });

		var toolbar = el('div', { id: 'dashsneak-toolbar' }, [
			startInput, endInput, applyBtn, dateValidation, exportBtn, exportMessage, sidebarToggle
		]);
		grid.parentNode.insertBefore(toolbar, grid);

		/* ── Sidebar ─────────────────────────────────────────── */

		var sidebar         = el('div', { id: 'dashsneak-sidebar', className: 'dashsneak-sidebar' });
		var sidebarClose    = el('button', { id: 'dashsneak-sidebar-close', className: 'dashsneak-sidebar-close', textContent: '✕' });
		var sidebarHeading  = el('h3', { textContent: 'Manage Cards' });
		var sidebarList     = el('ul', { className: 'dashsneak-sidebar-list' });

		allWidgetIds.forEach(function (wid) {
			var cb  = el('input', { type: 'checkbox', 'data-widget-id': wid });
			cb.checked = visibilityState[wid] !== false;
			var lbl = el('label', {}, [cb, document.createTextNode(' ' + (widgetLabels[wid] || wid))]);
			sidebarList.appendChild(el('li', {}, [lbl]));
		});

		sidebar.appendChild(sidebarClose);
		sidebar.appendChild(sidebarHeading);
		sidebar.appendChild(sidebarList);

		var sidebarBackdrop = el('div', { id: 'dashsneak-sidebar-backdrop', className: 'dashsneak-sidebar-backdrop' });
		document.body.appendChild(sidebarBackdrop);
		document.body.appendChild(sidebar);

		function saveLayoutAndVisibility() {
			var cards    = grid.querySelectorAll('.dashsneak-widget');
			var newOrder = [];
			cards.forEach(function (card) { newOrder.push(card.getAttribute('data-widget-id')); });
			apiPost('/layout', { layout: newOrder, visibility: visibilityState }).catch(function () {
				console.warn('Dashsneak: failed to save layout/visibility');
			});
		}

		sidebarList.addEventListener('change', function (e) {
			var cb  = e.target;
			if (cb.type !== 'checkbox') { return; }
			var wid = cb.getAttribute('data-widget-id');
			visibilityState[wid] = cb.checked;
			var card = grid.querySelector('[data-widget-id="' + wid + '"]');
			if (card) { card.style.display = cb.checked ? '' : 'none'; }
			saveLayoutAndVisibility();
		});

		sidebarToggle.addEventListener('click', function () {
			sidebar.classList.add('is-open');
			sidebarBackdrop.classList.add('is-visible');
		});
		function closeSidebar() {
			sidebar.classList.remove('is-open');
			sidebarBackdrop.classList.remove('is-visible');
		}
		sidebarClose.addEventListener('click', closeSidebar);
		sidebarBackdrop.addEventListener('click', closeSidebar);

		/* ── Date range apply ────────────────────────────────── */

		applyBtn.addEventListener('click', function () {
			var startDate = startInput.value;
			var endDate   = endInput.value;
			var today     = new Date().toISOString().slice(0, 10);
			dateValidation.style.display = 'none';

			if (startDate > endDate) {
				dateValidation.textContent = 'Start date must be before end date';
				dateValidation.style.display = 'block';
				return;
			}
			if (endDate > today) {
				dateValidation.textContent = 'End date cannot be in the future';
				dateValidation.style.display = 'block';
				return;
			}

			activeDateRange.startDate = startDate;
			activeDateRange.endDate   = endDate;
			allWidgetIds.forEach(function (id) { fetchWidget(id); });
		});

		/* ── Render shells & fetch ───────────────────────────── */

		layout.forEach(function (widgetId) {
			if (allWidgetIds.indexOf(widgetId) === -1) { return; }
			var shell = createWidgetShell(widgetId);
			if (visibilityState[widgetId] === false) { shell.style.display = 'none'; }
			grid.appendChild(shell);
		});

		// Ensure any widget not in saved layout still gets a shell
		allWidgetIds.forEach(function (widgetId) {
			if (layout.indexOf(widgetId) === -1) {
				var shell = createWidgetShell(widgetId);
				if (visibilityState[widgetId] === false) { shell.style.display = 'none'; }
				grid.appendChild(shell);
			}
		});

		layout.forEach(function (widgetId) {
			if (allWidgetIds.indexOf(widgetId) === -1) { return; }
			if (visibilityState[widgetId] === false) { return; }
			fetchWidget(widgetId);
		});

		allWidgetIds.forEach(function (widgetId) {
			if (layout.indexOf(widgetId) === -1 && visibilityState[widgetId] !== false) {
				fetchWidget(widgetId);
			}
		});

		initSortable(grid, saveLayoutAndVisibility);
	});

})();
