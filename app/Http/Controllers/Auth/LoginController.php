<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function index(): View
    {
        return view('auth.index');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'max:200'],
        ], ['email.required' => 'Isi email Anda.', 'email.email' => 'Masuk memakai alamat email.']);

        $key = 'spi-login:'.$data['email'].'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.',
            ]);
        }

        // masuk dengan email + password
        $user = User::query()->where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        }
        if ($user->status_akun !== 'AKTIF') {
            throw ValidationException::withMessages(['email' => $user->status_akun === 'DITOLAK'
                ? 'Pendaftaran akun Anda ditolak SPI'.($user->catatan_verifikasi ? ': '.$user->catatan_verifikasi : '.').' Hubungi SPI.'
                : 'Akun Anda belum diverifikasi SPI. Silakan tunggu konfirmasi dari SPI.']);
        }
        // masuk dengan password standar → wajib membuat password baru (middleware WajibGantiPassword)
        if (! $user->wajib_ganti_password && hash_equals(config('spi.password_standar'), $data['password'])) {
            $user->forceFill(['wajib_ganti_password' => true])->save();
        }
        Auth::login($user);

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
