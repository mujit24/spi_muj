<?php

namespace App\Http\Controllers;

use App\Models\Spi\Penugasan;
use App\Models\Spi\Tugas;
use App\Models\User;
use App\Services\Spi\Fmt;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Agenda Kerja SPI (to-do list): daftar, Gantt chart, pengingat.
 * Sub-tugas: TugasSubController · Dokumen (link): TugasDokumenController
 * Views: resources/views/tugas/*
 */
class TugasController extends Controller
{
    public function index(Request $request): View
    {
        $f = $this->filter($request, ['tampilan' => 'daftar', 'status' => 'aktif', 'pic' => 'all', 'kategori' => 'all', 'q' => '', 'skala' => 'hari', 'bulan' => '', 'mode' => 'bulan']);
        $user = $request->user();

        $list = Tugas::query()->with(['sub', 'pic', 'penugasan'])->withCount('dokumen')
            // papan selalu menampilkan ketiga kolom → filter status tidak dipakai
            ->when($f['tampilan'] !== 'papan' && $f['status'] === 'aktif', fn ($q) => $q->aktif())
            ->when($f['tampilan'] !== 'papan' && $f['status'] === 'selesai', fn ($q) => $q->whereNotNull('selesai_at'))
            ->when($f['pic'] === 'saya', fn ($q) => $q->where('pic_id', $user->id))
            ->when(ctype_digit($f['pic']), fn ($q) => $q->where('pic_id', (int) $f['pic']))
            ->when($f['kategori'] !== 'all', fn ($q) => $q->where('kategori', $f['kategori']))
            ->when($f['q'] !== '', fn ($q) => $q->where(fn ($w) => $w->where('judul', 'like', "%{$f['q']}%")->orWhere('deskripsi', 'like', "%{$f['q']}%")
                ->orWhereHas('sub', fn ($s) => $s->where('judul', 'like', "%{$f['q']}%"))))
            ->orderByRaw('CASE WHEN selesai_at IS NULL THEN 0 ELSE 1 END')->orderBy('tenggat')->orderBy('mulai')->get();

        if ($f['tampilan'] !== 'papan' && $f['status'] === 'terlambat') {
            $list = $list->filter(fn (Tugas $t) => ! $t->selesai() && $t->sisaHari() < 0)->values();
        }

        $semua = Tugas::query()->with('sub')->get();

        return view('tugas.index', $this->formData() + [
            'filter' => $f,
            'list' => $list,
            'pengingat' => Tugas::pengingat(),
            'ringkas' => [
                'aktif' => $semua->whereNull('selesai_at')->count(),
                'terlambat' => $semua->filter(fn ($t) => ! $t->selesai() && $t->sisaHari() < 0)->count(),
                'selesai' => $semua->whereNotNull('selesai_at')->count(),
                'progres' => $semua->whereNull('selesai_at')->isEmpty() ? 100 : (int) round($semua->whereNull('selesai_at')->avg(fn ($t) => $t->progres())),
            ],
            'papan' => $f['tampilan'] === 'papan'
                ? collect(Tugas::KOLOM_PAPAN)->map(fn ($l, $k) => $list->filter(fn (Tugas $t) => $t->kolomPapan() === $k)
                    ->sortBy(fn (Tugas $t) => [$t->urut ?: PHP_INT_MAX, $t->tenggat->timestamp])->values())
                : null,
            'gantt' => $f['tampilan'] === 'gantt' ? $this->gantt($list, $f['skala']) : null,
            'kalender' => $f['tampilan'] === 'kalender' ? $this->kalender($list, $f['bulan'], $f['mode']) : null,
        ]);
    }

    public function create(Request $request): View
    {
        // dari kalender: ?tanggal=Y-m-d → tugas satu hari di tanggal itu
        $tgl = rescue(fn () => Carbon::createFromFormat('!Y-m-d', (string) $request->query('tanggal')), null, false);

        return view('tugas.create', $this->formData() + ['t' => new Tugas([
            'mulai' => $tgl ?? today(), 'tenggat' => $tgl ?? today()->addDays(7), 'prioritas' => 'Sedang', 'ingatkan_hari' => 3,
            'pic_id' => $request->user()->id, 'penugasan_id' => $request->query('penugasan'),
        ])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $t = DB::transaction(function () use ($data, $request) {
            $t = Tugas::create(collect($data)->except('sub')->all() + ['created_by' => $request->user()->id]);
            foreach (array_values(array_filter($data['sub'] ?? [], fn ($s) => filled($s['judul'] ?? null))) as $i => $s) {
                $t->sub()->create(['judul' => $s['judul'], 'tenggat' => $s['tenggat'] ?? null, 'urut' => $i + 1]);
            }

            return $t;
        });

        return redirect()->route('tugas.show', $t)->with('success', 'Tugas "'.$t->judul.'" ditambahkan.');
    }

    public function show(Tugas $tugas): View
    {
        $tugas->load(['sub.oleh', 'dokumen.pembuat', 'pic', 'penugasan', 'updates.user']);

        return view('tugas.show', ['t' => $tugas]);
    }

    public function edit(Tugas $tugas): View
    {
        return view('tugas.edit', $this->formData() + ['t' => $tugas]);
    }

    /** Dari halaman Ubah atau jendela "Ubah" di daftar (dari=daftar → kembali ke daftar). */
    public function update(Request $request, Tugas $tugas): RedirectResponse
    {
        $v = Validator::make($request->all(), $this->aturan(), $this->pesan(), $this->atribut());
        if ($v->fails()) {
            // jendela di daftar tidak bisa menampilkan error per isian → tampilkan di halaman Ubah
            return redirect()->route('tugas.edit', $tugas)->withErrors($v)->withInput();
        }
        $tugas->update(collect($v->validated())->except('sub')->all());

        $pesan = 'Tugas "'.$tugas->judul.'" diperbarui.';

        return $request->input('dari') === 'daftar' ? back()->with('success', $pesan) : redirect()->route('tugas.show', $tugas)->with('success', $pesan);
    }

    public function destroy(Tugas $tugas): RedirectResponse
    {
        $judul = $tugas->judul;
        $tugas->delete();

        return redirect()->route('tugas.index')->with('success', 'Tugas "'.$judul.'" dihapus.');
    }

    /** Tandai selesai / buka lagi. Tugas dengan sub-tugas: semua sub-tugas ikut dicentang / dibuka. */
    public function selesai(Request $request, Tugas $tugas): RedirectResponse
    {
        $jadiSelesai = ! $tugas->selesai();
        DB::transaction(function () use ($tugas, $jadiSelesai, $request) {
            if ($jadiSelesai) {
                $tugas->sub()->whereNull('selesai_at')->update(['selesai_at' => now(), 'selesai_oleh' => $request->user()->id]);
            } else {
                $tugas->sub()->update(['selesai_at' => null, 'selesai_oleh' => null]);
            }
            $tugas->update(['selesai_at' => $jadiSelesai ? now() : null]
                + ($tugas->progres_manual >= 100 && ! $jadiSelesai ? ['progres_manual' => 90] : []));
            $tugas->catatUpdate($request->user()->id, $jadiSelesai ? 'Ditandai selesai.' : 'Dibuka kembali.');
        });

        return back()->with('success', $jadiSelesai ? 'Tugas ditandai selesai.' : 'Tugas dibuka kembali.');
    }

    // ---------- Gantt ----------

    /**
     * Data Gantt: rentang tanggal, lebar per hari, kolom hari/bulan, dan posisi tiap batang (px dari kiri).
     */
    private function gantt(Collection $list, string $skala): array
    {
        $px = $skala === 'minggu' ? 9 : 30;
        if ($list->isEmpty()) {
            return ['awal' => today(), 'hari' => 0, 'px' => $px, 'bulan' => [], 'tanggal' => [], 'hariIni' => null];
        }

        $awal = $list->min('mulai')->copy()->min(today())->startOfDay();
        $akhir = $list->max(fn ($t) => $t->sub->max('tenggat')?->max($t->tenggat) ?? $t->tenggat)->copy()->max(today())->endOfWeek()->startOfDay();
        $hari = (int) $awal->diffInDays($akhir) + 1;

        $bulan = [];
        $tanggal = [];
        for ($d = $awal->copy(); $d->lte($akhir); $d->addDay()) {
            $i = (int) $awal->diffInDays($d);
            $kunci = $d->format('Y-m');
            $bulan[$kunci] ??= ['label' => Fmt::BULAN[$d->month - 1].' '.$d->year, 'mulai' => $i, 'hari' => 0];
            $bulan[$kunci]['hari']++;
            $tanggal[] = ['d' => $d->day, 'libur' => $d->isWeekend(), 'senin' => $d->isMonday(), 'hariIni' => $d->isToday()];
        }

        return [
            'awal' => $awal, 'hari' => $hari, 'px' => $px, 'bulan' => array_values($bulan), 'tanggal' => $tanggal,
            'hariIni' => (int) $awal->diffInDays(today()),
            'x' => fn (Carbon $d) => (int) $awal->diffInDays($d) * $px,
        ];
    }

    // ---------- Kalender ----------

    /**
     * Data kalender (Senin–Minggu). mode=bulan: semua minggu di bulan itu; mode=minggu: satu minggu.
     * Tiap hari berisi daftar tugas yang sedang berjalan di hari itu (mulai ≤ hari ≤ tenggat) — tugas ditulis ulang
     * di setiap harinya, tidak digambar sebagai batang panjang. Sabtu/Minggu hanya diisi bila hari itu tanggal mulai /
     * tenggat tugas. Ditambah sub-tugas yang bertenggat di hari itu.
     */
    private function kalender(Collection $list, string $bulan, string $mode): array
    {
        $mode = $mode === 'minggu' ? 'minggu' : 'bulan';
        $acuan = rescue(fn () => Carbon::createFromFormat('!Y-m-d', strlen($bulan) === 7 ? $bulan.'-01' : $bulan), null, false) ?? today();
        if ($mode === 'bulan' && strlen($bulan) !== 7 && $acuan->isSameMonth(today())) {
            $acuan = today();
        }

        [$awal, $akhir] = $mode === 'minggu'
            ? [$acuan->copy()->startOfWeek(), $acuan->copy()->endOfWeek()->startOfDay()]
            : [$acuan->copy()->startOfMonth()->startOfWeek(), $acuan->copy()->endOfMonth()->endOfWeek()->startOfDay()];

        // urutan dalam satu hari: belum selesai dulu, tenggat terdekat, lalu judul
        $urut = $list->sortBy(fn (Tugas $t) => [$t->selesai() ? 1 : 0, $t->tenggat->timestamp, $t->judul])->values();

        $minggu = [];
        for ($ws = $awal->copy(); $ws->lte($akhir); $ws->addWeek()) {
            $hari = [];
            for ($i = 0; $i < 7; $i++) {
                $d = $ws->copy()->addDays($i);
                $tugas = $urut->filter(fn (Tugas $t) => $d->between($t->mulai, $t->tenggat)
                    && (! $d->isWeekend() || $d->isSameDay($t->mulai) || $d->isSameDay($t->tenggat)))
                    ->map(fn (Tugas $t) => ['t' => $t, 'mulai' => $d->isSameDay($t->mulai), 'tenggat' => $d->isSameDay($t->tenggat),
                        'ke' => (int) $t->mulai->diffInDays($d) + 1, 'dari' => (int) $t->mulai->diffInDays($t->tenggat) + 1])
                    ->values()->all();
                $sub = [];
                foreach ($urut as $t) {
                    foreach ($t->sub as $s) {
                        if ($s->tenggat && $s->tenggat->isSameDay($d)) {
                            $sub[] = ['s' => $s, 't' => $t];
                        }
                    }
                }
                $hari[] = ['tgl' => $d, 'luar' => $mode === 'bulan' && ! $d->isSameMonth($acuan), 'libur' => $d->isWeekend(),
                    'hariIni' => $d->isToday(), 'tugas' => $tugas, 'sub' => $sub];
            }
            $minggu[] = ['hari' => $hari];
        }

        $label = $mode === 'minggu'
            ? Fmt::tgl($awal).' – '.Fmt::tgl($akhir)
            : Fmt::BULAN[$acuan->month - 1].' '.$acuan->year;

        return [
            'mode' => $mode, 'label' => $label, 'minggu' => $minggu,
            'sebelum' => $mode === 'minggu' ? $awal->copy()->subWeek()->format('Y-m-d') : $acuan->copy()->subMonthNoOverflow()->format('Y-m'),
            'sesudah' => $mode === 'minggu' ? $awal->copy()->addWeek()->format('Y-m-d') : $acuan->copy()->addMonthNoOverflow()->format('Y-m'),
            'acuan' => $acuan->format('Y-m-d'),
        ];
    }

    // ---------- bantu ----------

    private function validasi(Request $request): array
    {
        return $request->validate($this->aturan(), $this->pesan(), $this->atribut());
    }

    private function aturan(): array
    {
        return [
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'kategori' => ['nullable', Rule::in(config('spi.tugas_kategori'))],
            'prioritas' => ['required', Rule::in(array_keys(config('spi.tugas_prioritas')))],
            'pic_id' => ['nullable', 'exists:users,id'],
            'penugasan_id' => ['nullable', 'exists:spi_penugasan,id'],
            'mulai' => ['required', 'date'],
            'tenggat' => ['required', 'date', 'after_or_equal:mulai'],
            'ingatkan_hari' => ['required', 'integer', 'min:0', 'max:60'],
            'sub' => ['nullable', 'array', 'max:100'],
            'sub.*.judul' => ['nullable', 'string', 'max:255'],
            'sub.*.tenggat' => ['nullable', 'date'],
        ];
    }

    private function pesan(): array
    {
        return ['tenggat.after_or_equal' => 'Tenggat tidak boleh sebelum tanggal mulai.'];
    }

    private function atribut(): array
    {
        return ['ingatkan_hari' => 'pengingat', 'pic_id' => 'PIC'];
    }

    private function formData(): array
    {
        return [
            'pics' => $this->pics(),
            'penugasan' => Penugasan::query()->tahunIni()->orderBy('st_no')->get(['id', 'kode', 'judul', 'st_no']),
        ];
    }

    /** PIC tugas = akun tim SPI. */
    private function pics(): Collection
    {
        return User::query()->where('role', 'SPI')->orderBy('name')->pluck('name', 'id');
    }
}
