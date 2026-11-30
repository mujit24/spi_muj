{{-- Kop, penandatangan & penomoran (dipakai di Surat Tugas, PKA, KKP) --}}
@php $rom = \App\Services\Spi\Fmt::romawi(now()); $th = config('spi.tahun'); @endphp

<form action="{{ route('pengaturan.update') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
    @csrf @method('PUT')
    <x-field wrap="sm:col-span-2" label="Nama perusahaan" name="perusahaan" :value="$cfg['perusahaan']" required />
    <x-field label="Kota penerbitan" name="kota" :value="$cfg['kota']" required />
    <x-field label="Nama penandatangan" name="ttdNama" :value="$cfg['ttdNama']" required />
    <x-field wrap="sm:col-span-2" label="Jabatan penandatangan" name="ttdJabatan" :value="$cfg['ttdJabatan']" required />
    @php $berikut = \App\Models\Spi\NomorSpi::berikutnya(); @endphp
    <div class="sm:col-span-2 rounded-2xl bg-surface-container-low p-3 text-body-sm">
        <b>Penomoran</b> mengikuti <a href="{{ route('nomor.index') }}" class="text-primary underline">Register Nomor SPI</a> (satu urutan untuk semua surat).
        Nomor terakhir: <b>{{ sprintf('%03d', $berikut - 1) }}</b> · berikutnya: <b>{{ sprintf('%03d', $berikut) }}/ST/SPI/MUJ/{{ $rom }}/{{ $th }}</b>, PKA <b>{{ sprintf('%03d', $berikut + 1) }}</b>.
    </div>
    <div class="sm:col-span-2"><x-button type="submit" variant="accent">Simpan pengaturan</x-button></div>
</form>
