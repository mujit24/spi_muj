<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Ganti password sendiri. Wajib saat masuk dengan password standar dari SPI (wajib_ganti_password);
 * selain itu harus memasukkan password lama. Views: resources/views/auth/password.blade.php
 */
class PasswordController extends Controller
{
    public function edit(Request $request): View
    {
        return view('auth.password', ['wajib' => (bool) $request->user()->wajib_ganti_password]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'password_lama' => [$user->wajib_ganti_password ? 'nullable' : 'required', 'string', 'current_password'],
            'password' => ['required', 'confirmed', ...RegistrasiController::aturanPassword(),
                function (string $attr, mixed $v, \Closure $fail) {
                    if ($v === config('spi.password_standar')) {
                        $fail('Password baru tidak boleh sama dengan password standar.');
                    }
                }],
        ], RegistrasiController::pesanPassword() + [
            'password_lama.required' => 'Isi password lama.',
            'password_lama.current_password' => 'Password lama salah.',
        ]);

        $user->forceFill(['password' => $data['password'], 'wajib_ganti_password' => false])->save();
        $request->session()->regenerate();

        return redirect()->route('home')->with('success', 'Password baru tersimpan. Gunakan password ini saat masuk berikutnya.');
    }
}
