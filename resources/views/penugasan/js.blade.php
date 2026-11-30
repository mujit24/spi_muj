{{--
    JavaScript form penugasan (create & edit).
    - Ganti kategori → tampilkan isian khusus yang sesuai
    - Isi otomatis nomor/dasar/maksud Surat Tugas & PKA (logika sama dengan App\Services\Spi\DokumenDefault)
    - Terapkan template bank prosedur, tambah/hapus/naikkan prosedur
--}}
@push('scripts')
@php
    $jsData = [
        'tahun' => config('spi.tahun'),
        'cfg' => $cfg,
        'nomorBerikutnya' => \App\Models\Spi\NomorSpi::berikutnya(),
        'units' => $units->pluck('name', 'code'),
        'kat' => collect(config('spi_kategori'))->map(fn ($k) => ['label' => $k['label'], 'output' => $k['output'], 'rek' => $k['rekomendasi'], 'tpl' => $k['template']]),
        'prog' => config('spi_prosedur'),
        'baru' => ! $penugasan->exists,
    ];
@endphp
<script>
(function () {
    const D = @json($jsData);
    const BULAN = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    const ROMAWI = ['I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'];
    const form = document.getElementById('formPenugasan');
    const el = n => form.elements[n];
    const $$ = s => Array.from(form.querySelectorAll(s));

    // ---------- helper tanggal ----------
    const tgl = s => s ? new Date(s + 'T00:00:00') : new Date();
    const romawi = s => ROMAWI[tgl(s).getMonth()];
    const fmtL = s => { const d = tgl(s); return String(d.getDate()).padStart(2, '0') + ' ' + BULAN[d.getMonth()] + ' ' + d.getFullYear(); };
    const lcFirst = s => s ? s[0].toLowerCase() + s.slice(1) : s;
    function hariKerja(a, b) { let n = 0; const d = tgl(a), e = tgl(b); while (d <= e) { const w = d.getDay(); if (w && w < 6) n++; d.setDate(d.getDate() + 1); } return n; }

    const katNow = () => (form.querySelector('input[name=kat]:checked') || {}).value || 'AO';
    function det() { const o = {}; $$('[data-kat-box="' + katNow() + '"] [name^="det["]').forEach(i => o[i.name.slice(4, -1)] = i.value); return o; }

    // ---------- isian bawaan (sama dengan DokumenDefault.php) ----------
    function stDefault() {
        const k = katNow(), d = det(), c = D.cfg, judul = el('judul').value.trim(), unit = D.units[el('unit').value] || '';
        const mulai = el('mulai').value || new Date().toISOString().slice(0, 10);
        const dasar = k === 'AH' ? `Menindaklanjuti ${d.dasar ? lcFirst(d.dasar) : 'disposisi Direksi'} ${c.perusahaan}${d.noDasar ? ' Nomor: ' + d.noDasar : ''} perihal ${judul}`
            : k === 'KS' ? `Menindaklanjuti permintaan konsultasi dari ${d.pemohon || unit}${d.tglMinta ? ' tanggal ' + fmtL(d.tglMinta) : ''} perihal ${judul}`
            : `Berdasarkan Program Kerja Audit Tahunan (PKAT) Satuan Pengawas Internal ${c.perusahaan} Tahun ${D.tahun}`;
        return {
            st_no: String(D.nomorBerikutnya).padStart(3, '0') + '/ST/SPI/MUJ/' + romawi(mulai) + '/' + D.tahun,
            st_tgl: mulai, st_dasar: dasar,
            st_maksud: k === 'KS' ? `konsultasi/pemberian saran atas ${lcFirst(judul)} pada ${unit}` : `${lcFirst(judul)} pada ${unit}`,
            st_hari: String(hariKerja(mulai, el('selesai').value || mulai)),
        };
    }
    function pkaDefault() {
        const T = D.prog[el('pka_tpl').value] || D.prog[D.kat[katNow()].tpl], kode = el('unit').value, mulai = el('mulai').value;
        return {
            pka_no: String(D.nomorBerikutnya + 1).padStart(3, '0') + '/PKA/SPI/MUJ/' + romawi(mulai) + '/' + D.tahun,
            pka_tgl: mulai, pka_lingkup: el('judul').value.trim(), pka_tujuan: T.tujuan,
            pka_kriteria: T.kriteria.map(k => k.replace('{AUD}', kode)).join('\n'),
        };
    }

    // nilai otomatis hanya menimpa kolom yang kosong atau masih berisi nilai otomatis sebelumnya
    const LAST = {};
    function autoFill(force) {
        if (!el('judul').value.trim() && !force) { el('st_hari').value = hariKerja(el('mulai').value, el('selesai').value); return; }
        const v = Object.assign(stDefault(), pkaDefault());
        Object.entries(v).forEach(([n, val]) => { const f = el(n); if (force || !f.value || f.value === LAST[n]) { f.value = val; LAST[n] = val; } });
    }
    // di form baru, nilai awal dari server dianggap "otomatis" sehingga ikut diperbarui
    if (D.baru) ['st_no','st_tgl','st_dasar','st_maksud','st_hari','pka_no','pka_tgl','pka_lingkup','pka_tujuan','pka_kriteria'].forEach(n => LAST[n] = el(n).value);

    ['judul', 'unit', 'mulai', 'selesai'].forEach(n => el(n).addEventListener('change', () => autoFill(false)));
    $$('[data-kat-box]').forEach(b => b.addEventListener('change', () => autoFill(false)));
    document.getElementById('autoFill').addEventListener('click', () => { autoFill(true); toast('Surat tugas & PKA diisi ulang dari data penugasan'); });

    // ---------- prosedur ----------
    const list = document.getElementById('prosedurList');
    const tplRow = document.getElementById('prosedurTemplate').innerHTML;
    let touched = !D.baru;

    function renumber() {
        Array.from(list.children).forEach((row, i) => {
            row.querySelector('[data-prosedur-label]').textContent = `1.${i + 1} · Reff KKP ${i + 1}`;
            row.querySelectorAll('[data-n]').forEach(inp => inp.name = `prosedur[${i}][${inp.dataset.n}]`);
            row.querySelector('[data-prosedur-up]').classList.toggle('invisible', i === 0);
        });
    }
    function addRow(x) {
        const wrap = document.createElement('div');
        wrap.innerHTML = tplRow.replaceAll('__I__', list.children.length).trim();
        const row = wrap.firstElementChild;
        if (x) {
            row.querySelector('[data-n=judul]').value = x.judul;
            row.querySelector('[data-n=uraian]').value = x.uraian;
            row.querySelector('[data-n=langkah]').value = (x.langkah || []).map(l => l.t + (l.d ? ' | ' + l.d : '')).join('\n');
        }
        list.appendChild(row);
    }
    function applyTemplate(key) {
        const T = D.prog[key];
        list.innerHTML = '';
        T.prosedur.forEach(addRow);
        renumber();
        el('pka_tujuan').value = T.tujuan;
        el('pka_kriteria').value = T.kriteria.map(k => k.replace('{AUD}', el('unit').value)).join('\n');
        LAST.pka_tujuan = el('pka_tujuan').value; LAST.pka_kriteria = el('pka_kriteria').value;
        touched = false;
    }

    list.addEventListener('click', e => {
        const row = e.target.closest('[data-prosedur]');
        if (!row) return;
        if (e.target.closest('[data-prosedur-del]')) { row.remove(); touched = true; renumber(); }
        if (e.target.closest('[data-prosedur-up]') && row.previousElementSibling) { list.insertBefore(row, row.previousElementSibling); touched = true; renumber(); }
    });
    list.addEventListener('input', () => touched = true);
    document.getElementById('prosedurAdd').addEventListener('click', () => { addRow(); touched = true; renumber(); list.lastElementChild.querySelector('input').focus(); });
    document.getElementById('tplApply').addEventListener('click', () => {
        if (touched && !confirm('Prosedur yang sudah diisi akan diganti template. Lanjutkan?')) return;
        applyTemplate(el('pka_tpl').value);
        toast('Template diterapkan: ' + D.prog[el('pka_tpl').value].nama);
    });
    renumber();

    // ---------- ganti kategori ----------
    $$('input[name=kat]').forEach(r => r.addEventListener('change', () => {
        const k = r.value, K = D.kat[k];
        $$('[data-kat-card]').forEach(l => {
            const on = l.querySelector('input').checked;
            l.classList.toggle('bg-inverse-surface', on); l.classList.toggle('text-inverse-on-surface', on);
            l.classList.toggle('bg-surface-container-low', !on); l.classList.toggle('hover:bg-surface-container', !on);
        });
        $$('[data-kat-box]').forEach(b => {
            const on = b.dataset.katBox === k;
            b.classList.toggle('hidden', !on);
            b.querySelectorAll('input,select,textarea').forEach(i => i.disabled = !on);
        });
        form.querySelector('[data-out]').textContent = K.output;
        form.querySelector('[data-rek]').textContent = K.rek ? '· menghasilkan temuan & rekomendasi yang dipantau tindak lanjutnya' : '· tidak menghasilkan temuan; dicatat sebagai saran/memo';
        document.getElementById('specLbl').textContent = '3 · Isian khusus — ' + K.label;
        if (k === 'AH') el('sumber').value = 'Non-PKAT';
        if (!touched) { el('pka_tpl').value = K.tpl; applyTemplate(K.tpl); }
        autoFill(false);
    }));

    form.addEventListener('submit', () => renumber());
})();
</script>
@endpush
