<?php

namespace App\View\Composers;

use App\Models\Spi\Rekomendasi;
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
            $attr->set('spi.nav', ['menu' => $this->menu($user->role), 'gauge' => $this->gauge($user)]);
        }

        $view->with($attr->get('spi.nav'));
    }

    /** [route, label, icon, pola route aktif] */
    private function menu(string $role): array
    {
        if ($role === 'AUDITEE') {
            return [
                ['tindak-lanjut.index', 'Tindak Lanjut Saya', 'fact_check', 'tindak-lanjut.*'],
                ['konsultasi.index', 'Ajukan Konsultasi', 'forum', 'konsultasi.*'],
            ];
        }

        $m = [
            ['dashboard', 'Dashboard Overview', 'grid_view', 'dashboard'],
            ['penugasan.index', 'PKAT '.config('spi.tahun'), 'event_note', 'penugasan.index|penugasan.show'],
            ['laporan.index', 'Laporan', 'description', 'laporan.*'],
            ['tindak-lanjut.index', 'Monitoring TL', 'fact_check', 'tindak-lanjut.*'],
            ['matriks.index', 'Matriks per Unit', 'table_chart', 'matriks.*'],
            ['nomor.index', 'Register Nomor', 'tag', 'nomor.*'],
        ];
        if ($role === 'SPI') {
            array_splice($m, 2, 0, [['penugasan.create', 'Input Penugasan', 'add_task', 'penugasan.create|penugasan.edit']]);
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
