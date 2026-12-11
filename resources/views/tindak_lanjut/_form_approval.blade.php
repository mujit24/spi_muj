{{-- Admin unit: setujui isian User (diteruskan ke SPI) atau kembalikan dengan catatan. TindakLanjutProsesController::approval --}}
<form action="{{ route('tindak-lanjut.approval', $r) }}" method="POST"
      class="rounded-2xl border-2 border-dashed border-primary p-space-md mb-space-md space-y-space-md">
    @csrf
    <div>
        <div class="text-title-sm">Approval Admin {{ $r->unit?->name }}</div>
        <p class="text-body-sm text-on-surface-variant">Periksa tanggapan, realisasi, dan bukti di atas. Bila sudah benar, setujui agar diteruskan ke SPI untuk verifikasi.</p>
    </div>
    <x-field label="Catatan untuk User (wajib bila dikembalikan)" name="catatan_admin" type="textarea" class="!min-h-[70px]" placeholder="mis. Lampirkan bukti SK/notulen pada link realisasi" />
    <div class="flex flex-wrap justify-end gap-2">
        <x-button type="submit" name="aksi" value="kembalikan" variant="secondary" icon="undo">Kembalikan ke User</x-button>
        <x-button type="submit" name="aksi" value="setujui" icon="send" data-confirm="Setujui dan teruskan tindak lanjut ini ke SPI untuk verifikasi?">Setujui &amp; teruskan ke SPI</x-button>
    </div>
</form>
