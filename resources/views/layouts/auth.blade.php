<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head')
</head>
<body class="bg-background font-sans text-body-md text-on-surface antialiased min-h-screen">
    @yield('content')

    <script src="{{ asset('js/spi/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
