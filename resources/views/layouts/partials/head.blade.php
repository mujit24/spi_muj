{{-- Bagian <head> bersama untuk layouts/app & layouts/auth --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
{{-- terapkan status sidebar ciut sebelum halaman digambar (tanpa kedip) --}}
<script>try { if (localStorage.getItem('spi.sbMini') === '1') document.documentElement.classList.add('sb-mini'); } catch (e) {}</script>
<title>@yield('title', 'Portal') — Portal SPI</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script src="{{ asset('js/spi/tailwind.config.js') }}"></script>
<link href="{{ asset('css/spi-portal.css') }}" rel="stylesheet">
@stack('styles')
