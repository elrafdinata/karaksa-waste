<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $report['title'] }}</title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #1f2937; }
        h1 { font-size: 15px; margin: 0; }
        h2 { font-size: 12px; margin: 14px 0 4px; }
        .org { font-size: 9px; letter-spacing: 1px; color: #4b5563; }
        .meta { margin: 4px 0 10px; color: #4b5563; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d1d5db; padding: 4px 6px; text-align: left; }
        th { background: #f3f4f6; }
        .r { text-align: right; }
        tfoot td { font-weight: bold; background: #f9fafb; }
        .foot { margin-top: 14px; font-size: 9px; color: #6b7280; }
    </style>
</head>
<body>
    <p class="org">KARAKSA WASTE · {{ __('Kelompok KKN 30 UNTARA') }}</p>
    <h1>{{ __('Laporan :name', ['name' => $report['title']]) }}</h1>
    <p class="meta">{{ __('Periode') }}: {{ $meta['period'] }}</p>

    @foreach ($report['tables'] as $t)
        <h2>{{ $t['title'] }}</h2>
        @if (empty($t['rows']))
            <p>{{ __('Tidak ada data pada periode ini.') }}</p>
        @else
            <table>
                <thead>
                    <tr>@foreach ($t['columns'] as $c)<th class="{{ $c['type'] === 'text' ? '' : 'r' }}">{{ $c['label'] }}</th>@endforeach</tr>
                </thead>
                <tbody>
                    @foreach ($t['rows'] as $row)
                        <tr>@foreach ($row as $i => $v)<td class="{{ $t['columns'][$i]['type'] === 'text' ? '' : 'r' }}">{{ \App\Modules\Reports\Services\ReportBuilder::format($t['columns'][$i]['type'], $v) }}</td>@endforeach</tr>
                    @endforeach
                </tbody>
                @if ($t['total'])
                    <tfoot>
                        <tr>@foreach ($t['total'] as $i => $v)<td class="{{ $t['columns'][$i]['type'] === 'text' ? '' : 'r' }}">{{ \App\Modules\Reports\Services\ReportBuilder::format($t['columns'][$i]['type'], $v) }}</td>@endforeach</tr>
                    </tfoot>
                @endif
            </table>
        @endif
    @endforeach

    <p class="foot">{{ __('Dibuat pada :time oleh :user', ['time' => $generatedAt->format('d/m/Y H:i'), 'user' => $meta['user']]) }}</p>
</body>
</html>
