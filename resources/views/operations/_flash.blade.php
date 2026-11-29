@if (session('attach_errors'))
    <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
        <p class="font-medium">{{ __('Sebagian lampiran tidak tersimpan:') }}</p>
        <ul class="mt-1 list-disc pl-5">
            @foreach (session('attach_errors') as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
