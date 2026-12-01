(function hubMobileNav() {
    var body = document.body;
    if (!body.classList.contains('hub-app')) {
        return;
    }
    var open = function () { body.classList.add('hub-nav-open'); };
    var close = function () { body.classList.remove('hub-nav-open'); };
    var toggle = function () { body.classList.toggle('hub-nav-open'); };
    document.querySelectorAll('.hub-nav-toggle').forEach(function (btn) {
        btn.addEventListener('click', toggle);
    });
    document.querySelectorAll('.hub-nav-backdrop').forEach(function (el) {
        el.addEventListener('click', close);
    });
    document.querySelectorAll('.hub-app .solqam-sidebar a[href]').forEach(function (a) {
        a.addEventListener('click', function () {
            if (window.matchMedia('(max-width: 991.98px)').matches) {
                close();
            }
        });
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            close();
        }
    });
    window.addEventListener('resize', function () {
        if (window.matchMedia('(min-width: 992px)').matches) {
            close();
        }
    });
})();

(function hubSidebarNavSearch() {
    var sidebar = document.querySelector('.hub-app .solqam-sidebar');
    var input = document.getElementById('hubNavSearch');
    var clearBtn = document.getElementById('hubNavSearchClear');
    var scroller = document.querySelector('.hub-app .sidebar-scroll');
    if (!sidebar || !input || !scroller) {
        return;
    }
    var nodes = Array.prototype.slice.call(scroller.querySelectorAll('.hub-nav-label, .nav-item'));
    var empty = document.createElement('p');
    empty.className = 'hub-nav-empty d-none mb-0';
    empty.textContent = 'No menu item matches.';
    scroller.appendChild(empty);

    var apply = function () {
        var q = (input.value || '').trim().toLowerCase();
        if (clearBtn) {
            clearBtn.classList.toggle('d-none', q === '');
        }
        var visibleItems = 0;
        nodes.forEach(function (node) {
            if (!node.classList.contains('nav-item')) {
                return;
            }
            var labelEl = node.querySelector('.label');
            var label = ((labelEl && labelEl.textContent) || node.textContent || '').replace(/\s+/g, ' ').trim().toLowerCase();
            var href = '';
            var link = node.querySelector('a[href]');
            if (link) {
                href = (link.getAttribute('href') || '').toLowerCase();
            }
            var match = q === '' || label.indexOf(q) !== -1 || href.indexOf(q) !== -1;
            node.classList.toggle('hub-nav-filtered-out', !match);
            if (match) {
                visibleItems += 1;
            }
        });
        var pendingLabel = null;
        var sectionHasMatch = false;
        var flushLabel = function () {
            if (pendingLabel) {
                pendingLabel.classList.toggle('hub-nav-filtered-out', q !== '' && !sectionHasMatch);
            }
        };
        nodes.forEach(function (node) {
            if (node.classList.contains('hub-nav-label')) {
                flushLabel();
                pendingLabel = node;
                sectionHasMatch = false;
                return;
            }
            if (!node.classList.contains('hub-nav-filtered-out')) {
                sectionHasMatch = true;
            }
        });
        flushLabel();
        empty.classList.toggle('d-none', q === '' || visibleItems > 0);
        if (q !== '') {
            scroller.scrollTop = 0;
        }
    };

    input.addEventListener('input', apply);
    input.addEventListener('search', apply);
    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            input.value = '';
            apply();
            input.focus();
        });
    }
    input.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter') {
            return;
        }
        e.preventDefault();
        var hits = nodes.filter(function (node) {
            return node.classList.contains('nav-item') && !node.classList.contains('hub-nav-filtered-out');
        });
        var link = hits.length ? hits[0].querySelector('a[href]') : null;
        if (link) {
            link.click();
        }
    });
})();

(function persistHubSidebarScroll() {
    var el = document.querySelector('.hub-app .sidebar-scroll');
    if (!el) {
        return;
    }
    var key = 'solqam.sidebarScroll.' + (document.body.classList.contains('admin-hub') ? 'admin' : (document.body.classList.contains('dukandar-hub') ? 'merchant' : 'seller'));
    var save = function () {
        try {
            sessionStorage.setItem(key, String(el.scrollTop));
        } catch (e) {}
    };
    try {
        var saved = sessionStorage.getItem(key);
        if (saved !== null) {
            el.scrollTop = parseInt(saved, 10) || 0;
        }
    } catch (e) {}
    el.addEventListener('scroll', save, { passive: true });
    document.querySelectorAll('.solqam-sidebar a[href]').forEach(function (a) {
        a.addEventListener('click', save);
    });
    window.addEventListener('pagehide', save);
})();

(function () {
    const search = document.getElementById('hubPageSearch');
    const exportBtn = document.getElementById('hubExcelExport');
    const content = document.querySelector('.hub-content');
    if (!content) return;

    let hint = document.getElementById('hubSearchHint');
    if (!hint) {
        hint = document.createElement('p');
        hint.id = 'hubSearchHint';
        hint.className = 'small text-muted mb-3 d-none';
        content.insertBefore(hint, content.firstChild);
    }

    function cellText(el) {
        if (!el) return '';
        const clone = el.cloneNode(true);
        clone.querySelectorAll('script, style, button, input, select, textarea, canvas, svg, .btn').forEach(function (n) {
            n.remove();
        });
        return (clone.innerText || clone.textContent || '').replace(/\s+/g, ' ').trim();
    }

    function escapeHtml(s) {
        return String(s)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function searchableBlocks() {
        const set = [];
        content.querySelectorAll('table tbody tr').forEach(function (el) { set.push(el); });
        content.querySelectorAll('.list-group-item, .ops-stat, .kpi-tile, .command-panel, .card-custom, .console-card').forEach(function (el) {
            if (el.querySelector('table')) return;
            set.push(el);
        });
        return set;
    }

    function isPlaceholderRow(tr) {
        const tds = tr.querySelectorAll('td');
        if (tds.length === 1 && tds[0].hasAttribute('colspan')) {
            const t = (tds[0].innerText || '').trim().toLowerCase();
            return t === '' || t.indexOf('no ') === 0 || t.indexOf('yet') !== -1;
        }
        return (tr.innerText || '').trim() === '';
    }

    function recordTotal() {
        const tables = content.querySelectorAll('table tbody');
        let n = 0;
        let hasRows = false;
        tables.forEach(function (tb) {
            tb.querySelectorAll('tr').forEach(function (tr) {
                hasRows = true;
                if (tr.classList.contains('hub-search-hide')) return;
                if (isPlaceholderRow(tr)) return;
                n++;
            });
        });
        if (!hasRows) {
            searchableBlocks().forEach(function (el) {
                if (!el.classList.contains('hub-search-hide')) n++;
            });
        }
        return n;
    }

    function paintTotal() {
        const badge = document.getElementById('hubTotalBadge');
        if (!badge) return;
        badge.textContent = 'Total: ' + recordTotal();
    }

    function haystack(el) {
        if (el._hubHay) return el._hubHay;
        const extra = el.getAttribute('data-search') || '';
        el._hubHay = (cellText(el) + ' ' + extra).toLowerCase().replace(/[\s\-_]+/g, ' ').trim();
        return el._hubHay;
    }

    function urlQ() {
        try {
            return (new URLSearchParams(window.location.search).get('q') || '').trim();
        } catch (e) {
            return '';
        }
    }

    function searchTokens() {
        const q = (search && search.value ? search.value : '').trim().toLowerCase();
        if (q === '') return [];
        return q.split(/[\s,\/]+/).filter(function (t) { return t.length > 0; });
    }

    function applyClientFilter() {
        const toks = searchTokens();
        searchableBlocks().forEach(function (el) {
            if (toks.length === 0) {
                el.classList.remove('hub-search-hide');
                return;
            }
            const hay = haystack(el);
            let ok = true;
            for (let i = 0; i < toks.length; i++) {
                if (hay.indexOf(toks[i]) === -1) {
                    ok = false;
                    break;
                }
            }
            el.classList.toggle('hub-search-hide', !ok);
        });
        applySearchHint();
    }

    function applySearchHint() {
        const q = (search && search.value ? search.value : '').trim();
        if (q === '') {
            hint.classList.add('d-none');
            hint.textContent = '';
        } else {
            hint.classList.remove('d-none');
            hint.textContent = 'Showing matches for “' + q + '”';
        }
        paintTotal();
    }

    function submitHubSearch() {
        const form = document.getElementById('hubPageSearchForm');
        if (!form || !search) return;
        applyClientFilter();
        const next = search.value.trim();
        if (next === urlQ()) {
            return;
        }
        form.submit();
    }

    function fileStub() {
        const h = document.querySelector('.hub-topbar h5');
        const raw = (h ? h.textContent : document.title) || 'solqam-export';
        return raw.replace(/[^\w\-]+/g, '_').replace(/_+/g, '_').replace(/^_|_$/g, '').slice(0, 70) || 'solqam_page';
    }

    function sheetWrap(inner) {
        return '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">'
            + '<head><meta charset="UTF-8"></head><body>' + inner + '</body></html>';
    }

    function htmlTable(headers, rows) {
        if (!rows.length && !headers.length) return '';
        let html = '<table border="1">';
        if (headers.length) {
            html += '<tr>';
            headers.forEach(function (h) { html += '<th>' + escapeHtml(h) + '</th>'; });
            html += '</tr>';
        }
        rows.forEach(function (row) {
            html += '<tr>';
            row.forEach(function (cell) { html += '<td>' + escapeHtml(cell) + '</td>'; });
            html += '</tr>';
        });
        html += '</table>';
        return html;
    }

    function productUrl(tr) {
        if (!tr) return '';
        if (tr.dataset && tr.dataset.productUrl) return tr.dataset.productUrl.trim();
        const a = tr.querySelector('a[href*="/product/"]');
        return a && a.href ? a.href : '';
    }

    function productImage(tr) {
        if (!tr) return '';
        if (tr.dataset && tr.dataset.productImage) return tr.dataset.productImage.trim();
        const img = tr.querySelector('img');
        if (!img || !img.src) return '';
        if (/placeholder|data:image/i.test(img.src)) return '';
        return img.src;
    }

    function tablesToHtml() {
        const parts = [];
        content.querySelectorAll('table').forEach(function (table) {
            const heads = Array.from(table.querySelectorAll('thead th, thead td')).map(cellText);
            const packed = [];
            let hasUrl = false;
            let hasImage = false;
            table.querySelectorAll('tbody tr').forEach(function (tr) {
                const cells = Array.from(tr.children)
                    .filter(function (c) { return c.tagName === 'TD' || c.tagName === 'TH'; })
                    .map(cellText);
                if (cells.join('').trim() === '') return;
                const url = productUrl(tr);
                const image = productImage(tr);
                if (url) hasUrl = true;
                if (image) hasImage = true;
                packed.push({ cells: cells, url: url, image: image });
            });
            if (!table.querySelector('tbody')) {
                Array.from(table.rows).forEach(function (tr, i) {
                    if (i === 0 && heads.length) return;
                    const cells = Array.from(tr.cells).map(cellText);
                    if (cells.join('').trim() === '') return;
                    const url = productUrl(tr);
                    const image = productImage(tr);
                    if (url) hasUrl = true;
                    if (image) hasImage = true;
                    packed.push({ cells: cells, url: url, image: image });
                });
            }
            if (heads.length && /^(actions?|moderation)$/i.test(heads[heads.length - 1])) {
                heads.pop();
                packed.forEach(function (row) {
                    if (row.cells.length > heads.length) row.cells.pop();
                });
            }
            if (hasUrl) {
                heads.push('Product URL');
            }
            if (hasImage) {
                heads.push('Image URL');
            }
            const rows = packed.map(function (row) {
                let cells = row.cells.slice();
                if (hasUrl) cells.push(row.url || '');
                if (hasImage) cells.push(row.image || '');
                return cells;
            });
            const chunk = htmlTable(heads, rows);
            if (chunk) parts.push(chunk);
        });
        return parts;
    }

    function statsToHtml() {
        const rows = [];
        content.querySelectorAll('.ops-stat, .kpi-tile').forEach(function (box) {
            const label = (box.querySelector('span') ? box.querySelector('span').innerText : '').trim();
            const value = (box.querySelector('strong') ? box.querySelector('strong').innerText : cellText(box)).trim();
            const extra = (box.querySelector('em') ? box.querySelector('em').innerText : '').trim();
            if (label || value) rows.push([label, value, extra]);
        });
        return rows.length ? htmlTable(['Metric', 'Value', 'Note'], rows) : '';
    }

    function listsToHtml() {
        const rows = [];
        content.querySelectorAll('.list-group-item').forEach(function (item) {
            const t = cellText(item);
            if (t) rows.push([t]);
        });
        content.querySelectorAll('dl').forEach(function (dl) {
            const dts = dl.querySelectorAll('dt');
            const dds = dl.querySelectorAll('dd');
            dts.forEach(function (dt, i) {
                rows.push([cellText(dt), cellText(dds[i])]);
            });
        });
        return rows.length ? htmlTable(['Item', 'Detail'], rows) : '';
    }

    function cardsToHtml() {
        const rows = [];
        content.querySelectorAll('.card-custom, .console-card, .command-panel, .sf-panel, .card').forEach(function (card) {
            if (card.querySelector('table')) return;
            const titleEl = card.querySelector('h4, h5, h6, .fw-bold');
            const title = titleEl ? cellText(titleEl) : '';
            const body = cellText(card);
            if (body.length < 3) return;
            rows.push([title, body.slice(0, 2000)]);
        });
        return rows.length ? htmlTable(['Section', 'Details'], rows) : '';
    }

    function buildSheet() {
        const parts = tablesToHtml();
        const stats = statsToHtml();
        if (stats) parts.unshift(stats);
        const lists = listsToHtml();
        if (lists) parts.push(lists);
        if (!parts.length) {
            const cards = cardsToHtml();
            if (cards) parts.push(cards);
        }
        if (!parts.length) {
            const blob = cellText(content);
            if (blob) parts.push(htmlTable(['Page content'], [[blob.slice(0, 8000)]]));
        }
        if (!parts.length) return '';
        return sheetWrap(parts.join('<br/><br/>'));
    }

    function downloadExcel() {
        const html = buildSheet();
        if (!html) {
            alert('No data found on this page to export.');
            return;
        }
        const blob = new Blob(['\uFEFF' + html], { type: 'application/vnd.ms-excel;charset=utf-8;' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = fileStub() + '.xls';
        document.body.appendChild(a);
        a.click();
        setTimeout(function () {
            URL.revokeObjectURL(a.href);
            a.remove();
        }, 800);
    }

    if (search) {
        search.addEventListener('input', applyClientFilter);
        search.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                search.value = '';
                applyClientFilter();
            }
        });
        applyClientFilter();
    }
    if (exportBtn) {
        exportBtn.addEventListener('click', downloadExcel);
    }
    paintTotal();
})();
