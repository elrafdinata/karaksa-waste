@extends('layouts.app')

@section('title', 'Pengguna')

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
        <form method="GET" action="{{ route('users.index') }}" class="flex flex-1 flex-wrap gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama, username, atau email"
                   class="min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            <select name="status" class="rounded-xl border border-line bg-surface px-3 py-2 text-sm">
                <option value="">Semua status</option>
                <option value="active" @selected($status === 'active')>Aktif</option>
                <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
            </select>
            <button type="submit" class="rounded-xl border border-line px-3 py-2 text-sm hover:bg-brand-soft">Cari</button>
        </form>

        @can('users.create')
            <a href="{{ route('users.create') }}" class="rounded-xl bg-brand px-4 py-2 text-center text-sm font-medium text-on-brand hover:bg-brand-hover">Buat akun</a>
        @endcan
    </div>

    @if ($users->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">Tidak ada pengguna yang cocok.</div>
    @else
        {{-- Desktop: tabel --}}
        <div class="hidden overflow-x-auto rounded-2xl border border-line bg-surface md:block">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Login terakhir</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($users as $u)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ $u->name }}</p>
                                <p class="text-xs text-muted">{{ '@'.$u->username }} · {{ $u->email }}</p>
                            </td>
                            <td class="px-4 py-3">
                                @foreach ($u->roles as $role)
                                    <span class="mr-1 inline-block rounded-full bg-brand-soft px-2 py-0.5 text-xs">{{ $role->name }}@if ($role->id === $u->primary_role_id) ★@endif</span>
                                @endforeach
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs {{ $u->status === 'active' ? 'bg-brand-soft' : 'border border-line text-muted' }}">
                                    {{ $u->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $u->last_login_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td class="px-4 py-3">
                                @if (in_array($u->id, $manageableIds, true))
                                    @include('users._actions', ['u' => $u])
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile: kartu --}}
        <div class="space-y-3 md:hidden">
            @foreach ($users as $u)
                <div class="rounded-2xl border border-line bg-surface p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ $u->name }}</p>
                            <p class="truncate text-xs text-muted">{{ '@'.$u->username }} · {{ $u->email }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-xs {{ $u->status === 'active' ? 'bg-brand-soft' : 'border border-line text-muted' }}">
                            {{ $u->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="mt-2">
                        @foreach ($u->roles as $role)
                            <span class="mr-1 inline-block rounded-full bg-brand-soft px-2 py-0.5 text-xs">{{ $role->name }}@if ($role->id === $u->primary_role_id) ★@endif</span>
                        @endforeach
                    </div>
                    <p class="mt-2 text-xs text-muted">Login terakhir: {{ $u->last_login_at?->format('d/m/Y H:i') ?? '—' }}</p>
                    @if (in_array($u->id, $manageableIds, true))
                        <div class="mt-3">@include('users._actions', ['u' => $u])</div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="mt-4">{{ $users->links() }}</div>

        <p class="mt-3 text-xs text-muted">★ = role utama.</p>
    @endif
@endsection
