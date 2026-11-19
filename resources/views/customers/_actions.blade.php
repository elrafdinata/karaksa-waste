{{-- Variabel: $c (Customer) --}}
@can('customers.edit')
    <div x-data="{ open: false }" class="flex flex-wrap items-center gap-2">
        <a href="{{ route('customers.edit', $c) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Ubah') }}</a>

        @if ($c->isActive())
            <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Nonaktifkan') }}</button>

            <form method="POST" action="{{ route('customers.status', $c) }}" x-show="open" x-cloak class="flex w-full flex-wrap gap-2">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="inactive">
                <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan menonaktifkan (wajib)') }}"
                       class="min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-1.5 text-xs focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
            </form>
        @else
            <form method="POST" action="{{ route('customers.status', $c) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="active">
                <button type="submit" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Aktifkan') }}</button>
            </form>
        @endif
    </div>
@endcan
