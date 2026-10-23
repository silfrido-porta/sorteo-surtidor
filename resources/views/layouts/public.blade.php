<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('sorteo.titulo')) · {{ config('sorteo.empresa') }}</title>
    <meta name="description" content="Cargá tu factura desde {{ \App\Support\Promotion::gs(\App\Support\Promotion::minAmount()) }} y participá del {{ config('sorteo.titulo') }}.">
    <meta property="og:title" content="{{ config('sorteo.titulo') }} · {{ config('sorteo.empresa') }}">
    <meta property="og:description" content="Cargá tu factura y participá.">
    <meta property="og:type" content="website">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=1">
</head>
<body>
<a class="skip" href="#contenido">Saltar al contenido</a>
<header class="site-header">
    <div class="wrap header-row">
        <a class="brand" href="{{ route('home') }}">{{ config('sorteo.empresa') }}</a>
        <nav class="nav" aria-label="Principal">
            <a href="{{ route('home') }}#premios">Premios</a>
            <a href="{{ route('home') }}#como-participar">Cómo participar</a>
            <a href="{{ route('winners') }}">Ganadores</a>
            <a class="btn btn-small" href="{{ route('participate') }}">Participar</a>
        </nav>
    </div>
</header>

<main id="contenido">
    @yield('content')
</main>

<footer class="site-footer">
    <div class="wrap footer-grid">
        <div>
            <p class="brand">{{ config('sorteo.empresa') }}</p>
            <p class="muted">{{ config('sorteo.titulo') }}. Promoción válida del {{ \App\Support\Promotion::longDate(\App\Support\Promotion::starts()) }} al {{ \App\Support\Promotion::longDate(\App\Support\Promotion::ends()) }}.</p>
        </div>
        <div>
            <p class="footer-title">Información</p>
            <ul class="plain">
                <li><a href="{{ route('terms') }}">Bases y condiciones</a></li>
                <li><a href="{{ route('privacy') }}">Política de privacidad</a></li>
                <li><a href="{{ route('winners') }}">Ganadores</a></li>
            </ul>
        </div>
        @if (config('sorteo.contacto.telefono') || config('sorteo.contacto.email') || config('sorteo.contacto.instagram'))
            <div>
                <p class="footer-title">Contacto</p>
                <ul class="plain">
                    @if (config('sorteo.contacto.telefono'))<li>{{ config('sorteo.contacto.telefono') }}</li>@endif
                    @if (config('sorteo.contacto.email'))<li><a href="mailto:{{ config('sorteo.contacto.email') }}">{{ config('sorteo.contacto.email') }}</a></li>@endif
                    @if (config('sorteo.contacto.instagram'))<li><a href="https://instagram.com/{{ ltrim(config('sorteo.contacto.instagram'), '@') }}" rel="noopener" target="_blank">{{ '@'.ltrim(config('sorteo.contacto.instagram'), '@') }}</a></li>@endif
                </ul>
            </div>
        @endif
    </div>
</footer>
@stack('scripts')
</body>
</html>
