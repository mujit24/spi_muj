{{-- Form akun. Variabel: $u, $units, $action, $method, $submit --}}
<form action="{{ $action }}" method="POST" class="bg-surface-container-lowest rounded-3xl p-space-lg shadow-sm grid grid-cols-1 sm:grid-cols-2 gap-space-md">
    @csrf
    @if ($method !== 'POST') @method($method) @endif

    <x-field label="Nama" name="name" :value="$u->name" required placeholder="mis. PIC Divisi Sekretaris Perusahaan" />
    <x-field label="Username" name="username" :value="$u->username" required placeholder="mis. sekper" help="Huruf kecil, angka, - atau _" />
    <x-field label="Email" name="email" type="email" :value="$u->email" required />
    <x-field label="Peran" name="role" type="select" :value="$u->role" :options="config('spi.role')" data-role />
    <div data-unit-wrap class="sm:col-span-2">
        <x-field label="Unit (wajib untuk Auditee)" name="unit_code" type="select" :value="$u->unit_code"
                 :options="['' => '— pilih unit —'] + $units->pluck('name', 'code')->all()" />
    </div>
    <x-field label="{{ $u->exists ? 'Password baru (kosongkan bila tidak diganti)' : 'Password' }}" name="password" type="password" :value="''" autocomplete="new-password" />
    <x-field label="Ulangi password" name="password_confirmation" type="password" :value="''" autocomplete="new-password" />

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
