<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Spi\Unit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Registrasi mandiri auditee: entitas (MUJ Holding / anak perusahaan) → bagian/divisi → peran (User / Admin)
 * → nama, NIK, email, password (2x). Masuk memakai email + password. Akun berstatus MENUNGGU sampai diverifikasi SPI (menu Pengguna).
 * Kuota: MUJ Holding 1 User + 1 Admin per divisi; anak perusahaan 1 User + 1 Admin per AP.
 * Views: resources/views/auth/daftar.blade.php
 */
class RegistrasiController extends Controller
{
    public const HOLDING = 'HOLDING';

    public function create(): View
    {
        return view('auth.daftar', [
            'entitas' => $this->entitas(),
            'divisi' => $this->divisi(),
            // slot yang sudah terisi per unit: {KEU: ['USER'], MUJI: ['USER', 'ADMIN'], …}
            'terisi' => User::query()->where('role', 'AUDITEE')->whereIn('status_akun', ['MENUNGGU', 'AKTIF'])
                ->whereNotNull('unit_code')->get(['unit_code', 'peran_unit'])
                ->groupBy('unit_code')->map(fn ($g) => $g->pluck('peran_unit')->filter()->values()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $ap = $this->anakPerusahaan()->pluck('code')->all();
        $request->merge(['nik' => preg_replace('/\s+/', '', (string) $request->input('nik')), 'email' => strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'entitas' => ['required', Rule::in(array_merge([self::HOLDING], $ap))],
            'divisi' => ['nullable', Rule::requiredIf($request->input('entitas') === self::HOLDING), Rule::in($this->divisi()->pluck('code')->all())],
            'bagian' => ['nullable', Rule::requiredIf($request->input('entitas') !== self::HOLDING), 'string', 'max:150'],
            'peran_unit' => ['required', Rule::in(array_keys(User::PERAN_UNIT))],
            'name' => ['required', 'string', 'max:150'],
            'nik' => ['required', 'alpha_num', 'min:4', 'max:30', 'unique:users,nik'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', ...static::aturanPassword()],
        ], static::pesanPassword() + [
            'divisi.required' => 'Pilih divisi Anda di MUJ Holding.',
            'bagian.required' => 'Isi bagian/divisi Anda di anak perusahaan.',
            'nik.unique' => 'NIK ini sudah terdaftar.',
            'email.unique' => 'Email ini sudah terdaftar.',
        ], ['name' => 'nama', 'nik' => 'NIK', 'peran_unit' => 'peran', 'bagian' => 'bagian/divisi']);

        $holding = $data['entitas'] === self::HOLDING;
        $unit = $holding ? $data['divisi'] : $data['entitas'];
        if (User::slotTerisi($unit, $data['peran_unit'])) {
            return back()->withInput($request->except('password', 'password_confirmation'))->withErrors([
                'peran_unit' => 'Akun '.($data['peran_unit'] === 'ADMIN' ? 'Admin' : 'User').' untuk '.($holding ? 'divisi' : 'anak perusahaan').' ini sudah terdaftar. Hubungi SPI bila perlu diganti.',
            ]);
        }

        User::create([
            'name' => $data['name'], 'nik' => $data['nik'], 'email' => $data['email'],
            'password' => $data['password'], 'role' => 'AUDITEE', 'unit_code' => $unit,
            'bagian' => $holding ? Unit::query()->where('code', $unit)->value('name') : trim($data['bagian']),
            'peran_unit' => $data['peran_unit'], 'status_akun' => 'MENUNGGU',
        ]);

        return redirect()->route('login')->with('success', 'Pendaftaran terkirim. Akun Anda akan aktif setelah diverifikasi SPI; setelah itu masuk dengan email dan password Anda.');
    }

    /** Password: 5–8 karakter, wajib huruf besar, angka, dan simbol. */
    public static function aturanPassword(): array
    {
        return ['string', 'min:5', 'max:8', function (string $attr, mixed $v, \Closure $fail) {
            $kurang = array_keys(array_filter([
                'huruf besar' => ! preg_match('/[A-Z]/', (string) $v),
                'angka' => ! preg_match('/[0-9]/', (string) $v),
                'simbol (mis. ! @ # $ %)' => ! preg_match('/[^A-Za-z0-9]/', (string) $v),
            ]));
            if ($kurang) {
                $fail('Password harus memuat '.implode(', ', $kurang).'.');
            }
        }];
    }

    public static function pesanPassword(): array
    {
        return [
            'password.min' => 'Password minimal 5 karakter.',
            'password.max' => 'Password maksimal 8 karakter.',
            'password.confirmed' => 'Ulangi password tidak sama.',
        ];
    }

    /** Pilihan entitas: MUJ Holding + anak perusahaan (MUJI, ENM, ONWJ). */
    private function entitas(): array
    {
        return [self::HOLDING => 'MUJ Holding'] + $this->anakPerusahaan()->pluck('name', 'code')->all();
    }

    private function anakPerusahaan(): Collection
    {
        return Unit::query()->where('aktif', true)->where('type', 'Anak Perusahaan')->orderBy('name')->get(['code', 'name']);
    }

    private function divisi(): Collection
    {
        return Unit::query()->where('aktif', true)->where('type', 'Divisi')->orderBy('name')->get(['code', 'name']);
    }
}
