{{-- Form akun. Variabel: $u, $units, $action, $method, $submit --}}
<form action="{{ $action }}" method="POST" class="bg-surface-container-lowest rounded-3xl p-space-lg shadow-sm grid grid-cols-1 sm:grid-cols-2 gap-space-md">
    @csrf
    @if ($method !== 'POST') @method($method) @endif

    <x-field label="Nama" name="name" :value="$u->name" required placeholder="mis. PIC Divisi Sekretaris Perusahaan" />
    <x-field label="Email (dipakai untuk masuk)" name="email" type="email" :value="$u->email" required />
    <x-field label="Peran" name="role" type="select" :value="$u->role" :options="config('spi.role')" data-role />
    <div data-unit-wrap class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-space-md">
        <x-field label="Unit (wajib untuk Auditee)" name="unit_code" type="select" :value="$u->unit_code"
                 :options="['' => '— pilih unit —'] + $units->pluck('name', 'code')->all()" />
        <x-field label="Peran di unit" name="peran_unit" type="select" :value="$u->peran_unit ?? 'USER'" :options="\App\Models\User::PERAN_UNIT"
                 help="1 User + 1 Admin per divisi (Holding) / per anak perusahaan." />
        <x-field label="Bagian / divisi" name="bagian" :value="$u->bagian" placeholder="opsional, mis. Keuangan & Umum" />
        <x-field label="NIK" name="nik" :value="$u->nik" placeholder="opsional" />
        <x-field label="Status akun" name="status_akun" type="select" :value="$u->status_akun ?? 'AKTIF'" :options="\App\Models\User::STATUS_AKUN" />
    </div>
    {{-- Password: SPI tidak melihat/mengisi password asli — hanya hash, dan bisa reset ke password standar --}}
    <div class="sm:col-span-2 rounded-2xl bg-surface-container-low p-4 text-body-sm">
        <div class="flex items-center gap-2 font-bold mb-1"><x-icon name="lock" class="text-[18px]" /> Password</div>
        @if ($u->exists)
            <div class="text-label-sm text-on-surface-variant mb-1">Tersimpan terenkripsi (hash) — SPI tidak dapat melihat password asli.</div>
            <code class="block font-mono text-label-sm break-all bg-surface-container-lowest rounded-xl px-3 py-2">{{ $u->password }}</code>
            @if ($u->wajib_ganti_password)
                <div class="mt-2 text-label-sm text-tertiary font-bold">Masih password standar — pengguna wajib membuat password baru saat masuk.</div>
            @endif
            <label class="mt-3 flex items-start gap-2 cursor-pointer">
                <input type="checkbox" name="reset_password" value="1" class="mt-0.5" @checked(old('reset_password'))>
                <span>Reset ke <b>password standar</b> — pengguna masuk dengan password standar lalu wajib membuat password baru.</span>
            </label>
        @else
            <div class="text-on-surface-variant">Akun baru memakai <b>password standar</b>. Saat pertama masuk, pengguna wajib membuat password sendiri.</div>
        @endif
    </div>

    <div class="sm:col-span-2 flex justify-end gap-2">
        <x-button variant="ghost" :href="route('pengguna.index')">Batal</x-button>
        <x-button type="submit" variant="accent">{{ $submit }}</x-button>
    </div>
</form>

@push('scripts')
<script>
    (function () {
        const role = document.querySelector('[data-role]'), wrap = document.querySelector('[data-unit-wrap]');
        const sync = () => wrap.classList.toggle('hidden', role.value !== 'AUDITEE');
        role.addEventListener('change', sync); sync();
    })();
</script>
@endpush
