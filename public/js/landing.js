/* Halaman depan KARAKSA WASTE: muncul saat digulir, hitung naik angka, daun melayang (CSS), data langsung. */
(function () {
  'use strict';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* Navigasi: garis bawah saat digulir */
  var nav = document.querySelector('.lp-nav');
  var ticking = false;
  function onScroll() {
    if (ticking) { return; }
    ticking = true;
    requestAnimationFrame(function () { if (nav) { nav.classList.toggle('scrolled', window.scrollY > 12); } ticking = false; });
  }
  window.addEventListener('scroll', onScroll, { passive: true }); onScroll();

  /* Muncul saat terlihat */
  var items = [].slice.call(document.querySelectorAll('.reveal'));
  if (!('IntersectionObserver' in window) || reduce) {
    items.forEach(function (el) { el.classList.add('in'); });
  } else {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
    }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
    items.forEach(function (el) { io.observe(el); });
  }

  /* Angka: hitung naik, dan animasikan perubahan saat data baru datang */
  function fmt(n, dec) { return n.toLocaleString('id-ID', { minimumFractionDigits: dec, maximumFractionDigits: dec }); }
  function show(el, v) {
    var dec = parseInt(el.getAttribute('data-dec'), 10) || 0;
    el.textContent = (el.getAttribute('data-prefix') || '') + fmt(v, dec);
  }
  function tween(el, to) {
    var from = parseFloat(el.getAttribute('data-now')) || 0;
    el.setAttribute('data-now', String(to));
    if (reduce || from === to) { show(el, to); return; }
    var start = null, dur = 1400;
    function step(t) {
      if (start === null) { start = t; }
      var p = Math.min(1, (t - start) / dur), e = 1 - Math.pow(1 - p, 3);
      show(el, from + (to - from) * e);
      if (p < 1) { requestAnimationFrame(step); }
    }
    requestAnimationFrame(step);
  }
  var counters = [].slice.call(document.querySelectorAll('[data-count]'));
  function start(el) { tween(el, parseFloat(el.getAttribute('data-count')) || 0); }
  if ('IntersectionObserver' in window) {
    var co = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) { if (e.isIntersecting) { start(e.target); co.unobserve(e.target); } });
    }, { threshold: 0.4 });
    counters.forEach(function (el) { co.observe(el); });
  } else { counters.forEach(start); }

  /* Daun melayang: elemen CSS (hanya transform/opacity, ringan untuk HP) */
  var box = document.getElementById('lp-leaves');
  if (box && !reduce) {
    var n = window.innerWidth < 700 ? 8 : 14, colors = ['#c8e28a', '#9fd36a', '#7fd68a', '#e3f5b0'];
    for (var i = 0; i < n; i++) {
      var l = document.createElement('i');
      l.style.setProperty('--x', (Math.random() * 100).toFixed(1) + '%');
      l.style.setProperty('--s', (8 + Math.random() * 12).toFixed(0) + 'px');
      l.style.setProperty('--c', colors[i % colors.length]);
      l.style.setProperty('--t', (16 + Math.random() * 18).toFixed(1) + 's');
      l.style.setProperty('--w', (-Math.random() * 30).toFixed(1) + 's');
      l.style.setProperty('--dx', ((Math.random() - 0.5) * 120).toFixed(0) + 'px');
      box.appendChild(l);
    }
  }

  /* Data langsung: ambil ringkasan terbaru tiap 60 detik selagi halaman terlihat */
  function get(obj, path) { return path.split('.').reduce(function (o, k) { return o == null ? o : o[k]; }, obj); }
  function render(data) {
    [].forEach.call(document.querySelectorAll('[data-live]'), function (el) {
      var v = get(data, el.getAttribute('data-live'));
      if (typeof v === 'number') { el.setAttribute('data-count', String(v)); tween(el, v); }
    });
    ['lele', 'maggot'].forEach(function (k) {
      var card = document.querySelector('[data-sale="' + k + '"]'), d = data.sales && data.sales[k];
      if (!card || !d) { return; }
      var max = Math.max.apply(null, [1].concat(d.months.map(function (m) { return m.v; })));
      [].forEach.call(card.querySelectorAll('.bars span'), function (sp, i) {
        if (d.months[i]) { sp.style.setProperty('--h', Math.round(d.months[i].v / max * 100) + '%'); }
      });
    });
    var ul = document.getElementById('lp-recent'), rows = data.sales && data.sales.recent;
    if (ul && rows) {
      while (ul.firstChild) { ul.removeChild(ul.firstChild); }
      if (!rows.length) {
        var e = document.createElement('li'); e.className = 'empty'; e.textContent = 'Belum ada penjualan tercatat.'; ul.appendChild(e);
      }
      rows.forEach(function (r) {
        var li = document.createElement('li');
        [['dt', r.date], ['it', r.item], ['qt', r.qty], ['pr', r.price]].forEach(function (c) {
          var sp = document.createElement('span'); sp.className = c[0]; sp.textContent = c[1]; li.appendChild(sp);
        });
        ul.appendChild(li);
      });
    }
  }
  function refresh() {
    if (document.hidden || !window.fetch) { return; }
    fetch('/ringkasan-publik', { headers: { 'Accept': 'application/json' }, credentials: 'omit' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) { if (d) { render(d); } })
      .catch(function () {});
  }
  setInterval(refresh, 60000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) { refresh(); } });
})();
