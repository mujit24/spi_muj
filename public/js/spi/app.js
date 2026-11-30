/*
 * Portal SPI — perilaku umum untuk semua halaman.
 * JS khusus modul ada di resources/views/<modul>/js.blade.php (di-@push ke 'scripts').
 *
 *  data-modal-open="id"   buka <x-modal id="id">
 *  data-modal-close       tutup modal terdekat (juga klik latar & tombol Esc)
 *  data-confirm="Pesan"   minta konfirmasi sebelum submit form / klik link
 *  data-tip="Teks"        tooltip saat hover
 *  data-dismiss           tutup <x-alert>
 *  data-href="url"        baris tabel yang bisa diklik
 *  data-autosubmit        <select>/<input> yang langsung mengirim form-nya saat berubah
 */
(function () {
  'use strict';

  const $$ = (s, r) => Array.from((r || document).querySelectorAll(s));

  // ---------- modal ----------
  window.openModal = function (id) {
    const m = document.getElementById(id);
    if (m) { m.classList.remove('hidden'); document.body.style.overflow = 'hidden'; }
  };
  window.closeModal = function (el) {
    const m = typeof el === 'string' ? document.getElementById(el) : el;
    if (m) { m.classList.add('hidden'); }
    if (!$$('[data-modal]:not(.hidden)').length) document.body.style.overflow = '';
  };

  document.addEventListener('click', function (e) {
    const open = e.target.closest('[data-modal-open]');
    if (open) { e.preventDefault(); window.openModal(open.dataset.modalOpen); return; }

    const close = e.target.closest('[data-modal-close]');
    if (close) { window.closeModal(close.closest('[data-modal]')); return; }

    if (e.target.matches('[data-modal]')) { window.closeModal(e.target); return; }

    const dismiss = e.target.closest('[data-dismiss]');
    if (dismiss) { dismiss.closest('[role=alert]').remove(); return; }

    // konfirmasi pada tombol/link
    const c = e.target.closest('a[data-confirm], button[data-confirm]');
    if (c && !confirm(c.dataset.confirm)) { e.preventDefault(); e.stopPropagation(); return; }

    // baris tabel yang bisa diklik (abaikan klik pada link/tombol di dalamnya)
    const row = e.target.closest('[data-href]');
    if (row && !e.target.closest('a,button,input,select,textarea,label')) { window.location = row.dataset.href; }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') $$('[data-modal]:not(.hidden)').forEach(window.closeModal);
  });

  // konfirmasi pada form (mis. hapus)
  document.addEventListener('submit', function (e) {
    const f = e.target;
    if (f.dataset.confirm && !confirm(f.dataset.confirm)) { e.preventDefault(); return; }
    // cegah kirim dobel
    const btn = e.submitter || f.querySelector('button[type=submit],button:not([type])');
    if (btn && !f.dataset.noLock) { setTimeout(() => { btn.disabled = true; btn.dataset.label = btn.innerHTML; btn.innerHTML = 'Memproses…'; }, 0); }
  });

  // filter yang langsung terkirim
  document.addEventListener('change', function (e) {
    if (e.target.matches('[data-autosubmit]')) e.target.form.submit();
  });

  // ---------- tooltip ----------
  const tip = document.getElementById('tip');
  if (tip) {
    document.addEventListener('mousemove', function (e) {
      const el = e.target.closest('[data-tip]');
      if (!el) { tip.style.display = 'none'; return; }
      tip.textContent = el.dataset.tip;
      tip.style.display = 'block';
      tip.style.left = Math.min(e.clientX + 12, innerWidth - 270) + 'px';
      tip.style.top = (e.clientY + 14) + 'px';
    });
  }

  // ---------- sidebar: ciutkan (desktop) / laci (layar kecil) ----------
  const html = document.documentElement;
  const desktop = () => window.matchMedia('(min-width: 1024px)').matches;
  document.addEventListener('click', function (e) {
    if (!e.target.closest('[data-sidebar-toggle]')) return;
    if (desktop()) {
      const mini = html.classList.toggle('sb-mini');
      try { localStorage.setItem('spi.sbMini', mini ? '1' : '0'); } catch (err) {}
      // tabel yang lebarnya mengikuti layar perlu dihitung ulang
      setTimeout(() => window.dispatchEvent(new Event('resize')), 220);
    } else {
      html.classList.toggle('sb-open');
    }
  });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') html.classList.remove('sb-open'); });

  // ---------- tabel: lebar kolom bisa ditarik (semua <x-datatable>) ----------
  // Tarik garis di kanan judul kolom. Klik dua kali garisnya = kembali ke lebar awal.
  // Lebar disimpan per halaman & per tabel di browser ini.
  const MIN_COL = 56;
  function kunciTabel(t, i) { return 'spi.cols:' + location.pathname + ':' + (t.dataset.tableKey || i); }
  function simpan(t, key) {
    const w = Array.from(t.tHead.rows[0].cells).map(th => Math.round(th.getBoundingClientRect().width));
    try { localStorage.setItem(key, JSON.stringify(w)); } catch (e) {}
  }
  function pasangLebar(t, lebar) {
    const ths = Array.from(t.tHead.rows[0].cells);
    ths.forEach((th, i) => { th.style.width = lebar[i] + 'px'; });
    t.style.width = lebar.reduce((a, b) => a + b, 0) + 'px';
    t.style.minWidth = '100%';
    t.classList.add('col-fixed');
  }
  function lebarAwal(t) {
    t.classList.remove('col-fixed');
    t.style.width = ''; t.style.minWidth = '';
    const ths = Array.from(t.tHead.rows[0].cells);
    ths.forEach(th => { th.style.width = ''; });
    // lebar awal: data-width dari <x-datatable> bila ada, selain itu lebar alami kolom
    return ths.map(th => Math.max(MIN_COL, parseInt(th.dataset.width, 10) || Math.round(th.getBoundingClientRect().width)));
  }

  $$('table[data-resizable]').forEach(function (t, idx) {
    if (!t.tHead || !t.tHead.rows.length) return;
    const key = kunciTabel(t, idx);
    const ths = Array.from(t.tHead.rows[0].cells);
    let tersimpan = null;
    try { tersimpan = JSON.parse(localStorage.getItem(key) || 'null'); } catch (e) {}
    pasangLebar(t, Array.isArray(tersimpan) && tersimpan.length === ths.length ? tersimpan : lebarAwal(t));

    ths.forEach(function (th, i) {
      const h = document.createElement('span');
      h.className = 'col-resizer';
      h.title = 'Tarik untuk mengubah lebar kolom · klik dua kali untuk reset';
      th.appendChild(h);

      h.addEventListener('pointerdown', function (e) {
        e.preventDefault(); e.stopPropagation();
        const startX = e.clientX, startW = th.getBoundingClientRect().width, startT = t.getBoundingClientRect().width;
        h.classList.add('aktif'); document.body.classList.add('col-resizing');
        h.setPointerCapture(e.pointerId);
        function gerak(ev) {
          const w = Math.max(MIN_COL, startW + ev.clientX - startX);
          th.style.width = w + 'px';
          t.style.width = (startT + w - startW) + 'px';
        }
        function lepas() {
          h.classList.remove('aktif'); document.body.classList.remove('col-resizing');
          h.removeEventListener('pointermove', gerak); h.removeEventListener('pointerup', lepas);
          simpan(t, key);
        }
        h.addEventListener('pointermove', gerak);
        h.addEventListener('pointerup', lepas);
      });
      h.addEventListener('click', e => e.stopPropagation());
      h.addEventListener('dblclick', function (e) {
        e.stopPropagation();
        try { localStorage.removeItem(key); } catch (err) {}
        pasangLebar(t, lebarAwal(t));
      });
    });
  });

  // ---------- nomor surat otomatis ----------
  // <input data-nomor-auto data-kat="#f_kategori" data-tgl="#f_tanggal" data-urut="081">
  // Ganti kategori → kode kedua (PEMB/LHE/…) ikut berubah; ganti tanggal → bulan romawi & tahun ikut berubah.
  // Angka urut yang sudah diketik dipertahankan (mis. 077.1).
  const ROMAWI = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
  $$('[data-nomor-auto]').forEach(function (inp) {
    const kat = document.querySelector(inp.dataset.kat), tgl = document.querySelector(inp.dataset.tgl);
    const susun = function () {
      const bag = inp.value.trim().split('/').map(s => s.trim());
      const lengkap = bag.length >= 6;
      const urut = /^\d+(\.\d+)?$/.test(bag[0] || '') ? bag[0] : (inp.dataset.urut || '');
      const tengah = lengkap ? bag.slice(2, -2) : ['SPI', 'MUJ'];
      const m = /^(\d{4})-(\d{2})/.exec(tgl ? tgl.value : '');
      const now = new Date();
      const rom = m ? ROMAWI[+m[2] - 1] : (lengkap ? bag[bag.length - 2] : ROMAWI[now.getMonth()]);
      const thn = m ? m[1] : (lengkap ? bag[bag.length - 1] : String(now.getFullYear()));
      const k = kat && kat.value ? kat.value : (bag[1] || '');
      inp.value = [urut, k].concat(tengah, [rom, thn]).join('/');
    };
    if (kat) kat.addEventListener('change', susun);
    if (tgl) { tgl.addEventListener('change', susun); tgl.addEventListener('input', susun); }
  });

  // ---------- toast kecil ----------
  window.toast = function (m) {
    const t = document.createElement('div');
    t.className = 'fixed bottom-6 left-1/2 -translate-x-1/2 z-[90] bg-inverse-surface text-inverse-on-surface px-5 py-2.5 rounded-full text-title-sm shadow-lg';
    t.textContent = m;
    document.body.appendChild(t);
    setTimeout(() => t.remove(), 2600);
  };

  // alert sukses hilang sendiri
  setTimeout(function () {
    $$('.alert-dismissible').forEach(function (a) {
      a.style.transition = 'opacity .5s'; a.style.opacity = '0';
      setTimeout(() => a.remove(), 500);
    });
  }, 6000);
})();
