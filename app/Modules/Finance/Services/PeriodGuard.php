<?php

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Models\FinancePeriod;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/** Penjaga periode tertutup: transaksi kas tidak boleh dibuat, disetujui, dicatat, atau di-reversal di periode tertutup. */
class PeriodGuard
{
    public function assertOpen(CarbonInterface|string $date): void
    {
        $period = Carbon::parse($date)->format('Y-m');

        if (FinancePeriod::where('period', $period)->where('status', 'closed')->exists()) {
            throw ValidationException::withMessages(['period' => [__('Periode :period sudah ditutup. Super Admin dapat membukanya kembali bila perlu koreksi.', ['period' => $period])]]);
        }
    }
}
