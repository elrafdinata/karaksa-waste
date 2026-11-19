@php
    $json = fn ($data) => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
@endphp
<dl class="grid gap-3 text-sm sm:grid-cols-2">
    <div>
        <dt class="text-xs text-muted">{{ __('Peran saat kejadian') }}</dt>
        <dd>{{ $log->actor_role_snapshot ?: '—' }}</dd>
    </div>
    <div>
        <dt class="text-xs text-muted">{{ __('Entitas') }}</dt>
        <dd>{{ $log->entity_type ? $log->entity_type.' #'.$log->entity_id : '—' }}</dd>
    </div>
    <div>
        <dt class="text-xs text-muted">{{ __('Alamat IP') }}</dt>
        <dd>{{ $log->ip_address ?: '—' }}</dd>
    </div>
    <div>
        <dt class="text-xs text-muted">{{ __('Perangkat') }}</dt>
        <dd class="break-words">{{ $log->user_agent ?: '—' }}</dd>
    </div>
    @if ($log->reason)
        <div class="sm:col-span-2">
            <dt class="text-xs text-muted">{{ __('Alasan') }}</dt>
            <dd>{{ $log->reason }}</dd>
        </div>
    @endif
    @if ($log->before_data)
        <div>
            <dt class="text-xs text-muted">{{ __('Sebelum') }}</dt>
            <dd><pre class="overflow-x-auto rounded-xl bg-page p-3 text-xs">{{ $json($log->before_data) }}</pre></dd>
        </div>
    @endif
    @if ($log->after_data)
        <div>
            <dt class="text-xs text-muted">{{ __('Sesudah') }}</dt>
            <dd><pre class="overflow-x-auto rounded-xl bg-page p-3 text-xs">{{ $json($log->after_data) }}</pre></dd>
        </div>
    @endif
</dl>
