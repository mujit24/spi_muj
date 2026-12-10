{{--
    Sidebar kiri. Data: $menu & $gauge dari App\View\Composers\SidebarComposer
    Desktop: bisa diciutkan jadi ikon (tombol ☰ di header) · Layar kecil: laci geser.
    Elemen ber-class "sb-hide" disembunyikan saat sidebar diciutkan (public/css/spi-portal.css).
--}}
<div id="sb-overlay" data-sidebar-toggle class="fixed inset-0 z-40 bg-inverse-surface/40 lg:hidden"></div>

<aside id="sidebar" class="flex fixed left-0 top-0 h-full bg-surface-container-low z-50 flex-col pt-space-lg pb-space-lg shadow-[0_1px_8px_rgba(40,36,25,0.04)] overflow-y-auto overflow-x-hidden">
    <div class="sb-head px-space-lg mb-space-lg flex items-center justify-between gap-2">
        <div class="sb-hide flex flex-col min-w-0">
            <span class="text-label-sm uppercase tracking-wider text-on-surface-variant">Pengawasan SPI</span>
            <span class="text-title-sm font-bold whitespace-nowrap">PKAT Tahun {{ config('spi.tahun') }}</span>
        </div>
        <button type="button" data-sidebar-toggle class="hidden lg:grid w-9 h-9 shrink-0 place-items-center rounded-full hover:bg-surface-container-high"
                data-tip="Ciutkan / lebarkan menu" aria-label="Ciutkan atau lebarkan menu">
            <x-icon name="dock_to_right" class="text-[20px]" />
        </button>
    </div>

    {{-- Gauge penyelesaian tindak lanjut --}}
    <div class="sb-hide px-space-lg mb-space-md">
        <div class="p-space-md bg-surface-container-lowest rounded-xl shadow-[0_1px_4px_rgba(40,36,25,0.03)]">
            <div class="flex items-center justify-between mb-1">
                <span class="text-label-sm text-on-surface-variant">Penyelesaian TL</span>
                <span class="text-label-sm font-bold">{{ $gauge['pct'] }}%</span>
            </div>
            <div class="w-full bg-surface-container-high h-1.5 rounded-full overflow-hidden">
                <div class="bg-on-background h-full" style="width: {{ $gauge['pct'] }}%"></div>
            </div>
            <p class="text-label-sm text-on-surface-variant mt-1.5">{{ $gauge['sesuai'] }} dari {{ $gauge['basis'] }} rekomendasi sesuai</p>
        </div>
    </div>

    <div class="sb-hide px-space-lg mb-space-xs">
        <span class="text-label-sm uppercase tracking-wider text-on-surface-variant px-2">Modul Kerja</span>
    </div>
    <nav class="flex-1 px-space-md space-y-1">
        @foreach ($menu as $m)
            @php [$route, $label, $icon, $aktif] = $m; $badge = $m[4] ?? 0; @endphp
            <a href="{{ route($route) }}" class="navlink relative {{ request()->routeIs(...explode('|', $aktif)) ? 'on' : '' }}" title="{{ $label }}{{ $badge ? ' · '.$badge.' pengingat' : '' }}">
                <x-icon :name="$icon" class="text-[20px] shrink-0" /><span class="sb-hide whitespace-nowrap">{{ $label }}</span>
                @if ($badge)<span class="ml-auto min-w-[20px] h-5 px-1.5 rounded-full bg-error text-white text-[11px] font-bold grid place-items-center sb-badge">{{ $badge }}</span>@endif
            </a>
        @endforeach
    </nav>

    <div class="sb-hide px-space-md pt-space-md mt-auto">
        <div class="p-space-md bg-surface-container rounded-xl flex items-center gap-2">
            <x-icon name="info" class="text-primary text-[20px]" />
            <p class="text-body-sm text-on-surface-variant leading-tight">Satuan Pengawas Internal · {{ \App\Models\Spi\Setting::asConfig()['perusahaan'] }}</p>
        </div>
    </div>
    {{-- data notifikasi browser pengingat agenda kerja (public/js/spi/app.js) --}}
    @if (! empty($pengingatTugas) && $pengingatTugas->isNotEmpty())
        <span hidden data-notif-tugas="{{ $pengingatTugas->count() }}" data-notif-url="{{ route('tugas.index') }}"
              data-notif-teks="{{ $pengingatTugas->take(4)->map(fn ($r) => ($r['sisa'] < 0 ? 'Lewat '.abs($r['sisa']).' hr' : ($r['sisa'] === 0 ? 'Hari ini' : 'H-'.$r['sisa'])).' · '.$r['judul'])->implode("\n") }}"></span>
    @endif
</aside>
