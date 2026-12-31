/* Puma Pump Prices — frontend
   WP REST endpoint: /wp-json/puma-pumps/v1/list  */

(function () {
  'use strict';

  var cfg = window.PPP_CONFIG || {};
  var root = document.getElementById('ppp-app');
  if (!root || !cfg.endpoint) { return; }

  var state = {
    search: cfg.search || '',
    city: cfg.city || '',
    min_hsd: '', max_hsd: '', min_pmg: '', max_pmg: '',
    sort: 'sno', dir: 'asc',
    page: 1,
    per_page: parseInt(cfg.perPage, 10) || 25
  };

  function pick(name) { return root.querySelector('[data-ppp="' + name + '"]'); }

  var elRows   = pick('rows');
  var elPager  = pick('pager');
  var elCount  = pick('count');
  var elExport = pick('export');
  var elReset  = pick('reset');
  var elSearch = pick('search');
  var elCity   = pick('city');
  var elPer    = pick('per_page');
  var wrap     = root.querySelector('.ppp-tablewrap');
  var thead    = root.querySelector('.ppp-table thead');

  function query(extra) {
    var p = new URLSearchParams();
    Object.keys(state).forEach(function (k) {
      if (state[k] !== '' && state[k] !== null) { p.set(k, state[k]); }
    });
    if (extra) { Object.keys(extra).forEach(function (k) { p.set(k, extra[k]); }); }
    return p.toString();
  }

  var controller = null;

  function load() {
    if (controller && controller.abort) { controller.abort(); }
    controller = (typeof AbortController !== 'undefined') ? new AbortController() : null;
    wrap.classList.add('ppp-loading');

    var opts = controller ? { signal: controller.signal } : {};

    fetch(cfg.endpoint + '?' + query(), opts)
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res || res.ok !== true) {
          throw new Error((res && res.message) || 'Unknown error');
        }
        render(res);
      })
      .catch(function (err) {
        if (err.name === 'AbortError') { return; }
        elRows.innerHTML = '<tr><td colspan="6" class="ppp-empty">Could not load data: '
          + esc(err.message) + '</td></tr>';
        elCount.textContent = 'Error';
      })
      .then(function () { wrap.classList.remove('ppp-loading'); });
  }

  function render(res) {
    var s = res.stats || {};
    setStat('count', num(s.count));
    ['hsd', 'pmg'].forEach(function (f) {
      ['min', 'avg', 'max'].forEach(function (k) {
        setStat(f + '-' + k, (s[f] && s[f][k] != null) ? money(s[f][k]) : '—');
      });
    });

    var from = res.total === 0 ? 0 : ((res.page - 1) * (state.per_page || res.total)) + 1;
    var to = state.per_page ? Math.min(from + state.per_page - 1, res.total) : res.total;
    elCount.textContent = res.total
      ? 'Showing ' + num(from) + '–' + num(to) + ' of ' + num(res.total) + ' stations'
      : 'No stations match your filters';

    if (!res.data.length) {
      elRows.innerHTML = '<tr><td colspan="6" class="ppp-empty">No stations match your filters. Try removing one.</td></tr>';
    } else {
      var terms = String(state.search).trim().split(/\s+/).filter(Boolean);
      elRows.innerHTML = res.data.map(function (r) {
        return '<tr>'
          + '<td class="ppp-c-sno">' + r.sno + '</td>'
          + '<td class="ppp-name">' + hl(r.name, terms) + '</td>'
          + '<td class="ppp-addr">' + hl(r.address, terms) + '</td>'
          + '<td class="ppp-city">' + hl(r.city, terms) + '</td>'
          + '<td class="ppp-c-num ppp-hsd" data-label="HSD">' + money(r.hsd) + '</td>'
          + '<td class="ppp-c-num ppp-pmg" data-label="PMG">' + money(r.pmg) + '</td>'
          + '</tr>';
      }).join('');
    }

    Array.prototype.forEach.call(root.querySelectorAll('th[data-sort]'), function (th) {
      if (th.getAttribute('data-sort') === state.sort) {
        th.setAttribute('aria-sort', state.dir === 'asc' ? 'ascending' : 'descending');
      } else {
        th.removeAttribute('aria-sort');
      }
    });

    pager(res.page, res.pages);
    if (elExport && cfg.export) { elExport.href = cfg.export + '?' + query(); }
  }

  function pager(page, pages) {
    if (pages <= 1) { elPager.innerHTML = ''; return; }

    var html = '<button type="button" data-page="' + (page - 1) + '"'
      + (page <= 1 ? ' disabled' : '') + '>\u2039 Prev</button>';

    list(page, pages).forEach(function (p) {
      html += (p === '…')
        ? '<span class="ppp-gap">…</span>'
        : '<button type="button" data-page="' + p + '"'
          + (p === page ? ' aria-current="page"' : '') + '>' + p + '</button>';
    });

    html += '<button type="button" data-page="' + (page + 1) + '"'
      + (page >= pages ? ' disabled' : '') + '>Next \u203a</button>';

    elPager.innerHTML = html;
  }

  function list(page, pages) {
    var out = [], i;
    if (pages <= 9) { for (i = 1; i <= pages; i++) { out.push(i); } return out; }
    out.push(1);
    if (page > 4) { out.push('…'); }
    for (i = Math.max(2, page - 2); i <= Math.min(pages - 1, page + 2); i++) { out.push(i); }
    if (page < pages - 3) { out.push('…'); }
    out.push(pages);
    return out;
  }

  /* ---------- helpers ---------- */
  function setStat(key, val) {
    var n = root.querySelector('[data-stat="' + key + '"]');
    if (n) { n.textContent = val; }
  }
  function money(v) { return (v == null) ? '—' : Number(v).toFixed(2); }
  function num(v) { return (v == null) ? '0' : Number(v).toLocaleString('en-US'); }
  function esc(str) {
    return String(str == null ? '' : str).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function hl(text, terms) {
    var out = esc(text);
    terms.forEach(function (t) {
      if (t.length < 2) { return; }
      var re = new RegExp('(' + t.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'ig');
      out = out.replace(re, '<mark>$1</mark>');
    });
    return out;
  }
  function debounce(fn, ms) {
    var t;
    return function () {
      var args = arguments, ctx = this;
      clearTimeout(t);
      t = setTimeout(function () { fn.apply(ctx, args); }, ms);
    };
  }

  /* ---------- events ---------- */
  var later = debounce(function () { state.page = 1; load(); }, 260);

  if (elSearch) {
    elSearch.value = state.search;
    elSearch.addEventListener('input', function () { state.search = this.value; later(); });
  }
  if (elCity) {
    elCity.addEventListener('change', function () { state.city = this.value; state.page = 1; load(); });
  }
  ['min_hsd', 'max_hsd', 'min_pmg', 'max_pmg'].forEach(function (k) {
    var input = pick(k);
    if (input) {
      input.addEventListener('input', function () { state[k] = this.value; later(); });
    }
  });
  if (elPer) {
    elPer.addEventListener('change', function () {
      state.per_page = parseInt(this.value, 10);
      state.page = 1;
      load();
    });
  }
  if (elReset) {
    elReset.addEventListener('click', function () {
      state.search = ''; state.city = '';
      state.min_hsd = state.max_hsd = state.min_pmg = state.max_pmg = '';
      state.sort = 'sno'; state.dir = 'asc'; state.page = 1;
      if (elSearch) { elSearch.value = ''; }
      if (elCity) { elCity.value = ''; }
      ['min_hsd', 'max_hsd', 'min_pmg', 'max_pmg'].forEach(function (k) {
        var i = pick(k); if (i) { i.value = ''; }
      });
      load();
    });
  }
  if (thead) {
    thead.addEventListener('click', function (e) {
      var th = e.target.closest ? e.target.closest('th[data-sort]') : null;
      if (!th) { return; }
      var key = th.getAttribute('data-sort');
      if (state.sort === key) {
        state.dir = (state.dir === 'asc') ? 'desc' : 'asc';
      } else {
        state.sort = key;
        state.dir = (key === 'hsd' || key === 'pmg') ? 'desc' : 'asc';
      }
      state.page = 1;
      load();
    });
  }
  elPager.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('button[data-page]') : null;
    if (!b || b.disabled) { return; }
    state.page = parseInt(b.getAttribute('data-page'), 10);
    load();
    root.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });

  load();
})();
