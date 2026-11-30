{{--
    Tombol "Lihat" laporan — membuka link (Google Drive) di tab browser baru.
    @include('laporan._tombol_lihat', ['l' => $laporan, 'kecil' => true])
--}}
@if ($l->urlLihat())
    <x-button :size="! empty($kecil) ? 'sm' : 'md'" variant="success" :icon="$l->linkDrive() ? 'description' : 'open_in_new'"
              :href="$l->urlLihat()" target="_blank" rel="noopener" :data-tip="'Buka '.$l->nomor.' di tab baru'">Lihat</x-button>
@elseif (! empty($kecil))
    <span class="text-label-sm text-on-surface-variant" data-tip="Link laporan belum diisi">–</span>
@endif
