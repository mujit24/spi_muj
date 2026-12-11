<?php

namespace App\Http\Controllers;

use App\Models\Spi\Unit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Kelola akun: SPI, Pimpinan, Auditee (per unit). Masuk memakai email.
 * SPI tidak pernah melihat/mengisi password asli: yang tampil hanya hash-nya; SPI hanya bisa memberi password standar
 * (config spi.password_standar) dan pengguna wajib membuat password baru saat masuk. Views: resources/views/pengguna/*
 */
class PenggunaController extends Controller
{
    public function index(): View
    {
        return view('pengguna.index', [
            // pendaftaran mandiri yang menunggu verifikasi SPI
            'menunggu' => User::query()->with('unit')->where('status_akun', 'MENUNGGU')->orderBy('created_at')->get(),
            'list' => User::query()->with('unit')->where('status_akun', '!=', 'MENUNGGU')->orderByRaw("CASE role WHEN 'SPI' THEN 1 WHEN 'PIMPINAN' THEN 2 ELSE 3 END")->orderBy('unit_code')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('pengguna.create', ['u' => new User(['role' => 'AUDITEE']), 'units' => $this->units()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        // akun baru selalu memakai password standar → wajib dibuat password baru saat pertama masuk
        $u = User::create($data + ['password' => config('spi.password_standar'), 'wajib_ganti_password' => true]);

        return redirect()->route('pengguna.index')->with('success', 'Akun '.$u->email.' dibuat dengan password standar. Pengguna wajib membuat password baru saat pertama masuk.');
    }

    public function edit(User $pengguna): View
    {
        return view('pengguna.edit', ['u' => $pengguna, 'units' => $this->units()]);
    }

    public function update(Request $request, User $pengguna): RedirectResponse
    {
        $data = $this->validasi($request, $pengguna);
        $reset = $request->boolean('reset_password');
        abort_if($pengguna->is($request->user()) && $data['role'] !== 'SPI', 422, 'Tidak dapat menurunkan peran akun Anda sendiri.');
        $pengguna->update($data);
        if ($reset) {
            $pengguna->forceFill(['password' => config('spi.password_standar'), 'wajib_ganti_password' => true])->save();
        }

        return redirect()->route('pengguna.index')->with('success', 'Akun '.$pengguna->email.' diperbarui.'
            .($reset ? ' Password di-reset ke password standar; pengguna wajib membuat password baru saat masuk.' : ''));
    }

    /** SPI memverifikasi pendaftaran: setujui → akun aktif (bisa masuk), tolak → tidak bisa masuk (alasan ditampilkan saat login). */
    public function verifikasi(Request $request, User $pengguna): RedirectResponse
    {
        abort_unless($pengguna->status_akun === 'MENUNGGU', 422, 'Akun ini tidak sedang menunggu verifikasi.');
        $data = $request->validate([
            'aksi' => ['required', Rule::in(['setujui', 'tolak'])],
            'catatan' => ['nullable', 'required_if:aksi,tolak', 'string', 'max:500'],
        ], ['catatan.required_if' => 'Tulis alasan penolakan.']);

        if ($data['aksi'] === 'setujui' && $pengguna->role === 'AUDITEE' && User::query()->where('unit_code', $pengguna->unit_code)->where('peran_unit', $pengguna->peran_unit)->where('status_akun', 'AKTIF')->whereKeyNot($pengguna->id)->exists()) {
            return back()->with('error', 'Peran '.$pengguna->peran_unit.' di '.$pengguna->unit?->name.' sudah dipakai akun aktif lain. Nonaktifkan/hapus akun lama dulu.');
        }

        $pengguna->forceFill([
            'status_akun' => $data['aksi'] === 'setujui' ? 'AKTIF' : 'DITOLAK',
            'diverifikasi_oleh' => $request->user()->id, 'diverifikasi_at' => now(),
            'catatan_verifikasi' => $data['catatan'] ?? null,
        ])->save();

        return back()->with('success', $data['aksi'] === 'setujui'
            ? 'Akun '.$pengguna->name.' diaktifkan. Ia sudah bisa masuk dengan email dan password-nya.'
            : 'Pendaftaran '.$pengguna->name.' ditolak.');
    }

    public function destroy(Request $request, User $pengguna): RedirectResponse
    {
        if ($pengguna->is($request->user())) {
            return back()->with('error', 'Tidak dapat menghapus akun yang sedang dipakai.');
        }
        $pengguna->delete();

        return redirect()->route('pengguna.index')->with('success', 'Akun '.$pengguna->email.' dihapus.');
    }

    private function validasi(Request $request, ?User $u = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'nik' => ['nullable', 'alpha_num', 'max:30', Rule::unique('users', 'nik')->ignore($u?->id)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($u?->id)],
            'role' => ['required', Rule::in(array_keys(config('spi.role')))],
            'unit_code' => ['nullable', 'required_if:role,AUDITEE', 'exists:spi_units,code'],
            'bagian' => ['nullable', 'string', 'max:150'],
            'peran_unit' => ['nullable', Rule::in(array_keys(User::PERAN_UNIT))],
            'status_akun' => ['nullable', Rule::in(array_keys(User::STATUS_AKUN))],
        ], ['unit_code.required_if' => 'Akun auditee wajib dipilih unitnya.']);

        $data['email'] = strtolower(trim($data['email']));   // email = identitas masuk
        $data['status_akun'] = $data['status_akun'] ?? ($u?->status_akun ?? 'AKTIF');
        if ($data['role'] !== 'AUDITEE') {
            $data['unit_code'] = $data['bagian'] = $data['peran_unit'] = null;
        } else {
            $data['peran_unit'] = $data['peran_unit'] ?? 'USER';
            if ($data['status_akun'] !== 'DITOLAK' && User::slotTerisi($data['unit_code'], $data['peran_unit'], $u?->id)) {
                throw ValidationException::withMessages(['peran_unit' => 'Peran ini di unit tersebut sudah dipakai akun lain (1 User + 1 Admin per divisi/anak perusahaan).']);
            }
        }

        return $data;
    }

    private function units()
    {
        return Unit::query()->where('aktif', true)->orderBy('type')->orderBy('name')->get();
    }
}
