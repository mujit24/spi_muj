@extends('layouts.auth')

@section('title', 'Buat Password Baru')

{{-- Variabel: $wajib (true = masuk dengan password standar SPI, wajib membuat password baru) --}}
@section('content')
<section class="min-h-screen grid place-items-center p-6 bg-gradient-to-br from-surface-container-low via-background to-primary-fixed/30">
    <form action="{{ route('password.update') }}" method="POST" autocomplete="off"
          class="w-full max-w-md bg-surface-container-lowest rounded-3xl p-8 shadow-[0_4px_24px_rgba(40,36,25,0.08)]">
        @csrf @method('PUT')
        <div class="flex items-center gap-3 mb-6">
            <div class="w-11 h-11 rounded-2xl bg-primary-container text-on-primary-fixed grid place-items-center"><x-icon name="lock_reset" /></div>
            <div>
                <div class="text-title-sm font-bold">Portal SPI</div>
                <div class="text-label-sm text-on-surface-variant">{{ auth()->user()->email }}</div>
            </div>
        </div>

        <h1 class="text-headline-md mb-1">{{ $wajib ? 'Buat password baru' : 'Ganti password' }}</h1>
        <p class="text-body-sm text-on-surface-variant mb-5">
            {{ $wajib ? 'Anda masuk dengan password standar dari SPI. Demi keamanan, buat password Anda sendiri sebelum melanjutkan.' : 'Masukkan password lama, lalu password baru dua kali.' }}
        </p>

        @unless ($wajib)
            <x-field label="Password lama" name="password_lama" type="password" :value="''" class="mb-3" required autocomplete="current-password" />
        @endunless
        <x-field label="Password baru" name="password" type="password" :value="''" class="mb-3" required maxlength="8" autocomplete="new-password" />
        <x-field label="Ulangi password baru" name="password_confirmation" type="password" :value="''" required maxlength="8" autocomplete="new-password"
                 help="5–8 karakter, wajib ada huruf besar, angka, dan simbol (mis. Spi#26)." />

        <button class="w-full mt-5 bg-inverse-surface text-inverse-on-surface py-3 rounded-full text-title-sm hover:bg-on-background">Simpan password</button>
        <div class="text-center mt-4">
            @if ($wajib)
                <button form="keluar" class="text-body-sm underline text-on-surface-variant">Keluar</button>
            @else
                <a href="{{ route('home') }}" class="text-body-sm underline text-on-surface-variant">Batal</a>
            @endif
        </div>
    </form>
    <form id="keluar" action="{{ route('logout') }}" method="POST" class="hidden">@csrf</form>
</section>
@endsection
