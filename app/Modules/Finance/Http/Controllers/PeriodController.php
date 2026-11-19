<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Finance\Models\CashTransaction;
use App\Modules\Finance\Models\FinancePeriod;
use App\Modules\Finance\Services\PeriodManager;
use App\Modules\Finance\Services\Reconciliation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class PeriodController
{
    public function __construct(
        private PeriodManager $manager,
        private Reconciliation $reconciliation,
    ) {
    }

    public function index(): View
    {
        $now = now();
        $first = CashTransaction::min('occurred_on');
        $start = $first ? Carbon::parse($first)->startOfMonth() : $now->copy()->startOfMonth();
        $floor = $now->copy()->subMonths(23)->startOfMonth();

        if ($start->lt($floor)) {
            $start = $floor;
        }

        $summaries = $this->manager->summaries();
        $rows = FinancePeriod::with('closer')->get()->keyBy('period');
        $months = [];

        for ($m = $now->copy()->startOfMonth(); $m->gte($start); $m->subMonth()) {
            $p = $m->format('Y-m');
            $row = $rows->get($p);
            $closed = $row && $row->status === 'closed';
            $ended = $m->copy()->endOfMonth()->lt($now->copy()->startOfDay());

            $months[] = [
                'period' => $p,
                'label' => $m->translatedFormat('F Y'),
                'state' => $closed ? 'closed' : ($ended ? 'ready' : 'ongoing'),
                'in' => ($summaries[$p]['in'] ?? 0) / 100,
                'out' => ($summaries[$p]['out'] ?? 0) / 100,
                'count' => $summaries[$p]['count'] ?? 0,
                'pending' => $summaries[$p]['pending'] ?? 0,
                'row' => $row,
            ];
        }

        return view('finance.periods', ['months' => $months]);
    }

    public function reconciliation(): View
    {
        return view('finance.reconciliation', ['result' => $this->reconciliation->run()]);
    }

    public function close(Request $request, string $period): RedirectResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:500']]);

        $this->manager->close($request->user(), $period, $data['note'] ?? null);

        return redirect()->route('finance.periods.index')->with('success', __('Periode :period ditutup.', ['period' => $period]));
    }

    public function reopen(Request $request, string $period): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']], [
            'reason.required' => __('Alasan wajib diisi.'),
        ]);

        $this->manager->reopen($request->user(), $period, $data['reason']);

        return redirect()->route('finance.periods.index')->with('success', __('Periode :period dibuka kembali.', ['period' => $period]));
    }
}
