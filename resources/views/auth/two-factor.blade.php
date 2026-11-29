@extends('layouts.guest')

@section('title', __('Verifikasi').' — KARAKSA WASTE')

@section('content')
    <section class="rounded-3xl border border-line bg-surface p-6 shadow-lg sm:p-8">
        <div class="kw-auth-badge">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z M9 12l2 2 4-4"/></svg>
        </div>
        <h1 class="mt-4 font-serif text-3xl font-semibold">{{ __('Verifikasi dua langkah') }}</h1>
        <p class="mt-2 text-sm text-muted">{{ __('Kami mengirim kode 6 angka ke :email. Kode berlaku 10 menit.', ['email' => $email]) }}</p>

        <form method="POST" action="{{ route('two-factor.verify') }}" class="mt-6 space-y-4">
            @csrf

            <div>
                <label for="code" class="text-sm font-medium">{{ __('Kode verifikasi') }}</label>
                <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" autofocus required
                       placeholder="••••••" class="mt-1.5 w-full rounded-xl border border-line bg-surface px-3.5 py-2.5 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30 text-center font-mono text-2xl tracking-[0.5em]">
            </div>

            @if (session('status'))
                <div class="rounded-xl border border-line bg-brand-soft px-4 py-3 text-sm" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    @foreach ($errors->all() as $message)
                        <div>{{ $message }}</div>
                    @endforeach
                </div>
            @endif

            <button type="submit" class="w-full rounded-xl bg-brand px-4 py-3 text-sm font-semibold text-on-brand shadow-sm hover:bg-brand-hover">{{ __('Verifikasi') }}</button>
        </form>

        <div class="mt-5 flex items-center justify-between gap-3">
            <form method="POST" action="{{ route('two-factor.resend') }}">
                @csrf
                <button type="submit" class="text-sm text-muted underline-offset-2 hover:text-ink hover:underline">{{ __('Kirim ulang kode') }}</button>
            </form>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-sm text-muted underline-offset-2 hover:text-ink hover:underline">{{ __('Batal dan keluar') }}</button>
            </form>
        </div>
    </section>
@endsection
