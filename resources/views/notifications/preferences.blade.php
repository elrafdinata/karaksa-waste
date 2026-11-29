@extends('layouts.app')

@section('title', __('Preferensi notifikasi'))

@section('content')
    @include('notifications._tabs')

    <form method="POST" action="{{ route('notifications.preferences.update') }}" class="max-w-xl rounded-2xl border border-line bg-surface p-5">
        @csrf
        <p class="text-sm text-muted">{{ __('Pilih modul yang notifikasinya ingin kamu terima di aplikasi. Notifikasi berprioritas Kritis selalu diterima.') }}</p>
        <p class="mt-2 text-xs text-muted">{{ __('Prioritas') }}
            <x-help-tip :text="__('Informasi: kabar biasa. Peringatan: perlu perhatian. Kritis: mendesak dan tidak bisa dimatikan.')" />
        </p>
        <ul class="mt-4 divide-y divide-line">
            @foreach (\App\Modules\Notifications\Models\UserNotification::categoryLabels() as $code => $label)
                <li class="py-2">
                    <label class="flex items-center justify-between gap-3 text-sm">
                        <span>{{ $label }}</span>
                        <input type="checkbox" name="categories[]" value="{{ $code }}" class="rounded border-line" @checked((bool) ($stored[$code] ?? true))>
                    </label>
                </li>
            @endforeach
        </ul>
        <button type="submit" class="mt-4 rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan preferensi') }}</button>
    </form>
@endsection
