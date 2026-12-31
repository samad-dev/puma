/* Puma Lubricants Price List — frontend
   REST: /wp-json/puma-lube/v1/list  */

(function () {
  'use strict';

  var cfg  = window.PLP_CONFIG || {};
  var root = document.getElementById('plp-app');
  if (!root || !cfg.endpoint) { return; }

  var mode      = root.getAttribute('data-mode') || 'both';
  var showLitre = mode !== 'pack';
  var showPack  = mode !== 'litre';

  var state = {
    search: '', category: cfg.category || '', pack: '',
    min_litre: '', max_litre: '', min_pack: '', max_pack: '',
    sort: 'id', dir: 'asc',
    page: 1,
    per_page: parseInt(cfg.perPage, 10) || 25
  };

  function pick(n) { return root.querySelector('[data-plp="' + n + '"]'); }

  var elRows   = pick('rows');
  var elPager  = pick('pager');
  var elCount  = pick('count');
  var elExport = pick('export');
  var elReset  = pick('reset');
  var elSearch = pick('search');
  var elCat    = pick('category');
  var elPackF  = pick('pack');
  var elPer    = pick('per_page');
  var wrap     = root.querySelector('.plp-tablewrap');
  var table    = root.querySelector('.plp-table');
  var thead    = table.querySelector('thead');
  var colspan  = parseInt(table.getAttribute('data-colspan'), 10) || 6;

  function queryString(extra) {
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
    wrap.classList.add('plp-loading');

    fetch(cfg.endpoint + '?' + queryString(), controller ? { signal: controller.signal } : {})
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res || res.ok !== true) { throw new Error((res && res.message) || 'Unknown error'); }
        render(res);
      })
      .catch(function (err) {
        if (err.name === 'AbortError') { return; }
        elRows.innerHTML = '<tr><td colspan="' + colspan + '" class="plp-empty">Data load nahi ho saka: '
          + esc(err.message) + '</td></tr>';
        elCount.textContent = 'Error';
      })
      .then(function () { wrap.classList.remove('plp-loading'); });
  }

  function render(res) {
    var s = res.stats || {};
    setStat('count', num(s.count));
    setStat('categories', s.categories ? 'in ' + s.categories + ' categor' + (s.categories === 1 ? 'y' : 'ies') : '');
    if (showLitre) {
      ['min', 'avg', 'max'].forEach(function (k) {
        setStat('litre-' + k, (s.price_litre && s.price_litre[k] != null) ? money(s.price_litre[k]) : '—');
      });
    }
    if (showPack) {
      ['min', 'max'].forEach(function (k) {
        setStat('pack-' + k, (s.price_pack && s.price_pack[k] != null) ? money(s.price_pack[k]) : '—');
      });
    }

    var from = res.total === 0 ? 0 : ((res.page - 1) * (state.per_page || res.total)) + 1;
    var to   = state.per_page ? Math.min(from + state.per_page - 1, res.total) : res.total;
    elCount.textContent = res.total
      ? 'Showing ' + num(from) + '–' + num(to) + ' of ' + num(res.total) + ' products'
      : 'Koi product match nahi hua';

    if (!res.data.length) {
      elRows.innerHTML = '<tr><td colspan="' + colspan + '" class="plp-empty">'
        + 'Is filter par koi product nahi mila.</td></tr>';
    } else {
      var terms = String(state.search).trim().split(/\s+/).filter(Boolean);
      var groupBy = (state.sort === 'id' || state.sort === 'category');
      var lastCat = null;
      var html = '';

      res.data.forEach(function (r) {
        if (groupBy && r.category && r.category !== lastCat) {
          html += '<tr class="plp-grouprow"><td colspan="' + colspan + '">' + esc(r.category) + '</td></tr>';
          lastCat = r.category;
        }
        // grouped view mein category banner mein hai, warna product ke neeche
        var sub = (!groupBy && r.category)
          ? '<span class="plp-cat">' + hl(r.category, terms) + '</span>' : '';

        html += '<tr>'
          + '<td class="plp-prod">' + hl(r.product, terms) + sub + '</td>'
          + '<td class="plp-c-api">' + (r.api ? '<span class="plp-tag">' + hl(r.api, terms) + '</span>' : '') + '</td>'
          + '<td class="plp-c-num plp-sku" data-label="Pack">' + litres(r.sku) + '</td>'
          + (showLitre ? '<td class="plp-c-num plp-litre" data-label="Rs/Litre">' + money(r.price_litre) + '</td>' : '')
          + (showPack  ? '<td class="plp-c-num plp-pack" data-label="Rs/Pack">' + money(r.price_pack) + '</td>' : '')
          + '</tr>';
      });

      elRows.innerHTML = html;
    }

    Array.prototype.forEach.call(root.querySelectorAll('th[data-sort]'), function (th) {
      if (th.getAttribute('data-sort') === state.sort) {
        th.setAttribute('aria-sort', state.dir === 'asc' ? 'ascending' : 'descending');
      } else {
        th.removeAttribute('aria-sort');
      }
    });

    pager(res.page, res.pages);
    if (elExport && cfg.export) { elExport.href = cfg.export + '?' + queryString(); }
  }

  function pager(page, pages) {
    if (pages <= 1) { elPager.innerHTML = ''; return; }

    var html = '<button type="button" data-page="' + (page - 1) + '"'
      + (page <= 1 ? ' disabled' : '') + '>‹ Prev</button>';

    pageList(page, pages).forEach(function (p) {
      html += (p === '…')
        ? '<span class="plp-gap">…</span>'
        : '<button type="button" data-page="' + p + '"' + (p === page ? ' aria-current="page"' : '') + '>' + p + '</button>';
    });

    html += '<button type="button" data-page="' + (page + 1) + '"'
      + (page >= pages ? ' disabled' : '') + '>Next ›</button>';
    elPager.innerHTML = html;
  }

  function pageList(page, pages) {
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
  function setStat(k, v) {
    var n = root.querySelector('[data-stat="' + k + '"]');
    if (n) { n.textContent = v; }
  }
  function money(v) {
    if (v == null) { return '—'; }
    return Number(v).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  function litres(v) {
    if (v == null) { return '—'; }
    var n = Number(v);
    return (Number.isInteger(n) ? n : n.toFixed(2).replace(/0+$/, '').replace(/\.$/, '')) + ' L';
  }
  function num(v) { return v == null ? '0' : Number(v).toLocaleString('en-US'); }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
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
      var a = arguments, c = this;
      clearTimeout(t);
      t = setTimeout(function () { fn.apply(c, a); }, ms);
    };
  }

  /* ---------- events ---------- */
  var later = debounce(function () { state.page = 1; load(); }, 260);

  if (elSearch) { elSearch.addEventListener('input', function () { state.search = this.value; later(); }); }
  if (elCat)    { elCat.addEventListener('change', function () { state.category = this.value; state.page = 1; load(); }); }
  if (elPackF)  { elPackF.addEventListener('change', function () { state.pack = this.value; state.page = 1; load(); }); }

  ['min_litre', 'max_litre', 'min_pack', 'max_pack'].forEach(function (k) {
    var i = pick(k);
    if (i) { i.addEventListener('input', function () { state[k] = this.value; later(); }); }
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
      state.search = ''; state.category = ''; state.pack = '';
      state.min_litre = state.max_litre = state.min_pack = state.max_pack = '';
      state.sort = 'id'; state.dir = 'asc'; state.page = 1;
      if (elSearch) { elSearch.value = ''; }
      if (elCat) { elCat.value = ''; }
      if (elPackF) { elPackF.value = ''; }
      ['min_litre', 'max_litre', 'min_pack', 'max_pack'].forEach(function (k) {
        var i = pick(k); if (i) { i.value = ''; }
      });
      load();
    });
  }

  thead.addEventListener('click', function (e) {
    var th = e.target.closest ? e.target.closest('th[data-sort]') : null;
    if (!th) { return; }
    var key = th.getAttribute('data-sort');
    if (state.sort === key) {
      state.dir = (state.dir === 'asc') ? 'desc' : 'asc';
    } else {
      state.sort = key;
      state.dir = (key === 'price_litre' || key === 'price_pack' || key === 'sku') ? 'desc' : 'asc';
    }
    state.page = 1;
    load();
  });

  elPager.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('button[data-page]') : null;
    if (!b || b.disabled) { return; }
    state.page = parseInt(b.getAttribute('data-page'), 10);
    load();
    root.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });

  if (state.category && elCat) { elCat.value = state.category; }
  load();
})();
