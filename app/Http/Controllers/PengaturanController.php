<?php

namespace App\Http\Controllers;

use App\Models\Spi\Setting;
use App\Models\Spi\TimAuditor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Menu Pengaturan: kop, penandatangan & penomoran. Tim SPI ada di TimController. */
class PengaturanController extends Controller
{
    public function index(): View
    {
        return view('pengaturan.index', [
            'cfg' => Setting::asConfig(),
            'tim' => TimAuditor::query()->where('aktif', true)->orderByDesc('is_kepala')->orderBy('id')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'perusahaan' => ['required', 'string', 'max:200'],
            'kota' => ['required', 'string', 'max:100'],
            'ttdNama' => ['required', 'string', 'max:150'],
            'ttdJabatan' => ['required', 'string', 'max:200'],
        ]);

        DB::transaction(function () use ($data) {
            foreach ($data as $k => $v) {
                Setting::put($k, is_string($v) ? trim($v) : $v);
            }
            TimAuditor::query()->where('is_kepala', true)->update(['nama' => trim($data['ttdNama']), 'jabatan' => trim($data['ttdJabatan'])]);
        });

        return back()->with('success', 'Pengaturan disimpan.');
    }
}
