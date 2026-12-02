/* Notifikasi di ikon lonceng: cek berkala, lalu bunyi + getar + spanduk saat ada yang baru.
   Dipakai di web dan di dalam APK (WebView). */
(function () {
  'use strict';

  var sync = document.getElementById('kw-bell-sync');
  if (!sync || !window.fetch) { return; }

  var url = sync.getAttribute('data-url');
  var soundUrl = sync.getAttribute('data-sound');
  var seen = parseInt(sync.getAttribute('data-seen'), 10) || 0;
  var INTERVAL = 20000;
  var KEY = 'kw-notify-sound';

  /* ---------- Pengaturan suara (per perangkat) ---------- */
  function soundOn() {
    try { return window.localStorage.getItem(KEY) !== 'off'; } catch (e) { return true; }
  }
  function renderToggles() {
    var on = soundOn();
    Array.prototype.forEach.call(document.querySelectorAll('[data-kw-sound-toggle]'), function (btn) {
      btn.setAttribute('aria-pressed', on ? 'true' : 'false');
      var label = btn.querySelector('[data-kw-sound-state]');
      if (label) { label.textContent = btn.getAttribute(on ? 'data-on-text' : 'data-off-text'); }
    });
  }

  /* ---------- Suara ---------- */
  var audio = null;
  function getAudio() {
    if (!audio) {
      audio = new Audio(soundUrl);
      audio.preload = 'auto';
      audio.volume = 0.9;
    }
    return audio;
  }
  // Browser biasa baru mengizinkan suara setelah pengguna menyentuh halaman sekali.
  function unlock() {
    try {
      var a = getAudio();
      a.muted = true;
      var p = a.play();
      if (p && p.then) {
        p.then(function () { a.pause(); a.currentTime = 0; a.muted = false; })
          .catch(function () { a.muted = false; });
      } else { a.muted = false; }
    } catch (e) {}
    document.removeEventListener('pointerdown', unlock, true);
    document.removeEventListener('keydown', unlock, true);
  }
  document.addEventListener('pointerdown', unlock, true);
  document.addEventListener('keydown', unlock, true);

  function play() {
    if (!soundOn()) { return; }
    try {
      var a = getAudio();
      a.muted = false;
      a.currentTime = 0;
      var p = a.play();
      if (p && p.catch) { p.catch(function () {}); }
    } catch (e) {}
    // Di dalam APK: getar singkat lewat aplikasi.
    if (window.KarakasaApp && window.KarakasaApp.postMessage) {
      try { window.KarakasaApp.postMessage('notify'); } catch (e) {}
    }
  }

  /* ---------- Lencana lonceng ---------- */
  function setBadge(n) {
    Array.prototype.forEach.call(document.querySelectorAll('[data-kw-badge]'), function (el) {
      el.textContent = n > 99 ? '99+' : String(n);
      el.classList.toggle('flex', n > 0);
      el.classList.toggle('hidden', n <= 0);
    });
  }

  /* ---------- Spanduk ---------- */
  function toast(n) {
    var el = document.createElement('a');
    el.href = n.url || '#';
    el.setAttribute('role', 'status');
    el.style.cssText = 'position:fixed;right:16px;bottom:16px;z-index:90;max-width:min(92vw,360px);' +
      'display:block;text-decoration:none;color:#f1f5e4;background:#14301d;border:1px solid rgba(200,226,138,.4);' +
      'border-radius:16px;padding:12px 16px;box-shadow:0 18px 40px rgba(0,0,0,.35);font:14px/1.35 system-ui,sans-serif;' +
      'opacity:0;transform:translateY(16px);transition:opacity .35s ease,transform .35s ease';
    var title = document.createElement('strong');
    title.style.cssText = 'display:block;font-weight:600';
    title.textContent = n.title || '';
    var meta = document.createElement('span');
    meta.style.cssText = 'display:block;font-size:12px;opacity:.75;margin-top:2px';
    meta.textContent = n.category || '';
    el.appendChild(title);
    el.appendChild(meta);
    document.body.appendChild(el);
    requestAnimationFrame(function () { el.style.opacity = '1'; el.style.transform = 'none'; });
    setTimeout(function () {
      el.style.opacity = '0';
      el.style.transform = 'translateY(16px)';
      setTimeout(function () { if (el.parentNode) { el.parentNode.removeChild(el); } }, 400);
    }, 7000);
  }

  /* ---------- Pengecekan berkala ---------- */
  var timer = null;
  var busy = false;

  function stop() { if (timer) { clearInterval(timer); timer = null; } }

  function poll() {
    if (busy || document.hidden) { return; }
    busy = true;
    fetch(url, {
      credentials: 'same-origin',
      cache: 'no-store',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (r) {
      if (r.status === 401 || r.status === 419) { stop(); window.location.reload(); return null; }
      if (r.status === 403) { stop(); return null; }
      return r.ok ? r.json() : null;
    }).then(function (d) {
      if (!d) { return; }
      setBadge(d.unread || 0);
      var maxId = d.max_id || 0;
      if (d.latest && d.latest.id > seen) {
        play();
        toast(d.latest);
      }
      if (maxId > seen) { seen = maxId; }
    }).catch(function () {}).then(function () { busy = false; });
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest ? e.target.closest('[data-kw-sound-toggle]') : null;
    if (!btn) { return; }
    try { window.localStorage.setItem(KEY, soundOn() ? 'off' : 'on'); } catch (err) {}
    renderToggles();
    if (soundOn()) { play(); }
  });

  document.addEventListener('visibilitychange', function () { if (!document.hidden) { poll(); } });

  renderToggles();
  timer = setInterval(poll, INTERVAL);
})();
