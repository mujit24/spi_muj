{{-- Satu baris prosedur audit. $i = indeks (atau "__I__" untuk template JS) --}}
<div data-prosedur class="bg-surface-container-lowest rounded-2xl p-3 border border-surface-container-high">
    <div class="flex items-center justify-between mb-2">
        <span class="text-label-sm uppercase font-bold" data-prosedur-label>1.{{ is_int($i) ? $i + 1 : '' }} · Reff KKP {{ is_int($i) ? $i + 1 : '' }}</span>
        <div class="flex gap-1">
            <button type="button" data-prosedur-up class="p-1 rounded-full hover:bg-surface-container" title="Naikkan"><x-icon name="arrow_upward" class="text-[16px]" /></button>
            <button type="button" data-prosedur-del class="p-1 rounded-full hover:bg-error-container text-error" title="Hapus"><x-icon name="delete" class="text-[16px]" /></button>
        </div>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
        <input class="fld" data-n="judul" name="prosedur[{{ $i }}][judul]" placeholder="Judul prosedur" value="{{ $x['judul'] }}">
        <input class="fld" data-n="uraian" name="prosedur[{{ $i }}][uraian]" placeholder="Uraian singkat" value="{{ $x['uraian'] }}">
        <div class="sm:col-span-2">
            <textarea class="fld !min-h-[70px] !text-[13px]" data-n="langkah" name="prosedur[{{ $i }}][langkah]"
                      placeholder="Langkah pemeriksaan di KKP — satu per baris, format: langkah | dokumen bukti">{{ $x['langkah'] }}</textarea>
        </div>
    </div>
</div>
