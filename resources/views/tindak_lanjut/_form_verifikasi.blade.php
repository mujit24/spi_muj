{{-- SPI: Catatan SPI + Verifikasi SPI --}}
<form action="{{ route('tindak-lanjut.verifikasi', $r) }}" method="POST" class="rounded-2xl border-2 border-dashed border-tertiary p-space-md mb-space-md">
    @csrf
    <div class="text-title-sm mb-2">Verifikasi SPI</div>
    <x-field label="Catatan SPI" name="catatan_spi" type="textarea" :value="$r->catatan_spi" placeholder="Wajib diisi bila Belum Sesuai" />
    <div class="flex flex-wrap gap-2 mt-3">
        <button name="hasil" value="S" class="inline-flex items-center gap-1 px-4 py-2 rounded-full bg-tertiary text-white text-title-sm"><x-icon name="check" class="text-[18px]" /> Sesuai</button>
        <button name="hasil" value="BS" class="px-4 py-2 rounded-full bg-primary-container text-on-primary-fixed text-title-sm">Belum Sesuai</button>
        <button name="hasil" value="TPTD" class="px-4 py-2 rounded-full bg-surface-container-high text-title-sm"
                data-confirm="Tetapkan rekomendasi ini sebagai Tidak Dapat Ditindaklanjuti?">Tidak Dapat Ditindaklanjuti</button>
    </div>
</form>
