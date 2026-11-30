{{-- Tambah anggota Tim SPI --}}
<form action="{{ route('tim.store') }}" method="POST" class="mt-space-md grid grid-cols-1 sm:grid-cols-3 gap-2">
    @csrf
    <x-field name="nik" placeholder="NIK" />
    <x-field name="nama" placeholder="Nama lengkap" required />
    <x-field name="jabatan" placeholder="Jabatan" value="Staf Satuan Pengawas Internal" />
    <div class="sm:col-span-3">
        <x-button type="submit" icon="person_add">Tambah anggota tim</x-button>
    </div>
</form>
