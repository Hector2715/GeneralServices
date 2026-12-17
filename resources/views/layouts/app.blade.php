<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'General Service Morales • Pariaguán' }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-1.jpg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-1.jpg') }}">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 font-sans antialiased overflow-x-hidden max-w-full">

    @if (request()->routeIs('admin.*', 'technician.*'))
        <livewire:layout.staff-header />
    @else
        <livewire:layout.top-bar />
    @endif

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {{ $slot }}
    </main>

    <livewire:layout.footer />
    <livewire:layout.cart-drawer />
</body>
</html>