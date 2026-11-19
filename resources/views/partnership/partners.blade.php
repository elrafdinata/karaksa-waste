@extends('layouts.app')

@section('title', __('Kemitraan'))

@section('content')
    @include('partnership._tabs')
    @include('partnership._errors')

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('partnership.partners.index') }}" class="flex flex-1 flex-wrap gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Cari nama, kode, atau PIC') }}"
                   class="min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            <select name="status" class="rounded-xl border border-line bg-surface px-3 py-2 text-sm">
                <option value="">{{ __('Semua status') }}</option>
                <option value="active" @selected($status === 'active')>{{ __('Aktif') }}</option>
                <option value="inactive" @selected($status === 'inactive')>{{ __('Nonaktif') }}</option>
            </select>
            <button type="submit" class="rounded-xl border border-line px-3 py-2 text-sm hover:bg-brand-soft">{{ __('Cari') }}</button>
        </form>

        @can('partnership.create')
            <a href="{{ route('partnership.partners.create') }}" class="rounded-xl bg-brand px-4 py-2 text-center text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Tambah mitra') }}</a>
        @endcan
    </div>

    @if ($partners->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada mitra yang cocok.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Mitra') }}</th>
                        <th class="px-4 py-3">{{ __('Jenis') }}</th>
                        <th class="px-4 py-3">{{ __('Kontak') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($partners as $p)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ $p->name }}</p>
                                <p class="font-mono text-xs text-muted">{{ $p->partner_code }} · {{ __(':count perjanjian', ['count' => $p->partnerships_count]) }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $p->typeLabel() }}</td>
                            <td class="px-4 py-3 text-xs">
                                @if ($p->pic_name)<p>{{ $p->pic_name }}</p>@endif
                                @if ($p->contact_phone)<p class="text-muted">{{ $p->contact_phone }}</p>@endif
                                @if ($p->contact_email)<p class="text-muted">{{ $p->contact_email }}</p>@endif
                            </td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs {{ $p->isActive() ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $p->isActive() ? __('Aktif') : __('Nonaktif') }}</span></td>
                            <td class="px-4 py-3">
                                @can('partnership.edit')
                                    <a href="{{ route('partnership.partners.edit', $p) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Ubah') }}</a>
                                @else
                                    <span class="text-xs text-muted">—</span>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $partners->links() }}</div>
    @endif
@endsection
