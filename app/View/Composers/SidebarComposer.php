<?php

namespace App\View\Composers;

use App\Models\Spi\Rekomendasi;
use App\Models\Spi\Tugas;
use Illuminate\View\View;

/**
 * Data menu & gauge untuk layouts/partials/{sidebar,header}.blade.php.
 * Tambah menu baru di method menu() — urutan & hak akses per peran.
 */
class SidebarComposer
{
    public function compose(View $view): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        // dihitung sekali per request (sidebar & header memakai data yang sama)
        $attr = request()->attributes;
        if (! $attr->has('spi.nav')) {
            $pengingat = $user->role === 'AUDITEE' ? collect() : Tugas::pengingat();
            $attr->set('spi.nav', [
                'menu' => $this->menu($user->role, $pengingat->count()),
                'gauge' => $this->gauge($user),
                'pengingatTugas' => $pengingat,
            ]);
        }

        $view->with($attr->get('spi.nav'));
    }

    /** [route, label, icon, pola route aktif, angka badge] */
    private function menu(string $role, int $pengingat = 0): array
    {
        if ($role === 'AUDITEE') {
            return [
                ['tindak-lanjut.index', 'Tindak Lanjut Saya', 'fact_check', 'tindak-lanjut.*'],
                ['konsultasi.index', 'Ajukan Konsultasi', 'forum', 'konsultasi.*'],
            ];
        }

        $m = [
            ['dashboard', 'Dashboard Overview', 'grid_view', 'dashboard'],
            ['tugas.index', 'Agenda Kerja', 'checklist', 'tugas.*', $pengingat],
            // PKAT per tahun = tab "PKAT & Laporan" di RKAT MUJ Group
            ['rkat.index', 'RKAT MUJ Group', 'account_tree', 'rkat.*|penugasan.show'],
            ['laporan.index', 'Laporan', 'description', 'laporan.*'],
            ['tindak-lanjut.index', 'Monitoring TL', 'fact_check', 'tindak-lanjut.*'],
            ['matriks.index', 'Matriks per Unit', 'table_chart', 'matriks.*'],
            ['nomor.index', 'Register Nomor', 'tag', 'nomor.*'],
        ];
        if ($role === 'SPI') {
            array_splice($m, 3, 0, [['penugasan.create', 'Input Penugasan', 'add_task', 'penugasan.create|penugasan.edit']]);
            $m[] = ['pengaturan.index', 'Pengaturan & Tim', 'admin_panel_settings', 'pengaturan.*'];
            $m[] = ['pengguna.index', 'Pengguna', 'group', 'pengguna.*'];
        }

        return $m;
    }

    private function gauge($user): array
    {
        $rs = Rekomendasi::query()->terlihatOleh($user)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $basis = $rs->sum() - ($rs['TPTD'] ?? 0);

        return [
            'pct' => $basis ? (int) round(($rs['S'] ?? 0) / $basis * 100) : 0,
            'sesuai' => (int) ($rs['S'] ?? 0),
            'basis' => $basis,
        ];
    }
}
