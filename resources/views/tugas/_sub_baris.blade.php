{{-- Satu baris isian sub-tugas di form buat tugas. Variabel: $i (indeks / "__i__" untuk template), $s --}}
<div class="flex gap-2 items-start" data-sub-baris>
    <x-icon name="drag_indicator" class="text-on-surface-variant mt-2.5" />
    <input name="sub[{{ $i }}][judul]" value="{{ $s['judul'] ?? '' }}" class="fld flex-1" placeholder="mis. Reviu Komite">
    <input type="date" name="sub[{{ $i }}][tenggat]" value="{{ $s['tenggat'] ?? '' }}" class="fld !w-44" data-tip="Tenggat sub-tugas (opsional)">
    <button type="button" data-hapus-sub class="p-2 rounded-full hover:bg-error-container text-on-surface-variant hover:text-error" aria-label="Hapus baris"><x-icon name="close" /></button>
</div>
