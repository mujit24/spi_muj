{{--
    Template laporan bulanan pelaksanaan RKAT: pratinjau (isi sama dengan PDF) + narasi yang bisa diubah (SPI).
    Narasi kosong → teks otomatis dari data realisasi. Data: RkatRekap::buat() + $teks + $cfg (RkatLaporanController::data).
--}}
<div class="grid grid-cols-1 2xl:grid-cols-[minmax(0,1fr)_360px] gap-space-md items-start">
    <x-card padding="md" class="overflow-x-auto">
        <div class="lap-layar">
            @include('dokumen._rkat_laporan_isi')
        </div>
    </x-card>

    <div class="2xl:sticky 2xl:top-4 grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_320px] 2xl:grid-cols-1 gap-space-md items-start">
        @if ($spi)
            <x-card padding="md" title="Narasi laporan" subtitle="Kosongkan untuk memakai teks otomatis dari data realisasi">
                <form method="POST" action="{{ route('rkat.laporan.simpan') }}" class="space-y-3">
                    @csrf
                    @foreach (['tahun', 'bulan', 'entitas'] as $h)<input type="hidden" name="{{ $h }}" value="{{ $f[$h] }}">@endforeach
                    <x-field label="I. Pendahuluan" name="pengantar" type="textarea" rows="5" :value="$narasi->pengantar" :placeholder="$teks['pengantar']" />
                    <x-field label="V. Kendala dan permasalahan" name="kendala" type="textarea" rows="4" :value="$narasi->kendala" :placeholder="$teks['kendala']" />
                    <x-field label="VI. Rencana bulan berikutnya" name="rencana" type="textarea" rows="4" :value="$narasi->rencana" :placeholder="$teks['rencana']" />
                    <div class="grid grid-cols-1 gap-3">
                        <x-field label="Penandatangan" name="ttd_nama" :value="$narasi->ttd_nama" :placeholder="$teks['ttd_nama'] ?: 'Nama Kepala SPI '.$labelEntitas" />
                        <x-field label="Jabatan" name="ttd_jabatan" :value="$narasi->ttd_jabatan" :placeholder="$teks['ttd_jabatan']" />
                    </div>
                    <x-button type="submit" icon="save" class="w-full">Simpan narasi</x-button>
                </form>
            </x-card>
        @endif
        <x-card padding="md">
            <p class="text-body-sm text-on-surface-variant mb-3">Laporan dihitung dari isian <a href="{{ $q([], 'rkat.realisasi') }}" class="underline font-semibold">Realisasi</a> s.d. {{ $periode }}. Ganti entitas di atas untuk laporan MUJ Holding, MUJI, ENM, atau gabungan MUJ Group.</p>
            <div class="grid grid-cols-2 gap-2">
                <x-button variant="secondary" icon="picture_as_pdf" :href="route('rkat.laporan.unduh', ['format' => 'pdf'] + $qs)">PDF</x-button>
                <x-button variant="secondary" icon="table_view" :href="route('rkat.laporan.unduh', ['format' => 'xlsx'] + $qs)">Excel</x-button>
            </div>
        </x-card>
    </div>
</div>


<style>
  .lap-layar { font-family: "Times New Roman", Times, serif; font-size: 14px; line-height: 1.45; color: #1d1b16; max-width: 1100px; margin: 0 auto; }
  .lap-layar .lap-kop { text-align: center; border-bottom: 2px solid #1d1b16; padding-bottom: 10px; margin-bottom: 12px; position: relative; }
  .lap-layar .lap-logo { position: absolute; left: 0; top: 0; width: 120px; }
  .lap-layar .lap-judul { font-size: 18px; font-weight: 700; line-height: 1.3; }
  .lap-layar .lap-sub { color: #4e4635; margin-top: 2px; }
  .lap-layar h2 { font-size: 15px; font-weight: 700; margin: 18px 0 6px; }
  .lap-layar .lap-p { text-align: justify; }
  .lap-layar .lap-t { width: 100%; border-collapse: collapse; font-size: 13px; }
  .lap-layar .lap-t th, .lap-layar .lap-t td { border: 1px solid #7f7667; padding: 4px 6px; vertical-align: top; }
  .lap-layar .lap-t thead th { background: #ede8db; text-align: center; vertical-align: middle; }
  .lap-layar .lap-t tr.lap-tot td { background: #f6f1e5; font-weight: 700; }
  .lap-layar .c { text-align: center; } .lap-layar .r { text-align: right; }
  .lap-layar .lap-k { color: #6b6457; font-size: 12px; }
  .lap-layar a.lap-k { text-decoration: underline; }
  .lap-layar .lap-merah { color: #ba1a1a; }
  .lap-layar .lap-ol { list-style: decimal; margin: 0 0 6px 22px; }
  .lap-layar .lap-ttd { width: 100%; margin-top: 22px; }
  .lap-layar .lap-ttd td { width: 50%; text-align: center; vertical-align: top; }
</style>

