<?php

namespace App\Modules\Reports\Http\Controllers;

use App\Modules\Reports\Services\ReportBuilder;
use App\Modules\Reports\Services\ReportExporter;
use App\Modules\SystemAdministration\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController
{
    public function __construct(private ReportBuilder $builder, private ReportExporter $exporter, private AuditLogger $audit)
    {
    }

    public function index(Request $request): View
    {
        return view('reports.index', ['reports' => $this->builder->allowed($request->user())]);
    }

    public function show(Request $request, string $report): View|RedirectResponse
    {
        $this->authorizeReport($request, $report);
        [$from, $to, $group, $error] = $this->filters($request);

        $data = $error ? ['title' => $this->builder->catalog()[$report]['label'], 'tables' => []] : $this->builder->build($report, $from, $to, $group);

        return view('reports.show', [
            'key' => $report, 'report' => $data, 'from' => $from, 'to' => $to, 'group' => $group, 'error' => $error,
            'formats' => collect(ReportExporter::FORMATS)->mapWithKeys(fn ($f) => [$f => ReportExporter::available($f)])->all(),
        ]);
    }

    public function export(Request $request, string $report, string $format)
    {
        $this->authorizeReport($request, $report);

        if (! in_array($format, ReportExporter::FORMATS, true)) {
            abort(404);
        }

        [$from, $to, $group, $error] = $this->filters($request);

        if ($error) {
            return redirect()->route('reports.show', ['report' => $report] + $request->only('from', 'to', 'group'))->withErrors(['from' => $error]);
        }

        if (! ReportExporter::available($format)) {
            return redirect()->route('reports.show', ['report' => $report, 'from' => $from->toDateString(), 'to' => $to->toDateString(), 'group' => $group])
                ->withErrors(['format' => __('Ekspor :format belum tersedia karena paketnya belum terpasang.', ['format' => strtoupper($format)])]);
        }

        $data = $this->builder->build($report, $from, $to, $group);
        $period = $from->format('d/m/Y').' – '.$to->format('d/m/Y');

        $this->audit->record('report.exported', 'reports', [
            'actor' => $request->user(), 'entity_type' => 'report',
            'after' => ['report' => $report, 'format' => $format, 'from' => $from->toDateString(), 'to' => $to->toDateString(), 'group' => $group],
        ]);

        return $this->exporter->download($format, $data, [
            'period' => $period, 'group' => $group, 'user' => $request->user()->name ?: $request->user()->username,
        ], 'laporan-'.$report.'-'.$from->format('Ymd').'-'.$to->format('Ymd'));
    }

    private function authorizeReport(Request $request, string $report): void
    {
        abort_unless(array_key_exists($report, $this->builder->allowed($request->user())), 403);
    }

    /** @return array{0:Carbon,1:Carbon,2:string,3:?string} */
    private function filters(Request $request): array
    {
        $group = (string) $request->query('group', 'day');
        $group = in_array($group, ReportBuilder::GROUPS, true) ? $group : 'day';

        $from = $this->date((string) $request->query('from', ''));
        $to = $this->date((string) $request->query('to', ''));

        $from ??= now()->startOfMonth();
        $to ??= now();
        $error = null;

        if ($to->lt($from)) {
            $error = __('Tanggal akhir tidak boleh sebelum tanggal awal.');
        } elseif ($from->diffInDays($to) > ReportBuilder::MAX_DAYS) {
            $error = __('Rentang laporan maksimal 5 tahun.');
        }

        return [$from->startOfDay(), $to->copy()->startOfDay(), $group, $error];
    }

    private function date(string $value): ?Carbon
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
