<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Login lewat web ditutup: akun hanya masuk lewat aplikasi Android (API + kode email).
 * Di browser, semua jalur menuju login dialihkan ke halaman depan.
 * Di dalam aplikasi, halaman ini muncul bila sesi web berakhir: aplikasi diminta kembali ke layar masuk native.
 */
class WebLoginClosedController extends Controller
{
    public function show(Request $request): Response|\Illuminate\Http\RedirectResponse
    {
        if (! str_contains((string) $request->userAgent(), 'KarakasaApp')) {
            return redirect('/');
        }

        return response()->view('errors.session-ended');
    }

    public function store(): \Illuminate\Http\RedirectResponse
    {
        return redirect('/');
    }
}
