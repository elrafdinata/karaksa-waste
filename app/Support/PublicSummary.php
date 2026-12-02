<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Ringkasan publik untuk halaman depan: hanya angka agregat dan daftar penjualan terbaru
 * TANPA nama pembeli, kode transaksi, atau data pribadi lain. Disimpan di cache singkat agar selalu segar.
 */
class PublicSummary
{
    private const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public static function get(): array
    {
        return Cache::remember('public-summary-v1', 120, fn () => self::build());
    }

    public static function build(): array
    {
        $lele = self::lele();
        $maggot = self::maggot();

        $recent = array_merge($lele['rows'], $maggot['rows']);
        usort($recent, fn ($a, $b) => [$b['date'], $b['id']] <=> [$a['date'], $a['id']]);
        $recent = array_map(fn ($r) => [
            'date' => date('d/m/Y', strtotime($r['date'])),
            'item' => $r['item'],
            'qty' => self::num($r['qty'], 1).' '.$r['unit'],
            'price' => 'Rp '.self::num($r['price'], 0).'/'.$r['unit'],
        ], array_slice($recent, 0, 6));

        unset($lele['rows'], $maggot['rows']);

        return [
            'stats' => [
                'sampah' => round((float) self::safe(fn () => DB::table('waste_intake_items as i')
                    ->join('waste_intakes as w', 'w.id', '=', 'i.waste_intake_id')
                    ->where('w.status', 'confirmed')->where('i.unit', 'kg')->sum('i.weight')), 1),
                'nasabah' => (int) self::safe(fn () => DB::table('customers')->where('status', 'active')->count()),
                'maggot' => round((float) self::safe(fn () => DB::table('maggot_harvests')->where('status', 'recorded')->sum('quantity')), 1),
                'lele' => round((float) self::safe(fn () => DB::table('fish_harvests')->where('status', 'recorded')->sum('weight_kg')), 1),
            ],
            'sales' => ['lele' => $lele, 'maggot' => $maggot, 'recent' => $recent],
            'updated' => now()->toIso8601String(),
        ];
    }

    private static function lele(): array
    {
        $rows = self::safe(fn () => DB::table('fish_sales')->where('status', 'recorded')
            ->get(['id', 'weight_kg', 'price_per_kg', 'total_amount', 'sold_at']), collect());

        $items = [];
        foreach ($rows as $r) {
            $items[] = ['id' => (int) $r->id, 'date' => (string) $r->sold_at, 'qty' => (float) $r->weight_kg,
                'price' => (float) $r->price_per_kg, 'amount' => (float) $r->total_amount, 'unit' => 'kg', 'item' => 'Lele segar'];
        }

        return self::summarize($items);
    }

    private static function maggot(): array
    {
        $rows = self::safe(fn () => DB::table('maggot_sales as s')->join('maggot_products as p', 'p.id', '=', 's.product_id')
            ->where('s.status', 'recorded')
            ->get(['s.id', 's.quantity', 's.price_per_unit', 's.total_amount', 's.sold_at', 'p.name', 'p.unit']), collect());

        $items = [];
        $byProduct = [];
        foreach ($rows as $r) {
            $items[] = ['id' => (int) $r->id + 1_000_000, 'date' => (string) $r->sold_at, 'qty' => (float) $r->quantity,
                'price' => (float) $r->price_per_unit, 'amount' => (float) $r->total_amount, 'unit' => (string) $r->unit, 'item' => (string) $r->name];
            $key = $r->name.'|'.$r->unit;
            $byProduct[$key]['name'] = $r->name;
            $byProduct[$key]['unit'] = $r->unit;
            $byProduct[$key]['qty'] = ($byProduct[$key]['qty'] ?? 0) + (float) $r->quantity;
            $byProduct[$key]['amount'] = ($byProduct[$key]['amount'] ?? 0) + (float) $r->total_amount;
        }

        $out = self::summarize($items);
        usort($byProduct, fn ($a, $b) => $b['qty'] <=> $a['qty']);
        $out['products'] = array_map(fn ($p) => [
            'name' => $p['name'], 'unit' => $p['unit'], 'qty' => round($p['qty'], 1),
            'avg' => $p['qty'] > 0 ? round($p['amount'] / $p['qty']) : 0,
        ], array_slice($byProduct, 0, 4));

        return $out;
    }

    /** @param  array<int, array<string, mixed>>  $items */
    private static function summarize(array $items): array
    {
        $qty = 0.0;
        $amount = 0.0;
        foreach ($items as $i) {
            $qty += $i['qty'];
            $amount += $i['amount'];
        }

        $months = [];
        for ($k = 5; $k >= 0; $k--) {
            $d = now()->startOfMonth()->subMonths($k);
            $months[$d->format('Y-m')] = ['l' => self::BULAN[(int) $d->format('n') - 1], 'v' => 0.0];
        }
        foreach ($items as $i) {
            $key = substr($i['date'], 0, 7);
            if (isset($months[$key])) {
                $months[$key]['v'] += $i['qty'];
            }
        }

        usort($items, fn ($a, $b) => [$b['date'], $b['id']] <=> [$a['date'], $a['id']]);

        return [
            'qty' => round($qty, 1),
            'trx' => count($items),
            'amount' => round($amount),
            'avg' => $qty > 0 ? round($amount / $qty) : 0,
            'last_price' => $items[0]['price'] ?? 0,
            'months' => array_values(array_map(fn ($m) => ['l' => $m['l'], 'v' => round($m['v'], 1)], $months)),
            'rows' => array_slice($items, 0, 6),
        ];
    }

    private static function num(float $n, int $dec): string
    {
        return number_format($n, $dec, ',', '.');
    }

    private static function safe(callable $fn, mixed $default = 0): mixed
    {
        try {
            return $fn();
        } catch (Throwable) {
            return $default;
        }
    }
}
