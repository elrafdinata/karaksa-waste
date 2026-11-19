{{-- Variabel: $u (User). Tombol ubah dan aktif/nonaktif untuk satu akun. --}}
<div class="flex flex-wrap items-start gap-2">
    @can('users.edit')
        <a href="{{ route('users.edit', $u) }}" class="rounded-lg border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">Ubah</a>
    @endcan

    @can('users.manage')
        @if ($u->id !== auth()->id())
            <details class="relative">
                <summary class="cursor-pointer list-none rounded-lg border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">
                    {{ $u->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}
                </summary>
                <form method="POST" action="{{ route('users.status', $u) }}" class="z-10 mt-2 w-64 rounded-xl border border-line bg-surface p-3 shadow-lg sm:absolute sm:right-0">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ $u->status === 'active' ? 'inactive' : 'active' }}">
                    @if ($u->status === 'active')
                        <label class="text-xs font-medium" for="reason-{{ $u->id }}">Alasan (wajib)</label>
                        <textarea id="reason-{{ $u->id }}" name="reason" required maxlength="500" rows="2" class="mt-1 w-full rounded-lg border border-line bg-page px-2 py-1 text-xs"></textarea>
                        <p class="mt-1 text-xs text-muted">Semua sesi login akun ini akan diakhiri.</p>
                    @else
                        <p class="text-xs">Aktifkan kembali akun {{ $u->username }}?</p>
                    @endif
                    <button type="submit" class="mt-2 rounded-lg bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">Konfirmasi</button>
                </form>
            </details>
        @endif
    @endcan
</div>
