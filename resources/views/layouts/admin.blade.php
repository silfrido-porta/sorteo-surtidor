<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Panel') · {{ config('sorteo.empresa') }}</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v=1">
</head>
<body>
@auth
<header class="topbar">
    <div class="topbar-row">
        <a class="brand" href="{{ route('admin.dashboard') }}">{{ config('sorteo.empresa') }} <span>Panel del sorteo</span></a>
        <nav class="menu" aria-label="Panel">
            <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')])>Resumen</a>
            <a href="{{ route('admin.entries.index') }}" @class(['active' => request()->routeIs('admin.entries.*')])>Participaciones</a>
            <a href="{{ route('admin.draws.index') }}" @class(['active' => request()->routeIs('admin.draws.*')])>Sorteo</a>
            <a href="{{ route('admin.stations.index') }}" @class(['active' => request()->routeIs('admin.stations.*')])>Estaciones</a>
            <a href="{{ route('admin.activity') }}" @class(['active' => request()->routeIs('admin.activity')])>Actividad</a>
        </nav>
        <form method="post" action="{{ route('admin.logout') }}" class="logout">
            @csrf
            <span class="user">{{ auth()->user()->name }}</span>
            <button type="submit" class="btn btn-ghost btn-small">Salir</button>
        </form>
    </div>
</header>
@endauth

<main class="page">
    @if (session('success'))
        <p class="alert alert-success" role="status">{{ session('success') }}</p>
    @endif
    @if (session('error'))
        <p class="alert alert-error" role="alert">{{ session('error') }}</p>
    @endif

    @yield('content')
</main>
<script src="{{ asset('js/admin.js') }}?v=1" defer></script>
</body>
</html>
