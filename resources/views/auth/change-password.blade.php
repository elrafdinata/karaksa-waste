@extends('layouts.app')

@section('title', 'Ganti password')

@section('content')
    @php($field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30')

    <div class="max-w-xl rounded-2xl border border-line bg-surface p-6">
        @if ($forced)
            <div class="mb-4 rounded-xl border border-line bg-brand-soft px-4 py-3 text-sm" role="status">
                Kamu memakai password sementara. Ganti dengan password milikmu sendiri sebelum melanjutkan.
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            @method('PUT')

            <div>
                <label for="current_password" class="text-sm font-medium">Password saat ini</label>
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="{{ $field }}">
            </div>

            <div class="mt-4">
                <label for="password" class="text-sm font-medium">Password baru</label>
                <input id="password" name="password" type="password" required autocomplete="new-password" class="{{ $field }}">
                <p class="mt-1 text-xs text-muted">Minimal 10 karakter, mengandung huruf dan angka. Simbol dianjurkan.</p>
            </div>

            <div class="mt-4">
                <label for="password_confirmation" class="text-sm font-medium">Ulangi password baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="{{ $field }}">
            </div>

            <p class="mt-4 text-xs text-muted">Setelah password diganti, sesi login lain milik akunmu akan diakhiri.</p>

            <div class="mt-6">
                <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">Simpan password</button>
            </div>
        </form>
    </div>
@endsection
