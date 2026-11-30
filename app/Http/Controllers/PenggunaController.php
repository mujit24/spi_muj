<?php

namespace App\Http\Controllers;

use App\Models\Spi\Unit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Kelola akun: SPI, Pimpinan, Auditee (per unit). Views: resources/views/pengguna/* */
class PenggunaController extends Controller
{
    public function index(): View
    {
        return view('pengguna.index', [
            'list' => User::query()->with('unit')->orderByRaw("CASE role WHEN 'SPI' THEN 1 WHEN 'PIMPINAN' THEN 2 ELSE 3 END")->orderBy('unit_code')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('pengguna.create', ['u' => new User(['role' => 'AUDITEE']), 'units' => $this->units()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $u = User::create($data);

        return redirect()->route('pengguna.index')->with('success', 'Akun '.$u->username.' dibuat. Sampaikan username & password kepada yang bersangkutan.');
    }

    public function edit(User $pengguna): View
    {
        return view('pengguna.edit', ['u' => $pengguna, 'units' => $this->units()]);
    }

    public function update(Request $request, User $pengguna): RedirectResponse
    {
        $data = $this->validasi($request, $pengguna);
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        abort_if($pengguna->is($request->user()) && $data['role'] !== 'SPI', 422, 'Tidak dapat menurunkan peran akun Anda sendiri.');
        $pengguna->update($data);

        return redirect()->route('pengguna.index')->with('success', 'Akun '.$pengguna->username.' diperbarui.');
    }

    public function destroy(Request $request, User $pengguna): RedirectResponse
    {
        if ($pengguna->is($request->user())) {
            return back()->with('error', 'Tidak dapat menghapus akun yang sedang dipakai.');
        }
        $pengguna->delete();

        return redirect()->route('pengguna.index')->with('success', 'Akun '.$pengguna->username.' dihapus.');
    }

    private function validasi(Request $request, ?User $u = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($u?->id)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($u?->id)],
            'role' => ['required', Rule::in(array_keys(config('spi.role')))],
            'unit_code' => ['nullable', 'required_if:role,AUDITEE', 'exists:spi_units,code'],
            'password' => [$u ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ], ['unit_code.required_if' => 'Akun auditee wajib dipilih unitnya.']);

        $data['username'] = strtolower($data['username']);
        if ($data['role'] !== 'AUDITEE') {
            $data['unit_code'] = null;
        }

        return $data;
    }

    private function units()
    {
        return Unit::query()->where('aktif', true)->orderBy('type')->orderBy('name')->get();
    }
}
