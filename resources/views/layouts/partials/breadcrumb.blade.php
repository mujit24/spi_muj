{{--
    Breadcrumb. Di view anak (sebelum @section):
    @php($breadcrumbs = [['label' => 'PKAT 2026', 'url' => route('penugasan.index')], ['label' => 'Detail']])
--}}
@if (! empty($breadcrumbs))
    <nav class="flex flex-wrap items-center gap-1 text-body-sm text-on-surface-variant mb-space-md">
        <a href="{{ route('home') }}" class="hover:text-on-surface">Beranda</a>
        @foreach ($breadcrumbs as $c)
            <x-icon name="chevron_right" class="text-[16px]" />
            @if (! empty($c['url']))
                <a href="{{ $c['url'] }}" class="hover:text-on-surface">{{ $c['label'] }}</a>
            @else
                <span class="text-on-surface font-semibold">{{ $c['label'] }}</span>
            @endif
        @endforeach
    </nav>
@endif
