{{-- JavaScript form tugas: tambah/hapus baris sub-tugas. --}}
@push('scripts')
<script>
(function () {
    const list = document.getElementById('sub-list'), tpl = document.getElementById('sub-template');
    if (!list || !tpl) return;
    let n = list.querySelectorAll('[data-sub-baris]').length + 100;

    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-tambah-sub]')) {
            const div = document.createElement('div');
            div.innerHTML = tpl.innerHTML.replaceAll('__i__', n++);
            const baris = div.firstElementChild;
            list.appendChild(baris);
            baris.querySelector('input').focus();
        }
        const hapus = e.target.closest('[data-hapus-sub]');
        if (hapus) {
            if (list.querySelectorAll('[data-sub-baris]').length > 1) hapus.closest('[data-sub-baris]').remove();
            else hapus.closest('[data-sub-baris]').querySelectorAll('input').forEach(i => (i.value = ''));
        }
    });

    // Enter di isian sub-tugas = tambah baris baru (bukan kirim form)
    list.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && e.target.matches('input[name$="[judul]"]')) {
            e.preventDefault();
            document.querySelector('[data-tambah-sub]').click();
        }
    });
})();
</script>
@endpush
