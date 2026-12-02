/* Toko KARAKSA: stok diperbarui otomatis; pesanan dikirim lewat WhatsApp pengurus. */
(function () {
  var grid = document.getElementById('tk-grid');
  if (!grid) { return; }
  var wa = grid.getAttribute('data-wa') || '';
  var live = document.querySelector('.tk-live'), label = document.getElementById('tk-status');
  function fmt(n, d) { return Number(n).toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d }); }

  function link(card) {
    var a = card.querySelector('.tk-order'); if (!a) { return; }
    var q = parseFloat(card.querySelector('input').value) || 0;
    var stock = parseFloat(card.getAttribute('data-stock')) || 0;
    var ok = wa && q > 0 && q <= stock;
    if (!ok) { a.setAttribute('aria-disabled', 'true'); a.removeAttribute('href'); a.textContent = q > stock && stock > 0 ? 'Melebihi stok' : (wa ? 'Pesan via WhatsApp' : 'Pesan via WhatsApp'); return; }
    a.removeAttribute('aria-disabled'); a.textContent = 'Pesan via WhatsApp';
    var msg = 'Halo KARAKSA WASTE, saya ingin memesan ' + card.getAttribute('data-name') + ' sebanyak ' + fmt(q, 1) + ' ' + card.getAttribute('data-unit') + '. Apakah masih tersedia?';
    a.href = 'https://wa.me/' + wa + '?text=' + encodeURIComponent(msg);
    a.target = '_blank';
  }
  function bind(card) {
    var input = card.querySelector('input');
    card.querySelector('.tk-qty').addEventListener('click', function (e) {
      var b = e.target.closest('button'); if (!b) { return; }
      var v = (parseFloat(input.value) || 0) + parseFloat(b.getAttribute('data-step')) * 0.5;
      input.value = Math.max(0.5, v);
      link(card);
    });
    input.addEventListener('input', function () { link(card); });
    link(card);
  }
  [].forEach.call(grid.querySelectorAll('.tk-card'), bind);

  function update(data) {
    data.items.forEach(function (it) {
      var card = grid.querySelector('[data-key="' + it.key + '"]');
      if (!card) { location.reload(); return; }
      card.setAttribute('data-stock', it.stock); card.setAttribute('data-price', it.price);
      card.classList.toggle('out', !it.available);
      card.querySelector('.badge').textContent = it.available ? 'Tersedia' : 'Habis';
      card.querySelector('.tk-stock b').textContent = fmt(it.stock, 1);
      var p = card.querySelector('.tk-price');
      p.innerHTML = it.price > 0 ? 'Rp ' + fmt(it.price, 0) + '<small>/' + it.unit + '</small>' : '<small>Harga hubungi pengurus</small>';
      link(card);
    });
    live.classList.remove('err');
    label.textContent = 'Stok langsung · diperbarui ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
  }
  function refresh() {
    if (document.hidden || !window.fetch) { return; }
    fetch('/toko/stok', { headers: { 'Accept': 'application/json' }, credentials: 'omit', cache: 'no-store' })
      .then(function (r) { return r.ok ? r.json() : Promise.reject(); })
      .then(update)
      .catch(function () { live.classList.add('err'); label.textContent = 'Menyambung ulang…'; });
  }
  setInterval(refresh, 15000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) { refresh(); } });
  refresh();
})();
