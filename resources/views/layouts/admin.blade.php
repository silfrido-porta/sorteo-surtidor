<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Panel') · {{ config('sorteo.empresa') }}</title>

    <link rel="icon" type="image/png" href="{{ asset('img/favicon/favicon-96x96.png') }}" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/favicon/favicon.svg') }}" />
    <link rel="shortcut icon" href="{{ asset('img/favicon/favicon.ico') }}" />
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('img/favicon/apple-touch-icon.png') }}" />
    <link rel="manifest" href="{{ asset('img/favicon/site.webmanifest') }}" />

    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v=2">
</head>
<body>
@auth
<header class="topbar">
    <div class="topbar-row">
        <a class="brand" href="{{ route('admin.dashboard') }}"><img class="brand-logo" src="{{ asset('img/logo.svg') }}" alt="{{ config('sorteo.empresa') }}" width="54" height="36"> <span>Panel del sorteo</span></a>
        <nav class="menu" aria-label="Panel">
            <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')])>Resumen</a>
            <a href="{{ route('admin.entries.index') }}" @class(['active' => request()->routeIs('admin.entries.*')])>Participaciones</a>
            @can('admin')
                <a href="{{ route('admin.draws.index') }}" @class(['active' => request()->routeIs('admin.draws.*')])>Sorteo</a>
                <a href="{{ route('admin.stations.index') }}" @class(['active' => request()->routeIs('admin.stations.*')])>Estaciones</a>
            @endcan
        </nav>

        {{-- Perfil: Usuarios, Actividad y Salir en un submenú. <details> funciona sin JS; admin.js lo cierra al hacer clic afuera. --}}
        <details class="profile" data-dropdown>
            <summary @class(['profile-toggle', 'active' => request()->routeIs('admin.users.*', 'admin.activity')])>
                <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <span>Perfil</span>
            </summary>
            <div class="profile-menu">
                <p class="profile-head">
                    <strong>{{ auth()->user()->name }}</strong>
                    <span>{{ auth()->user()->email }} · {{ auth()->user()->roleLabel() }}</span>
                </p>
                @can('admin')
                    <a href="{{ route('admin.users.index') }}" @class(['active' => request()->routeIs('admin.users.*')])>Usuarios</a>
                    <a href="{{ route('admin.activity') }}" @class(['active' => request()->routeIs('admin.activity')])>Actividad</a>
                @endcan
                <form method="post" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit">Salir</button>
                </form>
            </div>
        </details>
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
<script src="{{ asset('js/admin.js') }}?v=2" defer></script>
</body>
</html>
