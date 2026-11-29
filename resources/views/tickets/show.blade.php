@extends('layouts.app')

@section('title', $ticket->subject)

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $btn = 'rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft';
        $primary = 'rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover';
        $next = \App\Modules\Tickets\Models\Ticket::transitions()[$ticket->status] ?? [];
        $labels = \App\Modules\Tickets\Models\Ticket::statusLabels();
        $loose = $ticket->attachments->whereNull('message_id');
    @endphp

    @include('tickets._tabs')
    @include('operations._errors')
    @include('operations._flash')

    <div class="mb-4 rounded-2xl border border-line bg-surface p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="font-mono text-xs text-muted">{{ $ticket->ticket_code }}</p>
                <h2 class="text-lg font-semibold">{{ $ticket->subject }}</h2>
                <p class="mt-1 text-sm text-muted">
                    {{ $ticket->categoryLabel() }} · {{ $ticket->moduleLabel() }} · {{ $ticket->created_at->format('d/m/Y H:i') }}
                </p>
                <p class="text-sm">
                    {{ __('Pelapor') }}:
                    <span class="font-medium">{{ $ticket->customer?->name ?? $ticket->reporter_name }}</span>
                    @if ($ticket->customer)<span class="font-mono text-xs text-muted">{{ $ticket->customer->member_code }}</span>@endif
                </p>
                <p class="text-xs text-muted">{{ __('Dicatat oleh :name', ['name' => $ticket->creator?->name ?? '—']) }}</p>
            </div>
            <div class="text-right">
                <span class="rounded-full border border-line px-3 py-1 text-xs">{{ $ticket->statusLabel() }}</span>
                <p class="mt-2 text-xs text-muted">{{ __('PIC') }}: {{ $ticket->assignee?->name ?? '—' }}</p>
            </div>
        </div>

        <p class="mt-4 whitespace-pre-line text-sm">{{ $ticket->description }}</p>

        @if ($loose->isNotEmpty())
            <ul class="mt-3 divide-y divide-line border-t border-line text-sm">
                @foreach ($loose as $att)
                    @php
                        $ver = $att->document?->currentVersion;
                    @endphp
                    @if ($ver)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                            <span>{{ $ver->original_name }} <span class="text-xs text-muted">{{ $ver->humanSize() }}</span></span>
                            <span class="flex gap-2">
                                <a href="{{ route('tickets.attachments.download', [$ticket, $att]) }}" class="{{ $btn }}">{{ __('Unduh') }}</a>
                                @if ($ver->canPreview())
                                    <a href="{{ route('tickets.attachments.download', ['ticket' => $ticket, 'attachment' => $att, 'inline' => 1]) }}" target="_blank" rel="noopener" class="{{ $btn }}">{{ __('Pratinjau') }}</a>
                                @endif
                            </span>
                        </li>
                    @endif
                @endforeach
            </ul>
        @endif

        @if ($ticket->status === \App\Modules\Tickets\Models\Ticket::DONE)
            <p class="mt-4 rounded-xl border border-line bg-page px-3 py-2 text-sm"><span class="font-medium">{{ __('Hasil penyelesaian') }}:</span> {{ $ticket->resolution }}</p>
        @elseif ($ticket->status === \App\Modules\Tickets\Models\Ticket::REJECTED)
            <p class="mt-4 rounded-xl border border-red-300 bg-red-50 px-3 py-2 text-sm text-red-800"><span class="font-medium">{{ __('Alasan penolakan') }}:</span> {{ $ticket->reject_reason }}</p>
        @endif
    </div>

    @if ($canWork || $canManage)
        <div class="mb-4 grid gap-4 lg:grid-cols-2">
            @if ($canWork && ! $ticket->isClosed() && $next !== [])
                <form method="POST" action="{{ route('tickets.status', $ticket) }}" class="rounded-2xl border border-line bg-surface p-5">
                    @csrf
                    <h3 class="text-sm font-semibold">{{ __('Ubah status') }}</h3>
                    <div class="mt-3">
                        <label for="status" class="text-sm font-medium">{{ __('Status baru') }}</label>
                        <select id="status" name="status" required class="{{ $field }}">
                            @foreach ($next as $code)
                                <option value="{{ $code }}">{{ $labels[$code] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mt-3">
                        <label for="note" class="text-sm font-medium">{{ __('Catatan') }}</label>
                        <textarea id="note" name="note" rows="2" maxlength="1000" class="{{ $field }}"></textarea>
                        <p class="mt-1 text-xs text-muted">{{ __('Wajib diisi untuk Selesai (hasil penyelesaian) dan Ditolak (alasan).') }}</p>
                    </div>
                    <button type="submit" class="mt-3 {{ $primary }}">{{ __('Simpan status') }}</button>
                </form>
            @endif

            <div class="rounded-2xl border border-line bg-surface p-5">
                <h3 class="text-sm font-semibold">{{ __('Penugasan') }}</h3>
                <p class="mt-1 text-sm">{{ __('PIC') }}: {{ $ticket->assignee?->name ?? __('belum ada') }}</p>

                @if ($canWork && $ticket->assigned_to === null && ! $ticket->isClosed())
                    <form method="POST" action="{{ route('tickets.take', $ticket) }}" class="mt-3">
                        @csrf
                        <button type="submit" class="{{ $primary }}">{{ __('Ambil tiket ini') }}</button>
                    </form>
                @endif

                @if ($canManage && ! $ticket->isClosed())
                    <form method="POST" action="{{ route('tickets.assign', $ticket) }}" class="mt-3 flex flex-wrap items-end gap-3">
                        @csrf
                        <div class="min-w-0 flex-1">
                            <label for="assigned_to" class="text-sm font-medium">{{ __('Tugaskan ke') }}</label>
                            <select id="assigned_to" name="assigned_to" class="{{ $field }}">
                                <option value="">{{ __('— lepas penugasan —') }}</option>
                                @foreach ($assignable as $u)
                                    <option value="{{ $u->id }}" @selected((int) $ticket->assigned_to === (int) $u->id)>{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="{{ $btn }} py-2">{{ __('Simpan') }}</button>
                    </form>
                @endif

                @if ($canManage && $ticket->isClosed())
                    <form method="POST" action="{{ route('tickets.reopen', $ticket) }}" class="mt-3 flex flex-wrap items-end gap-3" onsubmit="return confirm(@js(__('Buka kembali tiket ini?')))">
                        @csrf
                        <div class="min-w-0 flex-1">
                            <label for="reason" class="text-sm font-medium">{{ __('Alasan membuka kembali') }}</label>
                            <input id="reason" name="reason" type="text" required maxlength="500" class="{{ $field }}">
                        </div>
                        <button type="submit" class="{{ $btn }} py-2">{{ __('Buka kembali') }}</button>
                    </form>
                @endif
            </div>
        </div>
    @endif

    @php
        $guides = $ticket->helpArticles;
        $pickable = $canWork && ! $ticket->isClosed()
            ? \App\Modules\Help\Models\HelpArticle::visibleTo(auth()->user())->where('status', 'published')->whereNotIn('id', $guides->pluck('id'))->orderBy('title')->get(['id', 'title'])
            : collect();
    @endphp
    @if ($guides->isNotEmpty() || $pickable->isNotEmpty())
        <div class="mb-4 rounded-2xl border border-line bg-surface p-5">
            <h3 class="text-sm font-semibold">{{ __('Panduan terkait') }}</h3>
            @if ($guides->isEmpty())
                <p class="mt-2 text-sm text-muted">{{ __('Belum ada panduan yang ditautkan.') }}</p>
            @else
                <ul class="mt-2 divide-y divide-line text-sm">
                    @foreach ($guides as $g)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                            <a href="{{ route('help.show', $g) }}" class="underline">{{ $g->title }}</a>
                            @if ($canWork && ! $ticket->isClosed())
                                <form method="POST" action="{{ route('tickets.guides.destroy', [$ticket, $g]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="{{ $btn }}">{{ __('Lepas') }}</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
            @if ($pickable->isNotEmpty())
                <form method="POST" action="{{ route('tickets.guides.store', $ticket) }}" class="mt-3 flex flex-wrap items-end gap-3">
                    @csrf
                    <div class="min-w-0 flex-1">
                        <label for="article_id" class="text-sm font-medium">{{ __('Tautkan panduan') }}</label>
                        <select id="article_id" name="article_id" required class="{{ $field }}">
                            <option value="">{{ __('— pilih —') }}</option>
                            @foreach ($pickable as $p)
                                <option value="{{ $p->id }}">{{ $p->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="{{ $btn }} py-2">{{ __('Tautkan') }}</button>
                </form>
            @endif
        </div>
    @endif

    <div class="mb-4 rounded-2xl border border-line bg-surface p-5">
        <h3 class="text-sm font-semibold">{{ __('Percakapan') }}</h3>
        @if ($ticket->messages->isEmpty())
            <p class="mt-2 text-sm text-muted">{{ __('Belum ada pesan.') }}</p>
        @else
            <ul class="mt-3 space-y-3">
                @foreach ($ticket->messages as $m)
                    <li class="rounded-xl border {{ $m->is_internal ? 'border-amber-300 bg-amber-50 text-amber-950' : 'border-line bg-page' }} px-3 py-2 text-sm">
                        <p class="text-xs {{ $m->is_internal ? '' : 'text-muted' }}">
                            {{ $m->sender?->name ?? '—' }} · {{ $m->created_at?->format('d/m/Y H:i') }}
                            @if ($m->is_internal) · <span class="font-medium">{{ __('Catatan internal') }}</span>@endif
                        </p>
                        <p class="mt-1 whitespace-pre-line">{{ $m->message }}</p>
                        @foreach ($m->attachments as $att)
                            @php
                                $ver = $att->document?->currentVersion;
                            @endphp
                            @if ($ver)
                                <p class="mt-1 text-xs"><a href="{{ route('tickets.attachments.download', [$ticket, $att]) }}" class="underline">{{ $ver->original_name }}</a> <span class="text-muted">{{ $ver->humanSize() }}</span></p>
                            @endif
                        @endforeach
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($canWork && ! $ticket->isClosed())
            <form method="POST" action="{{ route('tickets.message', $ticket) }}" enctype="multipart/form-data" class="mt-4">
                @csrf
                <label for="message" class="text-sm font-medium">{{ __('Tulis pesan') }}</label>
                <textarea id="message" name="message" rows="3" required maxlength="5000" class="{{ $field }}"></textarea>
                <div class="mt-2 grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="msg_files" class="text-xs text-muted">{{ __('Lampiran (opsional, maksimal 3 file)') }}</label>
                        <input id="msg_files" name="files[]" type="file" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.jpg,.jpeg,.png,.webp" class="{{ $field }}">
                    </div>
                    <label class="flex items-end gap-2 pb-2 text-sm">
                        <input type="checkbox" name="is_internal" value="1" class="rounded border-line">
                        {{ __('Catatan internal (tidak untuk nasabah)') }}
                    </label>
                </div>
                <button type="submit" class="mt-3 {{ $primary }}">{{ __('Kirim') }}</button>
            </form>
        @endif
    </div>

    <div class="rounded-2xl border border-line bg-surface p-5">
        <h3 class="text-sm font-semibold">{{ __('Riwayat status') }}</h3>
        <ul class="mt-3 divide-y divide-line text-sm">
            @foreach ($ticket->histories as $h)
                <li class="py-2">
                    <span class="text-xs text-muted">{{ $h->created_at?->format('d/m/Y H:i') }} · {{ $h->actor?->name ?? '—' }}</span>
                    <p>
                        @if ($h->from_status && $h->from_status !== $h->to_status)
                            {{ $labels[$h->from_status] ?? $h->from_status }} → {{ $labels[$h->to_status] ?? $h->to_status }}
                        @elseif ($h->from_status)
                            {{ $labels[$h->to_status] ?? $h->to_status }}
                        @else
                            {{ __('Tiket dibuat') }} ({{ $labels[$h->to_status] ?? $h->to_status }})
                        @endif
                    </p>
                    @if ($h->note)<p class="text-xs text-muted">{{ $h->note }}</p>@endif
                </li>
            @endforeach
        </ul>
    </div>
@endsection
