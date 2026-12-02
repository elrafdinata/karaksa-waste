<?php

namespace App\Http\Controllers;

use App\Support\ShopStock;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/** Toko publik: stok lele dan maggot langsung dari aplikasi; pesanan lewat WhatsApp pengurus. */
class ShopController extends Controller
{
    public function index(): View
    {
        return view('toko', ['data' => ShopStock::get(), 'wa' => (string) config('shop.whatsapp')]);
    }

    public function stock(): JsonResponse
    {
        return response()->json(ShopStock::get())->header('Cache-Control', 'no-store');
    }
}
