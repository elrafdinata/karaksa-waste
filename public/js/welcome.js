/* Halaman sambutan setelah login: ganti kalimat, bilah progres, lalu masuk ke tujuan. */
(function () {
  'use strict';

  var node = document.getElementById('kw-welcome-data');
  if (!node) { return; }
  var data;
  try { data = JSON.parse(node.textContent); } catch (e) { return; }

  var reduce = false;
  try { reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches; } catch (e) {}
  var total = reduce ? 2800 : 6000;
  document.documentElement.style.setProperty('--total', total + 'ms');

  var left = false;
  function go() {
    if (left) { return; }
    left = true;
    document.body.classList.add('is-leaving');
    setTimeout(function () { window.location.replace(data.next); }, 420);
  }

  /* Nama: huruf muncul satu per satu. */
  var nameEl = document.getElementById('kw-name');
  if (nameEl && data.name) {
    nameEl.textContent = '';
    Array.prototype.forEach.call(String(data.name), function (c, i) {
      var s = document.createElement('span');
      s.className = 'ch';
      s.style.setProperty('--i', i);
      s.textContent = c === ' ' ? ' ' : c;
      s.setAttribute('aria-hidden', 'true');
      nameEl.appendChild(s);
    });
  }

  /* Daun melayang. */
  var layer = document.getElementById('kw-particles');
  if (layer && !reduce) {
    var colors = ['#c8e28a', '#9ccc65', '#7fb069', '#e3f2b5', '#5f9c55'];
    var leaf = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19c0-8 5-14 14-14 0 9-6 14-14 14z"/></svg>';
    var count = window.innerWidth < 700 ? 12 : 20;
    for (var i = 0; i < count; i++) {
      var el = document.createElement('span');
      el.className = 'kw-leaf-fly';
      var st = el.style;
      st.setProperty('--x', (Math.random() * 100).toFixed(1) + '%');
      st.setProperty('--s', (14 + Math.random() * 22).toFixed(0) + 'px');
      st.setProperty('--c', colors[i % colors.length]);
      st.setProperty('--o', (0.18 + Math.random() * 0.32).toFixed(2));
      st.setProperty('--d', (9 + Math.random() * 9).toFixed(1) + 's');
      st.setProperty('--delay', '-' + (Math.random() * 14).toFixed(1) + 's');
      st.setProperty('--sx', ((Math.random() - 0.5) * 140).toFixed(0) + 'px');
      st.setProperty('--r', (3 + Math.random() * 4).toFixed(1) + 's');
      el.innerHTML = leaf;
      layer.appendChild(el);
    }
  }

  /* Kalimat: pilih beberapa secara acak lalu tampil bergantian. */
  var all = (data.quotes || []).slice();
  for (var k = all.length - 1; k > 0; k--) {
    var j = Math.floor(Math.random() * (k + 1));
    var t = all[k]; all[k] = all[j]; all[j] = t;
  }
  var quotes = all.slice(0, reduce ? 1 : 3);
  var qEl = document.getElementById('kw-quote-text');
  var dots = document.getElementById('kw-dots');
  var idx = 0;

  if (dots) {
    quotes.forEach(function () { dots.appendChild(document.createElement('i')); });
  }
  function showQuote(first) {
    if (!qEl || !quotes.length) { return; }
    function apply() {
      qEl.textContent = quotes[idx];
      if (dots) {
        Array.prototype.forEach.call(dots.children, function (d, n) { d.className = n === idx ? 'on' : ''; });
      }
      qEl.className = 'is-in';
      void qEl.offsetWidth;
      qEl.className = '';
    }
    if (first) { apply(); return; }
    qEl.className = 'is-out';
    setTimeout(apply, 480);
  }
  var firstDelay = reduce ? 0 : 1700;
  setTimeout(function () { showQuote(true); }, firstDelay);
  if (quotes.length > 1) {
    var span = (total - firstDelay - 500) / quotes.length;
    for (var q = 1; q < quotes.length; q++) {
      (function (n) {
        setTimeout(function () { idx = n; showQuote(false); }, firstDelay + span * n);
      })(q);
    }
  }

  /* Teks status mengikuti kemajuan. */
  var status = document.getElementById('kw-status');
  var steps = data.status || [];
  if (status && steps.length > 1) {
    setTimeout(function () { status.textContent = steps[1]; }, total * 0.45);
    if (steps.length > 2) { setTimeout(function () { status.textContent = steps[2]; }, total * 0.8); }
  }

  /* Masuk otomatis, atau lewati kapan saja. */
  setTimeout(go, total);
  var skip = document.getElementById('kw-skip');
  if (skip) { skip.addEventListener('click', function (e) { e.preventDefault(); go(); }); }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' || e.key === 'Escape' || e.key === ' ') { e.preventDefault(); go(); }
  });
})();
