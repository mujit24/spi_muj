{{-- Form permintaan konsultasi dari auditee --}}
@php $bentuk = collect(config('spi_kategori.KS.fields'))->firstWhere('key', 'bentuk')['options'] ?? []; @endphp

<form action="{{ route('konsultasi.store') }}" method="POST" class="space-y-space-md">
    @csrf
    <x-field label="Judul / pokok konsultasi" name="judul" required placeholder="mis. Telaah draf SOP pengelolaan kas kecil" />
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
        <x-field label="Bentuk konsultasi" name="bentuk" type="select" :options="array_combine($bentuk, $bentuk)" />
        <x-field label="Diharapkan selesai" name="target" type="date" :value="today()->addDays(14)->toDateString()" required />
    </div>
    <x-field label="Uraian permasalahan" name="topik" type="textarea" required />
    <x-field label="Tautan dokumen pendukung" name="link" type="url" placeholder="https://drive.google.com/…" />
    <div class="flex justify-end gap-2">
        <x-button variant="ghost" :href="route('konsultasi.index')">Batal</x-button>
        <x-button type="submit" icon="send">Kirim permintaan</x-button>
    </div>
</form>
