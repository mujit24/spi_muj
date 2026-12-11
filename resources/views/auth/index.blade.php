@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
<section class="min-h-screen grid place-items-center p-6 bg-gradient-to-br from-surface-container-low via-background to-primary-fixed/30">
    <form action="{{ route('login.attempt') }}" method="POST" autocomplete="off"
          class="w-full max-w-md bg-surface-container-lowest rounded-3xl p-8 shadow-[0_4px_24px_rgba(40,36,25,0.08)]">
        @csrf
        <div class="flex items-center gap-3 mb-6">
            <div class="w-11 h-11 rounded-2xl bg-primary-container text-on-primary-fixed grid place-items-center"><x-icon name="shield_person" /></div>
            <div>
                <div class="text-title-sm font-bold">Portal SPI</div>
                <div class="text-label-sm uppercase text-on-surface-variant">Satuan Pengawas Internal</div>
            </div>
        </div>

        <h1 class="text-headline-md mb-1">Masuk ke portal</h1>
        <p class="text-body-sm text-on-surface-variant mb-5">PKAT {{ config('spi.tahun') }} · Monitoring Tindak Lanjut · Divisi &amp; Anak Perusahaan</p>

        @if (session('success'))
            <div class="mb-4 p-3 rounded-2xl bg-tertiary-container/30 text-body-sm flex gap-2"><x-icon name="check_circle" class="text-[18px] text-tertiary" /><span>{{ session('success') }}</span></div>
        @endif
        <x-field label="Email" name="email" type="email" class="mb-3" required autofocus autocomplete="username" placeholder="nama@perusahaan.co.id" />
        <x-field label="Password" name="password" type="password" :value="''" required />

        <button class="w-full mt-4 bg-inverse-surface text-inverse-on-surface py-3 rounded-full text-title-sm hover:bg-on-background">Masuk</button>
        <p class="text-body-sm text-center mt-4">PIC divisi / anak perusahaan belum punya akun? <a href="{{ route('daftar') }}" class="font-bold underline">Daftar di sini</a></p>
        <p class="text-label-sm text-center mt-2"><a href="{{ route('bantuan.panduan', 'auditee') }}" class="inline-flex items-center gap-1 text-on-surface-variant underline hover:text-on-surface"><x-icon name="picture_as_pdf" class="text-[16px]" /> Panduan penggunaan untuk auditee (PDF)</a></p>

    </form>
</section>
@endsection

