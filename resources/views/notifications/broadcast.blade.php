@extends('layouts.app')

@section('title', __('Kirim notifikasi'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('notifications._tabs')
    @include('operations._errors')

    <form method="POST" action="{{ route('notifications.broadcast') }}" class="max-w-2xl rounded-2xl border border-line bg-surface p-5" onsubmit="return confirm(@js(__('Kirim notifikasi ini sekarang?')))">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="target" class="text-sm font-medium">{{ __('Sasaran') }}</label>
                <select id="target" name="target" required class="{{ $field }}">
                    <option value="all">{{ __('Semua pengguna') }}</option>
                    @foreach ($roles as $code => $name)
                        <option value="{{ $code }}" @selected(old('target') === $code)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="priority" class="text-sm font-medium">{{ __('Prioritas') }}</label>
                <select id="priority" name="priority" required class="{{ $field }}">
                    @foreach (\App\Modules\Notifications\Models\UserNotification::priorityLabels() as $code => $label)
                        <option value="{{ $code }}" @selected(old('priority', 'info') === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-4">
            <label for="title" class="text-sm font-medium">{{ __('Judul') }} <span class="text-muted">({{ __('wajib') }})</span></label>
            <input id="title" name="title" type="text" required maxlength="200" value="{{ old('title') }}" class="{{ $field }}">
        </div>
        <div class="mt-4">
            <label for="body" class="text-sm font-medium">{{ __('Isi') }} <span class="text-muted">({{ __('opsional') }})</span></label>
            <textarea id="body" name="body" rows="3" maxlength="500" class="{{ $field }}">{{ old('body') }}</textarea>
        </div>
        <p class="mt-3 text-xs text-muted">{{ __('Untuk pengumuman resmi gunakan menu Pengumuman. Pengguna yang mematikan modul Sistem tidak menerima notifikasi ini kecuali berprioritas Kritis.') }}</p>
        <button type="submit" class="mt-4 rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Kirim') }}</button>
    </form>
@endsection
