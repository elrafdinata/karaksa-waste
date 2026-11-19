<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Pembuat nomor kode berurutan (NSB-2026-0001, INT-2026-000001, dst.).
 * Memakai tabel code_sequences. Baris dikunci saat dipakai sehingga nomor tidak dobel.
 * Bila dipanggil di dalam transaksi lain dan transaksi itu dibatalkan, nomor ikut dibatalkan.
 */
class CodeSequence
{
    public function next(string $prefix, int $pad = 4, ?int $year = null): string
    {
        $year ??= (int) now()->format('Y');

        $number = DB::transaction(function () use ($prefix, $year) {
            // Pastikan barisnya ada (aman bila dua permintaan datang bersamaan).
            DB::table('code_sequences')->insertOrIgnore([
                'prefix' => $prefix,
                'year' => $year,
                'last_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $row = DB::table('code_sequences')
                ->where('prefix', $prefix)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            $next = $row->last_number + 1;

            DB::table('code_sequences')
                ->where('id', $row->id)
                ->update(['last_number' => $next, 'updated_at' => now()]);

            return $next;
        });

        return $prefix.'-'.$year.'-'.str_pad((string) $number, $pad, '0', STR_PAD_LEFT);
    }
}
