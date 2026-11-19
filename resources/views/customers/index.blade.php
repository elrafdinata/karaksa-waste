@extends('layouts.app')

@section('title', __('Nasabah'))

@section('content')
    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('customers.index') }}" class="flex flex-1 flex-wrap gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Cari nama, kode anggota, atau telepon') }}"
                   class="min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            <select name="category" class="rounded-xl border border-line bg-surface px-3 py-2 text-sm">
                <option value="">{{ __('Semua kategori') }}</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($categoryId === $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-xl border border-line bg-surface px-3 py-2 text-sm">
                <option value="">{{ __('Semua status') }}</option>
                <option value="active" @selected($status === 'active')>{{ __('Aktif') }}</option>
                <option value="inactive" @selected($status === 'inactive')>{{ __('Nonaktif') }}</option>
            </select>
            <button type="submit" class="rounded-xl border border-line px-3 py-2 text-sm hover:bg-brand-soft">{{ __('Cari') }}</button>
        </form>

        @can('customers.create')
            <a href="{{ route('customers.create') }}" class="rounded-xl bg-brand px-4 py-2 text-center text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Tambah nasabah') }}</a>
        @endcan
    </div>

    @if ($customers->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada nasabah yang cocok.') }}</div>
    @else
        {{-- Desktop: tabel --}}
        <div class="hidden overflow-x-auto rounded-2xl border border-line bg-surface md:block">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Kode anggota') }}</th>
                        <th class="px-4 py-3">{{ __('Nama') }}</th>
                        <th class="px-4 py-3">{{ __('Kategori') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Bergabung') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($customers as $c)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $c->member_code }}</td>
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ $c->name }}</p>
                                <p class="text-xs text-muted">{{ $c->phone ?: '—' }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-block rounded-full bg-brand-soft px-2 py-0.5 text-xs">{{ $c->category->name }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs {{ $c->isActive() ? 'bg-brand-soft' : 'border border-line text-muted' }}">
                                    {{ $c->isActive() ? __('Aktif') : __('Nonaktif') }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $c->joined_at->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">@include('customers._actions', ['c' => $c])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile: kartu --}}
        <div class="space-y-3 md:hidden">
            @foreach ($customers as $c)
                <div class="rounded-2xl border border-line bg-surface p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ $c->name }}</p>
                            <p class="truncate text-xs text-muted">{{ $c->member_code }} · {{ $c->phone ?: '—' }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-xs {{ $c->isActive() ? 'bg-brand-soft' : 'border border-line text-muted' }}">
                            {{ $c->isActive() ? __('Aktif') : __('Nonaktif') }}
                        </span>
                    </div>
                    <div class="mt-2">
                        <span class="inline-block rounded-full bg-brand-soft px-2 py-0.5 text-xs">{{ $c->category->name }}</span>
                    </div>
                    <p class="mt-2 text-xs text-muted">{{ __('Bergabung') }}: {{ $c->joined_at->format('d/m/Y') }}</p>
                    <div class="mt-3">@include('customers._actions', ['c' => $c])</div>
                </div>
            @endforeach
        </div>

        <div class="mt-4">{{ $customers->links() }}</div>
    @endif
@endsection
