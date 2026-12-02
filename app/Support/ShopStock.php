<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Stok yang dijual ke publik, dihitung langsung dari catatan aplikasi (tanpa cache panjang):
 * lele = berat panen tercatat dikurangi penjualan tercatat; maggot = saldo terakhir setiap batch per produk.
 * Hanya angka dan harga terakhir; tidak ada data pembeli.
 */
class ShopStock
{
    public static function get(): array
    {
        $items = array_merge([self::lele()], self::maggot());

        return [
            'items' => array_values($items),
            'updated' => now()->toIso8601String(),
        ];
    }

    private static function lele(): array
    {
        $in = (float) self::safe(fn () => DB::table('fish_harvests')->where('status', 'recorded')->sum('weight_kg'));
        $out = (float) self::safe(fn () => DB::table('fish_sales')->where('status', 'recorded')->sum('weight_kg'));
        $price = (float) self::safe(fn () => DB::table('fish_sales')->where('status', 'recorded')
            ->orderByDesc('sold_at')->orderByDesc('id')->value('price_per_kg'));
        $stock = max(0, round($in - $out, 1));

        return ['key' => 'lele', 'name' => 'Lele segar', 'unit' => 'kg', 'stock' => $stock, 'price' => $price, 'available' => $stock > 0];
    }

    /** @return array<int, array<string, mixed>> */
    private static function maggot(): array
    {
        $rows = self::safe(function () {
            $latest = DB::table('maggot_batch_movements')->selectRaw('MAX(id) as id')->groupBy('batch_id', 'product_id');

            return DB::table('maggot_batch_movements as m')
                ->joinSub($latest, 'l', 'l.id', '=', 'm.id')
                ->join('maggot_products as p', 'p.id', '=', 'm.product_id')
                ->where('p.is_active', true)
                ->groupBy('p.id', 'p.name', 'p.unit')
                ->get(['p.id', 'p.name', 'p.unit', DB::raw('SUM(m.balance_after) as stock')]);
        }, collect());

        $out = [];
        foreach ($rows as $r) {
            $price = (float) self::safe(fn () => DB::table('maggot_sales')->where('status', 'recorded')
                ->where('product_id', $r->id)->orderByDesc('sold_at')->orderByDesc('id')->value('price_per_unit'));
            $stock = max(0, round((float) $r->stock, 1));
            $out[] = ['key' => 'maggot-'.$r->id, 'name' => 'Maggot '.$r->name, 'unit' => (string) $r->unit,
                'stock' => $stock, 'price' => $price, 'available' => $stock > 0];
        }

        return $out;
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
