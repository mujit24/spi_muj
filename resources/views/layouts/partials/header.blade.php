{{-- Header atas: brand, menu pil (juga untuk layar kecil), pencarian, user. Data: $menu dari SidebarComposer --}}
<header class="sticky top-0 z-40 bg-surface/85 backdrop-blur-xl shadow-[0_1px_8px_rgba(40,36,25,0.04)]">
    <div class="h-20 px-space-lg flex items-center justify-between gap-space-md">
        <div class="flex items-center gap-space-md min-w-0">
            <button type="button" data-sidebar-toggle class="w-9 h-9 shrink-0 grid place-items-center rounded-full hover:bg-surface-container-high" aria-label="Menu" data-tip="Tampilkan / ciutkan menu">
                <x-icon name="menu" class="text-[22px]" />
            </button>
            <div class="w-9 h-9 rounded-xl bg-primary-container text-on-primary-fixed grid place-items-center shrink-0">
                <x-icon name="shield_person" class="text-[20px]" />
            </div>
            <div class="hidden xl:flex flex-col">
                <span class="text-title-sm font-bold leading-tight">SPI Portal</span>
                <span class="text-label-sm text-on-surface-variant leading-tight">Satuan Pengawas Internal</span>
            </div>
            <nav class="flex items-center p-1 bg-surface-container-high rounded-full overflow-x-auto scroll-x max-w-[56vw]">
                @foreach ($menu as [$route, $label, $icon, $aktif])
                    <a href="{{ route($route) }}"
                       class="px-4 py-1.5 rounded-full text-[13px] font-medium whitespace-nowrap {{ request()->routeIs(...explode('|', $aktif)) ? 'bg-inverse-surface text-inverse-on-surface' : 'text-on-surface-variant hover:text-on-surface' }}">
                        {{ str_replace('Dashboard ', '', $label) }}
                    </a>
                @endforeach
            </nav>
        </div>

        <div class="flex items-center gap-space-md">
            <form action="{{ route('tindak-lanjut.index') }}" method="GET" class="hidden md:flex items-center bg-surface-container-high rounded-full px-4 py-1.5 gap-2">
                <x-icon name="search" class="text-on-surface-variant text-[18px]" />
                <input name="q" value="{{ request('q') }}" class="bg-transparent text-body-sm placeholder:text-on-surface-variant focus:outline-none w-40 xl:w-56" placeholder="Cari temuan, kode…">
            </form>
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-full bg-primary grid place-items-center">
                    <x-icon name="person" class="text-on-primary text-[18px]" />
                </div>
                <div class="hidden sm:flex flex-col">
                    <span class="text-title-sm leading-tight">{{ auth()->user()->name }}</span>
                    <div class="flex items-center gap-1">
                        <span class="text-label-sm text-tertiary font-bold">{{ config('spi.role.'.auth()->user()->role) }}</span>
                        <span class="text-on-surface-variant text-[10px]">•</span>
                        <a href="{{ route('password.edit') }}" class="text-label-sm text-on-surface-variant underline hover:text-on-surface">Password</a>
                        <span class="text-on-surface-variant text-[10px]">•</span>
                        <form action="{{ route('logout') }}" method="POST" class="inline">
                            @csrf
                            <button class="text-label-sm text-on-surface-variant underline hover:text-on-surface">Keluar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
