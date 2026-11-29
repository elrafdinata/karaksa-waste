@extends('layouts.app')

@section('title', __('Pengaduan'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $badge = [
            'baru' => 'border-amber-300 bg-amber-50 text-amber-900',
            'diproses' => 'border-line',
            'menunggu_informasi' => 'border-line text-muted',
            'selesai' => 'border-line text-muted',
            'ditolak' => 'border-red-300 bg-red-50 text-red-800',
        ];
        $open = collect([\App\Modules\Tickets\Models\Ticket::NEW, \App\Modules\Tickets\Models\Ticket::IN_PROGRESS, \App\Modules\Tickets\Models\Ticket::WAITING])->sum(fn ($s) => (int) ($counts[$s] ?? 0));
    @endphp

    @include('tickets._tabs')
    @include('operations._errors')

    <div class="mb-4 flex flex-wrap gap-2 text-xs">
        <a href="{{ route('tickets.index', ['status' => 'open']) }}" class="rounded-full border border-line px-3 py-1 hover:bg-brand-soft">{{ __('Terbuka') }}: {{ $open }}</a>
        @foreach (\App\Modules\Tickets\Models\Ticket::statusLabels() as $code => $label)
            <a href="{{ route('tickets.index', ['status' => $code]) }}" class="rounded-full border px-3 py-1 hover:bg-brand-soft {{ $badge[$code] }}">{{ $label }}: {{ (int) ($counts[$code] ?? 0) }}</a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('tickets.index') }}" class="mb-4 grid gap-3 sm:grid-cols-6">
        <div class="sm:col-span-2">
            <label for="q" class="text-sm font-medium">{{ __('Cari') }}</label>
            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="{{ __('Kode tiket, perihal, atau pelapor') }}" class="{{ $field }}">
        </div>
        <div>
            <label for="status" class="text-sm font-medium">{{ __('Status') }}</label>
            <select id="status" name="status" class="{{ $field }}">
                <option value="">{{ __('Semua') }}</option>
                <option value="open" @selected($status === 'open')>{{ __('Terbuka') }}</option>
                @foreach (\App\Modules\Tickets\Models\Ticket::statusLabels() as $code => $label)
                    <option value="{{ $code }}" @selected($status === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="category" class="text-sm font-medium">{{ __('Kategori') }}</label>
            <select id="category" name="category" class="{{ $field }}">
                <option value="">{{ __('Semua') }}</option>
                @foreach (\App\Modules\Tickets\Models\Ticket::categoryLabels() as $code => $label)
                    <option value="{{ $code }}" @selected($category === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="module" class="text-sm font-medium">{{ __('Modul') }}</label>
            <select id="module" name="module" class="{{ $field }}">
                <option value="">{{ __('Semua') }}</option>
                @foreach (\App\Modules\Tickets\Models\Ticket::moduleLabels() as $code => $label)
                    <option value="{{ $code }}" @selected($module === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="scope" class="text-sm font-medium">{{ __('Penanganan') }}</label>
            <select id="scope" name="scope" class="{{ $field }}">
                <option value="">{{ __('Semua') }}</option>
                <option value="mine" @selected($scope === 'mine')>{{ __('Tiket saya') }}</option>
                <option value="unassigned" @selected($scope === 'unassigned')>{{ __('Belum ada PIC') }}</option>
            </select>
        </div>
        <div class="sm:col-span-6">
            <button type="submit" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Terapkan') }}</button>
        </div>
    </form>

    @if ($tickets->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada tiket.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Tiket') }}</th>
                        <th class="px-4 py-3">{{ __('Pelapor') }}</th>
                        <th class="px-4 py-3">{{ __('Kategori') }}</th>
                        <th class="px-4 py-3">{{ __('PIC') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($tickets as $t)
                        <tr>
                            <td class="px-4 py-3">
                                <a href="{{ route('tickets.show', $t) }}" class="font-medium underline">{{ $t->subject }}</a>
                                <p class="font-mono text-xs text-muted">{{ $t->ticket_code }} · {{ $t->created_at->format('d/m/Y H:i') }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $t->customer?->name ?? $t->reporter_name }}@if ($t->customer)<p class="font-mono text-muted">{{ $t->customer->member_code }}</p>@endif</td>
                            <td class="px-4 py-3 text-xs">{{ $t->categoryLabel() }}<p class="text-muted">{{ $t->moduleLabel() }}</p></td>
                            <td class="px-4 py-3 text-xs">{{ $t->assignee?->name ?? '—' }}</td>
                            <td class="px-4 py-3"><span class="rounded-full border px-2 py-0.5 text-xs {{ $badge[$t->status] ?? 'border-line' }}">{{ $t->statusLabel() }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $tickets->links() }}</div>
    @endif
@endsection
