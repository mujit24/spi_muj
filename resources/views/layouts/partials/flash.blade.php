{{-- Pesan sukses/gagal dari redirect()->with('success'|'error', ...) dan ringkasan error validasi --}}
@if (session('success'))
    <x-alert type="success">{{ session('success') }}</x-alert>
@endif
@if (session('error'))
    <x-alert type="error">{{ session('error') }}</x-alert>
@endif
@if ($errors->any())
    <x-alert type="error" :dismissible="false">
        <b>Periksa kembali isian:</b>
        <ul class="list-disc ml-5 mt-1">
            @foreach (collect($errors->all())->unique()->take(6) as $e)
                <li>{{ $e }}</li>
            @endforeach
        </ul>
    </x-alert>
@endif
