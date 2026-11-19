<?php

namespace App\Modules\IdentityAccess\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\IdentityAccess\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'locale' => ['required', Rule::in(SetLocale::SUPPORTED)],
        ]);

        $request->session()->put('locale', $data['locale']);

        // Pengguna yang sudah masuk: simpan pilihan di akun agar ikut ke perangkat lain.
        $user = $request->user();
        if ($user) {
            $user->forceFill(['locale' => $data['locale']])->save();
        }

        return back();
    }
}
