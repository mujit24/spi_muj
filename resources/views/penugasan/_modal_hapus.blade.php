{{-- Konfirmasi hapus penugasan --}}
<x-modal id="modalHapus" size="sm" icon="delete" title="Hapus penugasan?" :subtitle="$p->kode">
    <p class="text-body-sm text-on-surface-variant">
        Penugasan <b class="text-on-surface">{{ $p->judul }}</b> beserta prosedur PKA,
        <b class="text-on-surface">{{ $p->rekomendasi->count() }} rekomendasi</b> dan riwayat tindak lanjutnya akan dihapus permanen.
    </p>
    <x-slot:footer>
        <x-button variant="ghost" data-modal-close>Batal</x-button>
        <form action="{{ route('penugasan.destroy', $p) }}" method="POST">
            @csrf @method('DELETE')
            <x-button type="submit" variant="danger" icon="delete">Ya, hapus</x-button>
        </form>
    </x-slot:footer>
</x-modal>
