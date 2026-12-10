{{-- Tampilan (Daftar | Gantt), status (pil), PIC, kategori, pencarian. Lewat query string (GET). --}}
@php $q = fn (array $ubah) => route('tugas.index', array_merge($filter, $ubah)); @endphp

<div class="flex flex-wrap items-center gap-2 mb-space-md">
    <div class="inline-flex bg-surface-container-high p-1 rounded-full">
        @foreach (['daftar' => ['Daftar', 'view_list'], 'papan' => ['Papan', 'view_kanban'], 'kalender' => ['Kalender', 'calendar_month'], 'gantt' => ['Gantt chart', 'view_timeline']] as $k => [$l, $ic])
            <a href="{{ $q(['tampilan' => $k]) }}" class="flex items-center gap-1 px-4 py-1.5 rounded-full text-[13px] font-semibold {{ $filter['tampilan'] === $k ? 'bg-inverse-surface text-inverse-on-surface' : 'text-on-surface-variant hover:text-on-surface' }}">
                <x-icon :name="$ic" class="text-[16px]" />{{ $l }}
            </a>
        @endforeach
    </div>

    @foreach ($filter['tampilan'] === 'papan' ? [] : ['aktif' => 'Aktif', 'terlambat' => 'Terlambat', 'selesai' => 'Selesai', 'semua' => 'Semua'] as $k => $l)
        <a href="{{ $q(['status' => $k]) }}" class="px-4 py-1.5 rounded-full text-[13px] font-semibold {{ $filter['status'] === $k ? 'bg-inverse-surface text-inverse-on-surface' : 'bg-surface-container-high text-on-surface-variant hover:text-on-surface' }}">{{ $l }}</a>
    @endforeach

    <form method="GET" action="{{ route('tugas.index') }}" class="flex flex-wrap items-center gap-2 ml-auto">
        @foreach (['tampilan', 'status', 'skala', 'bulan', 'mode'] as $h)<input type="hidden" name="{{ $h }}" value="{{ $filter[$h] }}">@endforeach
        <select name="pic" data-autosubmit class="fld !w-auto !py-1.5 !text-[13px]">
            <option value="all">Semua PIC</option>
            <option value="saya" @selected($filter['pic'] === 'saya')>Tugas saya</option>
            @foreach ($pics as $id => $nama)
                <option value="{{ $id }}" @selected($filter['pic'] === (string) $id)>{{ $nama }}</option>
            @endforeach
        </select>
        <select name="kategori" data-autosubmit class="fld !w-auto !py-1.5 !text-[13px]">
            <option value="all">Semua kategori</option>
            @foreach (config('spi.tugas_kategori') as $k)
                <option value="{{ $k }}" @selected($filter['kategori'] === $k)>{{ $k }}</option>
            @endforeach
        </select>
        <div class="relative">
            <input name="q" value="{{ $filter['q'] }}" class="fld !py-1.5 !text-[13px] !pr-9 w-56" placeholder="Cari tugas / sub-tugas…">
            <x-icon name="search" class="text-[18px] absolute right-3 top-2 text-on-surface-variant" />
        </div>
    </form>
</div>
