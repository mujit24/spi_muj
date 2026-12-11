{{--
    Registrasi auditee (RegistrasiController). Entitas → bagian/divisi → peran (User / Admin) → identitas → password 2x.
    Peran yang sudah terisi di divisi/AP terpilih dinonaktifkan (data $terisi). Akun aktif setelah diverifikasi SPI.
--}}
@extends('layouts.auth')

@section('title', 'Daftar akun')

@section('content')
<section class="min-h-screen grid place-items-center p-4 sm:p-6 bg-gradient-to-br from-surface-container-low via-background to-primary-fixed/30">
    <form action="{{ route('daftar.store') }}" method="POST" autocomplete="off" data-daftar
          class="w-full max-w-xl bg-surface-container-lowest rounded-3xl p-6 sm:p-8 shadow-[0_4px_24px_rgba(40,36,25,0.08)]">
        @csrf
        <div class="flex items-center gap-3 mb-6">
            <div class="w-11 h-11 rounded-2xl bg-primary-container text-on-primary-fixed grid place-items-center"><x-icon name="how_to_reg" /></div>
            <div>
                <div class="text-title-sm font-bold">Portal SPI</div>
                <div class="text-label-sm uppercase text-on-surface-variant">Satuan Pengawas Internal</div>
            </div>
        </div>

        <h1 class="text-headline-md mb-1">Daftar akun tindak lanjut</h1>
        <p class="text-body-sm text-on-surface-variant mb-5">Khusus PIC divisi MUJ Holding dan anak perusahaan. Akun aktif setelah diverifikasi SPI.</p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-3">
            <x-field wrap="sm:col-span-2" label="Entitas" name="entitas" type="select" required data-entitas
                     :options="['' => '— pilih entitas —'] + $entitas" />

            <div class="sm:col-span-2" data-wrap-divisi>
                <x-field label="Divisi di MUJ Holding" name="divisi" type="select" data-divisi
                         :options="['' => '— pilih divisi —'] + $divisi->pluck('name', 'code')->all()" />
            </div>
            <div class="sm:col-span-2" data-wrap-bagian>
                <x-field label="Bagian / divisi di anak perusahaan" name="bagian" placeholder="mis. Keuangan & Umum" maxlength="150" />
            </div>

            <fieldset class="sm:col-span-2">
                <legend class="lbl">Peran</legend>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach (['USER' => ['User', 'Mengisi / memperbarui tindak lanjut', 'edit_note'], 'ADMIN' => ['Admin', 'Menyetujui isian user sebelum ke SPI', 'verified_user']] as $k => [$l, $ket, $ic])
                        <label class="flex items-start gap-2 p-3 rounded-2xl border border-surface-container-high cursor-pointer has-[:checked]:border-on-background has-[:checked]:bg-primary-container/20 has-[:disabled]:opacity-50 has-[:disabled]:cursor-not-allowed" data-peran-label="{{ $k }}">
                            <input type="radio" name="peran_unit" value="{{ $k }}" class="mt-1 accent-on-background" @checked(old('peran_unit') === $k) required>
                            <span>
                                <span class="flex items-center gap-1 text-title-sm"><x-icon :name="$ic" class="text-[18px]" />{{ $l }}</span>
                                <span class="block text-label-sm text-on-surface-variant">{{ $ket }}</span>
                                <span class="hidden text-label-sm font-bold text-error" data-peran-terisi>Sudah terdaftar</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <p class="text-label-sm text-on-surface-variant mt-1">Satu divisi (Holding) / satu anak perusahaan hanya untuk 1 User dan 1 Admin.</p>
                @error('peran_unit')<p class="err">{{ $message }}</p>@enderror
            </fieldset>

            <x-field wrap="sm:col-span-2" label="Nama lengkap" name="name" required maxlength="150" />
            <x-field label="NIK" name="nik" required maxlength="30" inputmode="numeric" />
            <x-field label="Email" name="email" type="email" required maxlength="150" help="Dipakai untuk masuk." />
            <x-field label="Password" name="password" type="password" :value="''" required minlength="5" maxlength="8" autocomplete="new-password" />
            <x-field label="Ulangi password" name="password_confirmation" type="password" :value="''" required minlength="5" maxlength="8" autocomplete="new-password" />
            <p class="sm:col-span-2 text-label-sm text-on-surface-variant -mt-1">5–8 karakter, wajib ada huruf besar, angka, dan simbol (mis. <span class="font-mono">Spi#26</span>).</p>
        </div>

        <button class="w-full mt-5 bg-inverse-surface text-inverse-on-surface py-3 rounded-full text-title-sm hover:bg-on-background">Kirim pendaftaran</button>
        <p class="text-body-sm text-center mt-4">Sudah punya akun? <a href="{{ route('login') }}" class="font-bold underline">Masuk</a>
            · <a href="{{ route('bantuan.panduan', 'auditee') }}" class="underline">Panduan (PDF)</a></p>
    </form>
</section>
@endsection

@push('scripts')
<script>
(function () {
    const f = document.querySelector('[data-daftar]');
    if (!f) return;
    const terisi = @json($terisi);
    const ent = f.querySelector('[data-entitas]'), div = f.querySelector('[data-divisi]');
    const wrapDiv = f.querySelector('[data-wrap-divisi]'), wrapBag = f.querySelector('[data-wrap-bagian]');
    const sync = function () {
        const holding = ent.value === 'HOLDING';
        wrapDiv.hidden = !holding; wrapBag.hidden = holding || !ent.value;
        const unit = holding ? div.value : ent.value;
        const isi = (unit && terisi[unit]) || [];
        f.querySelectorAll('[data-peran-label]').forEach(function (l) {
            const r = l.querySelector('input'), penuh = isi.includes(l.dataset.peranLabel);
            r.disabled = penuh; if (penuh) r.checked = false;
            l.querySelector('[data-peran-terisi]').classList.toggle('hidden', !penuh);
        });
    };
    ent.addEventListener('change', sync); div.addEventListener('change', sync); sync();
})();
</script>
@endpush
