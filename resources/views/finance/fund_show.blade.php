@extends('layouts.app')

@section('title', __('Keuangan'))

@section('content')
    @php
        $money = fn ($value) => \App\Modules\WasteSorting\Models\WasteIntakeItem::money($value);
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $input = 'min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-1.5 text-xs focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $active = $allocations->where('status', 'active');
        $meId = (int) auth()->id();
    @endphp

    @include('finance._tabs')

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-4 rounded-2xl border border-line bg-surface p-5">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <p class="font-serif text-xl font-semibold">{{ $source->name }}</p>
                <p class="font-mono text-xs text-muted">{{ $source->source_code }} · {{ $source->support->partnership->partner->name }} · {{ $source->support->support_code }}</p>
            </div>
            <a href="{{ route('finance.funds.index') }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Kembali') }}</a>
        </div>
        <div class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
            <div><p class="text-xs text-muted">{{ __('Total dana') }}</p><p class="font-medium">{{ $money($source->total_amount) }}</p></div>
            <div><p class="text-xs text-muted">{{ __('Sudah dialokasikan') }}</p><p class="font-medium">{{ $money($allocated) }}</p></div>
            <div><p class="text-xs text-muted">{{ __('Belum dialokasikan') }}</p><p class="font-medium">{{ $money($unallocated) }}</p></div>
            <div>
                <p class="text-xs text-muted">{{ __('Jenis dana') }}</p>
                <p class="font-medium">{{ $source->restricted ? __('Terikat') : __('Bebas') }}@if ($source->restricted) · {{ $source->canTransfer() ? __('mutasi diizinkan perjanjian') : __('tanpa mutasi') }}@endif</p>
            </div>
            @if ($source->agreement_number)<div><p class="text-xs text-muted">{{ __('Nomor perjanjian') }}</p><p class="font-medium">{{ $source->agreement_number }}</p></div>@endif
            @if ($source->restriction_terms)<div class="sm:col-span-2"><p class="text-xs text-muted">{{ __('Syarat keterikatan') }}</p><p>{{ $source->restriction_terms }}</p></div>@endif
        </div>
        @if ($source->status === 'cancelled')
            <p class="mt-3 text-xs text-muted">{{ __('Sumber dana ini dibatalkan.') }} {{ $source->cancel_reason }}</p>
        @else
            @can('finance.create')
                <div x-data="{ open: false }" class="mt-3">
                    <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Batalkan sumber dana') }}</button>
                    <form method="POST" action="{{ route('finance.funds.cancel', $source) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2"
                          onsubmit="return confirm(@js(__('Batalkan sumber dana ini?')))">
                        @csrf
                        <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan pembatalan (wajib)') }}" class="{{ $input }}">
                        <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
                    </form>
                </div>
            @endcan
        @endif
    </div>

    <h2 class="mb-2 mt-6 text-sm font-semibold">{{ __('Alokasi') }}</h2>
    @if ($allocations->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-6 text-center text-sm text-muted">{{ __('Belum ada alokasi.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Alokasi') }}</th>
                        <th class="px-4 py-3">{{ __('Nominal awal') }}</th>
                        <th class="px-4 py-3">{{ __('Terpakai') }}</th>
                        <th class="px-4 py-3">{{ __('Sisa') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($allocations as $a)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ $a->moduleLabel() }}</p>
                                <p class="font-mono text-xs text-muted">{{ $a->allocation_code }}@if ($a->status === 'cancelled') · {{ __('Dibatalkan') }}@endif</p>
                                @if ($a->purpose)<p class="text-xs text-muted">{{ $a->purpose }}</p>@endif
                            </td>
                            <td class="px-4 py-3">{{ $money($a->amount) }}</td>
                            <td class="px-4 py-3">{{ $money($a->used) }}</td>
                            <td class="px-4 py-3 font-medium">{{ $a->status === 'active' ? $money($a->remaining) : '—' }}</td>
                            <td class="px-4 py-3">
                                @if ($a->status === 'active')
                                    @can('finance.create')
                                        <div x-data="{ open: false }" class="mb-2">
                                            <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Pakai dana') }}</button>
                                            <form method="POST" action="{{ route('finance.funds.usages.store', $a) }}" x-show="open" x-cloak class="mt-2 space-y-2"
                                                  onsubmit="return confirm(@js(__('Tautkan pengeluaran ini ke alokasi?')))">
                                                @csrf
                                                <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                                                <select name="cash_transaction_id" required class="{{ $input }} w-full">
                                                    <option value="">{{ __('— pilih pengeluaran kas —') }}</option>
                                                    @foreach ($eligible as $t)
                                                        <option value="{{ $t->id }}">{{ $t->transaction_code }} — {{ $t->description }} — {{ $money($t->amount) }}</option>
                                                    @endforeach
                                                </select>
                                                <input type="text" name="purpose" maxlength="255" placeholder="{{ __('Tujuan (opsional)') }}" class="{{ $input }} w-full">
                                                <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
                                            </form>
                                        </div>
                                        <div x-data="{ open: false }">
                                            <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Batalkan alokasi') }}</button>
                                            <form method="POST" action="{{ route('finance.funds.allocations.cancel', $a) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2"
                                                  onsubmit="return confirm(@js(__('Batalkan alokasi ini?')))">
                                                @csrf
                                                <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan pembatalan (wajib)') }}" class="{{ $input }}">
                                                <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
                                            </form>
                                        </div>
                                    @endcan
                                @else
                                    <span class="text-xs text-muted">{{ $a->cancel_reason }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($source->status === 'active')
        @can('finance.create')
            <form method="POST" action="{{ route('finance.funds.allocations.store', $source) }}" class="mt-4 max-w-2xl rounded-2xl border border-line bg-surface p-5">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
                <p class="text-sm font-semibold">{{ __('Tambah alokasi') }}</p>
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="a_module" class="text-sm font-medium">{{ __('Modul tujuan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                        <select id="a_module" name="module" required class="{{ $field }}">
                            @foreach ($modules as $code => $label)
                                <option value="{{ $code }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="a_amount" class="text-sm font-medium">{{ __('Nominal (Rp)') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                        <input id="a_amount" name="amount" type="number" required min="0.01" step="0.01" inputmode="decimal" class="{{ $field }}">
                    </div>
                </div>
                <div class="mt-4">
                    <label for="a_purpose" class="text-sm font-medium">{{ __('Tujuan') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                    <input id="a_purpose" name="purpose" type="text" maxlength="255" class="{{ $field }}">
                </div>
                <button type="submit" class="mt-4 rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan alokasi') }}</button>
            </form>
        @endcan
    @endif

    <h2 class="mb-2 mt-6 text-sm font-semibold">{{ __('Penggunaan dana') }}</h2>
    @if ($usages->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-6 text-center text-sm text-muted">{{ __('Belum ada penggunaan dana.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Kode') }}</th>
                        <th class="px-4 py-3">{{ __('Pengeluaran kas') }}</th>
                        <th class="px-4 py-3">{{ __('Nominal') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($usages as $u)
                        <tr>
                            <td class="px-4 py-3"><p class="font-mono text-xs">{{ $u->usage_code }}</p><p class="text-xs text-muted">{{ $u->allocation->allocation_code }}</p></td>
                            <td class="px-4 py-3"><p class="font-mono text-xs">{{ $u->transaction->transaction_code }}</p><p class="text-xs text-muted">{{ $u->transaction->description }}</p>@if ($u->purpose)<p class="text-xs text-muted">{{ $u->purpose }}</p>@endif</td>
                            <td class="px-4 py-3 font-medium">{{ $money($u->amount) }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs {{ $u->status === 'recorded' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $u->status === 'recorded' ? __('Tercatat') : __('Di-reversal') }}</span>@if ($u->reverse_reason)<p class="mt-1 text-xs text-muted">{{ $u->reverse_reason }}</p>@endif</td>
                            <td class="px-4 py-3">
                                @if ($u->status === 'recorded')
                                    @can('finance.reverse')
                                        <div x-data="{ open: false }">
                                            <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Reversal') }}</button>
                                            <form method="POST" action="{{ route('finance.funds.usages.reverse', $u) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2"
                                                  onsubmit="return confirm(@js(__('Batalkan penggunaan dana ini?')))">
                                                @csrf
                                                <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan reversal (wajib)') }}" class="{{ $input }}">
                                                <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan reversal') }}</button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-xs text-muted">—</span>
                                    @endcan
                                @else
                                    <span class="text-xs text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h2 class="mb-2 mt-6 text-sm font-semibold">{{ __('Mutasi sisa dana') }}</h2>
    @if ($transfers->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-6 text-center text-sm text-muted">{{ __('Belum ada mutasi.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Kode') }}</th>
                        <th class="px-4 py-3">{{ __('Dari ke') }}</th>
                        <th class="px-4 py-3">{{ __('Nominal') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($transfers as $t)
                        <tr>
                            <td class="px-4 py-3"><p class="font-mono text-xs">{{ $t->transfer_code }}</p>@if ($t->agreement_number)<p class="text-xs text-muted">{{ $t->agreement_number }}</p>@endif</td>
                            <td class="px-4 py-3 text-xs">{{ $t->from->moduleLabel() }} ({{ $t->from->allocation_code }}) → {{ $t->to->moduleLabel() }} ({{ $t->to->allocation_code }})<p class="text-muted">{{ $t->reason }}</p></td>
                            <td class="px-4 py-3 font-medium">{{ $money($t->amount) }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs {{ $t->status === 'approved' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $t->statusLabel() }}</span>@if ($t->review_note)<p class="mt-1 text-xs text-muted">{{ $t->review_note }}</p>@endif</td>
                            <td class="px-4 py-3">
                                @if ($t->status === 'pending')
                                    @can('finance.approve')
                                        @if ((int) $t->requested_by === $meId)
                                            <p class="mb-2 text-xs text-muted">{{ __('Menunggu persetujuan orang lain.') }}</p>
                                        @else
                                            <form method="POST" action="{{ route('finance.funds.transfers.approve', $t) }}" class="mb-2"
                                                  onsubmit="return confirm(@js(__('Setujui mutasi ini? Sisa alokasi akan berpindah.')))">
                                                @csrf
                                                <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Setujui') }}</button>
                                            </form>
                                        @endif
                                    @endcan
                                    @can('finance.reject')
                                        <div x-data="{ open: false }" class="mb-2">
                                            <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Tolak') }}</button>
                                            <form method="POST" action="{{ route('finance.funds.transfers.reject', $t) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2">
                                                @csrf
                                                <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan penolakan (wajib)') }}" class="{{ $input }}">
                                                <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
                                            </form>
                                        </div>
                                    @endcan
                                    @can('finance.create')
                                        <div x-data="{ open: false }">
                                            <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Batalkan') }}</button>
                                            <form method="POST" action="{{ route('finance.funds.transfers.cancel', $t) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2">
                                                @csrf
                                                <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan pembatalan (wajib)') }}" class="{{ $input }}">
                                                <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
                                            </form>
                                        </div>
                                    @endcan
                                @else
                                    <span class="text-xs text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($source->status === 'active' && $active->count() >= 2)
        @can('finance.create')
            @if ($source->canTransfer())
                <form method="POST" action="{{ route('finance.funds.transfers.store', $source) }}" class="mt-4 max-w-2xl rounded-2xl border border-line bg-surface p-5">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                    <p class="text-sm font-semibold">{{ __('Ajukan mutasi sisa dana') }}</p>
                    <p class="mt-1 text-xs text-muted">{{ __('Mutasi memindahkan sisa antar alokasi pada sumber dana ini. Bukan pendapatan baru, kas tidak berubah, dan harus disetujui orang lain.') }}</p>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="t_from" class="text-sm font-medium">{{ __('Alokasi asal') }}</label>
                            <select id="t_from" name="from_allocation_id" required class="{{ $field }}">
                                @foreach ($active as $a)
                                    <option value="{{ $a->id }}">{{ $a->moduleLabel() }} — {{ $a->allocation_code }} ({{ __('tersedia') }} {{ $money($a->available) }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="t_to" class="text-sm font-medium">{{ __('Alokasi tujuan') }}</label>
                            <select id="t_to" name="to_allocation_id" required class="{{ $field }}">
                                @foreach ($active as $a)
                                    <option value="{{ $a->id }}">{{ $a->moduleLabel() }} — {{ $a->allocation_code }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="t_amount" class="text-sm font-medium">{{ __('Nominal (Rp)') }}</label>
                            <input id="t_amount" name="amount" type="number" required min="0.01" step="0.01" inputmode="decimal" class="{{ $field }}">
                        </div>
                        <div>
                            <label for="t_agr" class="text-sm font-medium">{{ __('Nomor perjanjian') }} @if ($source->restricted)<span class="text-muted">({{ __('wajib') }})</span>@endif</label>
                            <input id="t_agr" name="agreement_number" type="text" maxlength="100" value="{{ $source->agreement_number }}" class="{{ $field }}">
                        </div>
                    </div>
                    <div class="mt-4">
                        <label for="t_reason" class="text-sm font-medium">{{ __('Alasan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                        <input id="t_reason" name="reason" type="text" required maxlength="1000" class="{{ $field }}">
                    </div>
                    <button type="submit" class="mt-4 rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Ajukan mutasi') }}</button>
                </form>
            @else
                <p class="mt-4 text-xs text-muted">{{ __('Dana terikat ini tidak mengizinkan mutasi sisa dana menurut perjanjian.') }}</p>
            @endif
        @endcan
    @endif
@endsection
