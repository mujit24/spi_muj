{{--
    Auditee mengisi kolom tindak lanjut (sesuai sheet):
    Tanggapan Auditee · Rencana Aksi · Waktu Pelaksanaan · Realisasi Auditee · Bukti/Link Realisasi · Waktu Realisasi
--}}
@php $tgl = fn ($d) => $d?->toDateString(); @endphp

<form action="{{ route('tindak-lanjut.tanggapan', $r) }}" method="POST"
      class="rounded-2xl border-2 border-dashed border-primary p-space-md mb-space-md space-y-space-md">
    @csrf @method('PUT')
    <div class="flex items-center justify-between">
        <div class="text-title-sm">Isi tindak lanjut auditee</div>
        @if ($r->status === 'BS')
            <span class="text-label-sm text-error font-bold">SPI: Belum Sesuai — mohon dilengkapi</span>
        @elseif ($r->status === 'APRV')
            <span class="text-label-sm font-bold">Menunggu approval Admin unit</span>
        @endif
    </div>

    <x-field label="Tanggapan Auditee" name="tanggapan" type="textarea" :value="$r->tanggapan" required />
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-space-md">
        <x-field wrap="sm:col-span-2" label="Rencana Aksi" name="rencana_aksi" type="textarea" :value="$r->rencana_aksi" required />
        <x-field label="Waktu Pelaksanaan" name="waktu_pelaksanaan" :value="$r->waktu_pelaksanaan" required
                 placeholder="mis. November 2026 / TW 4 2026" help="Target penyelesaian. Contoh: Oktober 2026, November-Desember 2026, TW 4 2026." />
    </div>

    <div class="border-t border-surface-container-high pt-space-md">
        <div class="text-label-sm uppercase text-on-surface-variant mb-2">Realisasi — diisi saat tindak lanjut sudah dilaksanakan</div>
        <x-field label="Realisasi Auditee" name="realisasi" type="textarea" :value="$r->realisasi" placeholder="Uraikan apa yang sudah dilaksanakan" />
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-space-md mt-space-md">
            <x-field wrap="sm:col-span-2" label="Bukti / Link Realisasi" name="bukti_link" type="textarea" class="!min-h-[60px]" :value="$r->bukti_link"
                     placeholder="https://drive.google.com/… (boleh lebih dari satu, pisahkan baris)" />
            <x-field label="Waktu Realisasi" name="waktu_realisasi" type="date" :value="$tgl($r->waktu_realisasi)" :max="today()->toDateString()" />
        </div>
    </div>

    <div class="flex flex-wrap justify-end gap-2">
        <x-button type="submit" name="aksi" value="simpan" variant="secondary" icon="save">Simpan</x-button>
        @php $keAdmin = auth()->user()->peran_unit !== 'ADMIN' && \App\Models\User::adaAdminAktif($r->unit_code); @endphp
        <x-button type="submit" name="aksi" value="ajukan" icon="send" :data-confirm="$keAdmin ? 'Ajukan tindak lanjut ini ke Admin unit untuk approval? Setelah disetujui Admin, tindak lanjut diteruskan ke SPI untuk verifikasi.' : 'Ajukan tindak lanjut ini untuk diverifikasi SPI? Setelah diajukan, SPI akan memeriksa realisasi & buktinya.'">{{ $keAdmin ? 'Simpan & ajukan ke Admin' : 'Simpan & ajukan verifikasi' }}</x-button>
    </div>
</form>
