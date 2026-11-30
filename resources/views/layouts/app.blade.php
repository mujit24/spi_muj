<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head')
</head>
<body class="bg-background font-sans text-body-md text-on-surface antialiased min-h-screen">

    {{-- Sidebar --}}
    @include('layouts.partials.sidebar')

    <div class="main-wrap min-h-screen flex flex-col min-w-0">
        {{-- Header --}}
        @include('layouts.partials.header')

        {{-- Page Content --}}
        <main class="flex-1 w-full px-space-lg pt-space-lg pb-space-xl">
            @include('layouts.partials.breadcrumb')
            @include('layouts.partials.flash')
            @yield('content')
        </main>

        {{-- Footer --}}
        @include('layouts.partials.footer')
    </div>

    @stack('modals')
    <div id="tip" class="tip"></div>

    <script src="{{ asset('js/spi/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
