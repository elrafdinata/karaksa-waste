@extends('layouts.app')

@section('title', __('Evaluasi Layanan'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $total = (int) ($overall->n ?? 0);
        $avg = $total ? number_format((float) $overall->avg_rating, 2, ',', '.') : '—';
        $stars = fn (int $n) => str_repeat('★', $n).str_repeat('☆', 5 - $n);
    @endphp

    @include('reviews._tabs')
    @include('operations._errors')

    <div class="mb-4 grid gap-4 lg:grid-cols-3">
        <div class="rounded-2xl border border-line bg-surface p-5">
            <p class="text-xs uppercase tracking-wide text-muted">{{ __('Rata-rata nilai') }}</p>
            <p class="mt-1 text-3xl font-semibold">{{ $avg }}</p>
            <p class="text-xs text-muted">{{ __(':n ulasan terbit', ['n' => $total]) }}</p>
            <a href="{{ route('reviews.index', ['filter' => 'followup']) }}" class="mt-3 inline-block rounded-full border px-3 py-1 text-xs {{ $needFollowUp ? 'border-amber-300 bg-amber-50 text-amber-900' : 'border-line text-muted' }}">{{ __('Perlu tindak lanjut: :n', ['n' => $needFollowUp]) }}</a>
        </div>

        <div class="rounded-2xl border border-line bg-surface p-5">
            <p class="text-xs uppercase tracking-wide text-muted">{{ __('Sebaran nilai') }}</p>
            <div class="mt-2 space-y-1">
                @for ($i = 5; $i >= 1; $i--)
                    @php($n = (int) ($distribution[$i] ?? 0))
                    <div class="flex items-center gap-2 text-xs">
                        <span class="w-6">{{ $i }}★</span>
                        <div class="h-2 flex-1 overflow-hidden rounded-full bg-page"><div class="h-2 rounded-full bg-brand" style="width: {{ $total ? round($n / $total * 100) : 0 }}%"></div></div>
                        <span class="w-8 text-right text-muted">{{ $n }}</span>
                    </div>
                @endfor
            </div>
        </div>

        <div class="rounded-2xl border border-line bg-surface p-5">
            <p class="text-xs uppercase tracking-wide text-muted">{{ __('Per kategori layanan') }}</p>
            <ul class="mt-2 space-y-1 text-sm">
                @foreach (\App\Modules\Reviews\Models\ServiceReview::categoryLabels() as $code => $label)
                    @php($row = $byCategory[$code] ?? null)
                    <li class="flex items-center justify-between gap-2">
                        <span>{{ $label }}</span>
                        <span class="text-xs text-muted">{{ $row ? number_format((float) $row->avg_rating, 2, ',', '.').' · '.__(':n ulasan', ['n' => $row->n]) : '—' }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    @if ($byMonth->isNotEmpty())
        <div class="mb-4 rounded-2xl border border-line bg-surface p-5">
            <p class="text-xs uppercase tracking-wide text-muted">{{ __('Rata-rata per bulan (6 bulan terakhir)') }}</p>
            <div class="mt-3 flex items-end gap-3">
                @foreach ($byMonth as $m)
                    <div class="flex flex-1 flex-col items-center gap-1 text-xs">
                        <span class="text-muted">{{ number_format((float) $m->avg_rating, 1, ',', '.') }}</span>
                        <div class="w-full max-w-12 rounded-t bg-brand" style="height: {{ max(4, round((float) $m->avg_rating / 5 * 80)) }}px"></div>
                        <span>{{ $m->ym }}</span>
                        <span class="text-muted">{{ $m->n }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <form method="GET" action="{{ route('reviews.index') }}" class="mb-4 grid gap-3 sm:grid-cols-5">
        <div>
            <label for="category" class="text-sm font-medium">{{ __('Kategori') }}</label>
            <select id="category" name="category" class="{{ $field }}">
                <option value="">{{ __('Semua') }}</option>
                @foreach (\App\Modules\Reviews\Models\ServiceReview::categoryLabels() as $code => $label)
                    <option value="{{ $code }}" @selected($category === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="rating" class="text-sm font-medium">{{ __('Nilai') }}</label>
            <select id="rating" name="rating" class="{{ $field }}">
                <option value="">{{ __('Semua') }}</option>
                @for ($i = 1; $i <= 5; $i++)
                    <option value="{{ $i }}" @selected($rating === $i)>{{ $i }}</option>
                @endfor
            </select>
        </div>
        <div>
            <label for="filter" class="text-sm font-medium">{{ __('Tampilkan') }}</label>
            <select id="filter" name="filter" class="{{ $field }}">
                <option value="">{{ __('Semua') }}</option>
                <option value="followup" @selected($filter === 'followup')>{{ __('Perlu tindak lanjut') }}</option>
                <option value="hidden" @selected($filter === 'hidden')>{{ __('Disembunyikan') }}</option>
            </select>
        </div>
        <div class="flex items-end"><button type="submit" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Terapkan') }}</button></div>
    </form>

    @if ($reviews->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada ulasan.') }}</div>
    @else
        <div class="space-y-3">
            @foreach ($reviews as $r)
                <div class="rounded-2xl border border-line bg-surface p-4 {{ $r->status === 'hidden' ? 'opacity-70' : '' }}">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="text-sm"><span class="font-medium" aria-label="{{ __('Nilai :n dari 5', ['n' => $r->rating]) }}">{{ $stars((int) $r->rating) }}</span>
                                <span class="ml-2 text-xs text-muted">{{ $r->categoryLabel() }}</span></p>
                            <p class="text-xs text-muted">{{ $r->customer?->name }} <span class="font-mono">{{ $r->customer?->member_code }}</span> · {{ $r->created_at->format('d/m/Y H:i') }} · {{ __('dicatat oleh :name', ['name' => $r->recorder?->name ?? '—']) }}</p>
                        </div>
                        @if ($r->status === 'hidden')<span class="rounded-full border border-line px-2 py-0.5 text-xs">{{ __('Disembunyikan') }}</span>@endif
                    </div>
                    @if ($r->comment)<p class="mt-2 whitespace-pre-line text-sm">{{ $r->comment }}</p>@endif

                    @if ($r->status === 'hidden')
                        <p class="mt-2 text-xs text-muted">{{ __('Alasan: :reason', ['reason' => $r->hidden_reason]) }} ({{ $r->moderator?->name ?? '—' }})</p>
                    @endif
                    @if ($r->follow_up_note)
                        <p class="mt-2 rounded-xl border border-line bg-page px-3 py-2 text-xs"><span class="font-medium">{{ __('Tindak lanjut') }}:</span> {{ $r->follow_up_note }} ({{ $r->followUpBy?->name ?? '—' }}, {{ $r->followed_up_at?->format('d/m/Y') }})</p>
                    @endif

                    @can('reviews.manage')
                        <div class="mt-3 flex flex-wrap gap-3">
                            @if ($r->status === 'published' && ! $r->follow_up_note)
                                <form method="POST" action="{{ route('reviews.followup', $r) }}" class="flex min-w-0 flex-1 flex-wrap gap-2">
                                    @csrf
                                    <input type="text" name="note" required maxlength="2000" placeholder="{{ __('Catatan tindak lanjut') }}" class="min-w-0 flex-1 rounded-xl border border-line bg-page px-3 py-1.5 text-xs">
                                    <button type="submit" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Catat tindak lanjut') }}</button>
                                </form>
                            @endif
                            @if ($r->status === 'published')
                                <form method="POST" action="{{ route('reviews.hide', $r) }}" class="flex flex-wrap gap-2" onsubmit="return confirm(@js(__('Sembunyikan ulasan ini dari statistik?')))">
                                    @csrf
                                    <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan menyembunyikan') }}" class="rounded-xl border border-line bg-page px-3 py-1.5 text-xs">
                                    <button type="submit" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Sembunyikan') }}</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('reviews.restore', $r) }}">
                                    @csrf
                                    <button type="submit" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Tampilkan kembali') }}</button>
                                </form>
                            @endif
                        </div>
                    @endcan
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $reviews->links() }}</div>
    @endif
@endsection
