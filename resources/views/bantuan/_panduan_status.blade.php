{{-- Tabel arti status tindak lanjut (PDF panduan). Variabel: $status (config spi.status_tl) --}}
@php
    $arti = [
        'BTL' => 'Belum ada isian yang diajukan auditee.',
        'APRV' => 'Diajukan User, menunggu persetujuan Admin unit.',
        'VERIF' => 'Disetujui Admin / diajukan, sedang diperiksa SPI.',
        'BS' => 'SPI menilai belum memadai. Baca Catatan SPI, lengkapi, lalu ajukan lagi.',
        'S' => 'Tindak lanjut selesai dan diterima SPI.',
        'TPTD' => 'Rekomendasi tidak dapat dilaksanakan dengan alasan yang dapat diterima SPI. Tidak dihitung dalam persentase penyelesaian.',
    ];
@endphp
<h3>Arti status</h3>
<table class="t">
    <tr><th style="width:34%;">Status</th><th>Artinya</th></tr>
    @foreach ($arti as $k => $a)
        <tr><td><span class="dot" style="background: {{ $status[$k]['hex'] ?? '#999' }};"></span>{{ $status[$k]['l'] ?? $k }}</td><td>{{ $a }}</td></tr>
    @endforeach
</table>
<p class="muted">Persentase penyelesaian = jumlah Sesuai ÷ (seluruh rekomendasi − Tidak Dapat Ditindaklanjuti).</p>
