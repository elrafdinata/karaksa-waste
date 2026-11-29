@extends('layouts.app')

@section('title', $article ? __('Ubah artikel') : __('Artikel baru'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $v = fn ($key, $default = null) => old($key, $article?->{$key} ?? $default);
        $initialSteps = old('steps')
            ? collect(old('steps'))->map(fn ($s) => ['title' => $s['title'] ?? '', 'body' => $s['body'] ?? '', 'document_id' => $s['document_id'] ?? null, 'image_name' => null])->values()->all()
            : ($article ? $article->steps->map(fn ($s) => ['title' => $s->title, 'body' => $s->body, 'document_id' => $s->document_id, 'image_name' => $s->document?->currentVersion?->original_name])->all() : []);
    @endphp

    @include('help._tabs')

    <form method="POST" action="{{ $article ? route('help.articles.update', $article) : route('help.articles.store') }}" enctype="multipart/form-data"
          class="max-w-3xl rounded-2xl border border-line bg-surface p-5" x-data='{ steps: @json($initialSteps).map((s, n) => ({ ...s, uid: n })), next: 1000 }'>
        @csrf
        @if ($article) @method('PATCH') @endif

        @include('operations._errors')

        <div>
            <label for="title" class="text-sm font-medium">{{ __('Judul') }} <span class="text-muted">({{ __('wajib') }})</span></label>
            <input id="title" name="title" type="text" required maxlength="200" value="{{ $v('title') }}" class="{{ $field }}">
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-3">
            <div>
                <label for="category_id" class="text-sm font-medium">{{ __('Kategori') }}</label>
                <select id="category_id" name="category_id" required class="{{ $field }}">
                    <option value="">{{ __('— pilih —') }}</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected((int) $v('category_id') === (int) $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="type" class="text-sm font-medium">{{ __('Jenis') }}</label>
                <select id="type" name="type" required class="{{ $field }}">
                    @foreach (\App\Modules\Help\Models\HelpArticle::typeLabels() as $code => $label)
                        <option value="{{ $code }}" @selected($v('type', 'faq') === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="audience" class="text-sm font-medium">{{ __('Untuk siapa') }}</label>
                <select id="audience" name="audience" required class="{{ $field }}">
                    <option value="all" @selected($v('audience', 'all') === 'all')>{{ __('Semua pengguna') }}</option>
                    @foreach ($roles as $code => $name)
                        <option value="{{ $code }}" @selected($v('audience') === $code)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-4">
            <label for="summary" class="text-sm font-medium">{{ __('Ringkasan') }} <span class="text-muted">({{ __('opsional') }})</span></label>
            <input id="summary" name="summary" type="text" maxlength="300" value="{{ $v('summary') }}" class="{{ $field }}">
        </div>
        <div class="mt-4">
            <label for="body" class="text-sm font-medium">{{ __('Isi') }} <span class="text-muted">({{ __('teks biasa; baris baru dipertahankan') }})</span></label>
            <textarea id="body" name="body" rows="8" maxlength="20000" class="{{ $field }}">{{ $v('body') }}</textarea>
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <label for="video_url" class="text-sm font-medium">{{ __('Tautan video') }} <span class="text-muted">({{ __('opsional, https') }})</span></label>
                <input id="video_url" name="video_url" type="url" maxlength="500" placeholder="https://" value="{{ $v('video_url') }}" class="{{ $field }}">
            </div>
            <div>
                <label for="sort_order" class="text-sm font-medium">{{ __('Urutan') }}</label>
                <input id="sort_order" name="sort_order" type="number" min="0" max="999" value="{{ $v('sort_order', 0) }}" class="{{ $field }}">
            </div>
        </div>

        <div class="mt-5">
            <div class="flex items-center justify-between">
                <p class="text-sm font-semibold">{{ __('Langkah-langkah') }} <span class="text-xs font-normal text-muted">({{ __('untuk tutorial atau panduan bertahap') }})</span></p>
                <button type="button" @click="steps.push({ title: '', body: '', document_id: null, image_name: null, uid: next++ })" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Tambah langkah') }}</button>
            </div>
            <template x-for="(step, i) in steps" :key="step.uid">
                <div class="mt-3 rounded-xl border border-line p-3">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium text-muted" x-text="'{{ __('Langkah') }} ' + (i + 1)"></p>
                        <button type="button" @click="steps.splice(i, 1)" class="rounded-xl border border-line px-2 py-1 text-xs hover:bg-brand-soft">{{ __('Hapus langkah') }}</button>
                    </div>
                    <input type="text" maxlength="200" :name="`steps[${i}][title]`" x-model="step.title" placeholder="{{ __('Judul langkah') }}" class="{{ $field }}">
                    <textarea rows="3" maxlength="3000" :name="`steps[${i}][body]`" x-model="step.body" placeholder="{{ __('Isi langkah') }}" class="{{ $field }}"></textarea>
                    <template x-if="step.document_id">
                        <div class="mt-2 text-xs">
                            <input type="hidden" :name="`steps[${i}][document_id]`" :value="step.document_id">
                            <span x-text="'{{ __('Gambar saat ini') }}: ' + (step.image_name || '')"></span>
                            <label class="ml-2 inline-flex items-center gap-1"><input type="checkbox" value="1" :name="`steps[${i}][remove_image]`" class="rounded border-line"> {{ __('Hapus gambar') }}</label>
                        </div>
                    </template>
                    <div class="mt-2">
                        <label class="text-xs text-muted">{{ __('Gambar (opsional, JPG/PNG/WEBP, maksimal 10 MB)') }}</label>
                        <input type="file" accept=".jpg,.jpeg,.png,.webp" :name="`steps[${i}][image]`" class="{{ $field }}">
                    </div>
                </div>
            </template>
        </div>

        <div class="mt-4">
            <label for="status" class="text-sm font-medium">{{ __('Status') }}</label>
            <select id="status" name="status" required class="{{ $field }} sm:w-64">
                <option value="draft" @selected($v('status', 'draft') === 'draft')>{{ __('Draf (belum terlihat pengguna)') }}</option>
                <option value="published" @selected($v('status') === 'published')>{{ __('Terbit') }}</option>
            </select>
        </div>

        <div class="mt-5 flex gap-3">
            <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan artikel') }}</button>
            <a href="{{ $article ? route('help.show', $article) : route('help.manage') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
        </div>
    </form>
@endsection
