<?php

namespace App\View\Composers;

use App\Models\Spi\Rekomendasi;
use App\Models\Spi\Tugas;
use App\Models\User;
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
                'menu' => $this->menu($user, $pengingat->count()),
                'gauge' => $this->gauge($user),
                'pengingatTugas' => $pengingat,
            ]);
        }

        $view->with($attr->get('spi.nav'));
    }

    /** [route, label, icon, pola route aktif, angka badge] */
    private function menu($user, int $pengingat = 0): array
    {
        $role = $user->role;
        if ($role === 'AUDITEE') {
            // Admin unit: badge = tindak lanjut menunggu approval-nya; User: yang perlu diisi/dilengkapi
            $badge = Rekomendasi::query()->terlihatOleh($user)->whereIn('status', $user->peran_unit === 'ADMIN' ? ['APRV'] : ['BTL', 'BS'])->count();

            return [
                ['dashboard.unit', 'Dashboard', 'grid_view', 'dashboard.unit'],
                ['tindak-lanjut.index', 'Tindak Lanjut', 'fact_check', 'tindak-lanjut.*', $badge],
                ['konsultasi.index', 'Ajukan Konsultasi', 'forum', 'konsultasi.*'],
                ['bantuan.index', 'Bantuan & FAQ', 'help', 'bantuan.*'],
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
            $m[] = ['pengguna.index', 'Pengguna', 'group', 'pengguna.*', User::query()->where('status_akun', 'MENUNGGU')->count()];
        }
        $m[] = ['bantuan.index', 'Bantuan & FAQ', 'help', 'bantuan.*'];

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
