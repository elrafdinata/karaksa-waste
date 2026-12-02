<article class="tk-card {{ $it['available'] ? '' : 'out' }}" data-key="{{ $it['key'] }}" data-name="{{ $it['name'] }}" data-unit="{{ $it['unit'] }}" data-stock="{{ $it['stock'] }}" data-price="{{ $it['price'] }}">
    <div class="tk-ico">{{ $it['key'] === 'lele' ? '🐟' : '🪱' }}</div>
    <h2>{{ $it['name'] }}</h2>
    <p class="tk-price">@if ($it['price'] > 0)Rp {{ number_format($it['price'], 0, ',', '.') }}<small>/{{ $it['unit'] }}</small>@else<small>Harga hubungi pengurus</small>@endif</p>
    <p class="tk-stock"><span class="badge">{{ $it['available'] ? 'Tersedia' : 'Habis' }}</span> <b>{{ number_format($it['stock'], 1, ',', '.') }}</b> {{ $it['unit'] }}</p>
    <div class="tk-buy">
        <div class="tk-qty">
            <button type="button" data-step="-1" aria-label="Kurangi">−</button>
            <input type="number" inputmode="decimal" min="0.5" step="0.5" value="1" aria-label="Jumlah {{ $it['unit'] }}">
            <button type="button" data-step="1" aria-label="Tambah">+</button>
        </div>
        <a class="tk-order" href="#" rel="noopener" {{ $wa === '' ? 'aria-disabled=true' : '' }}>Pesan via WhatsApp</a>
    </div>
</article>
