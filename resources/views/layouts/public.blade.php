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
    <meta property="og:image" content="{{asset('img/imagen-seo.jpg')}}">

    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="">
    <meta property="twitter:title" content="{{ config('sorteo.titulo') }} · {{ config('sorteo.empresa') }}">
    <meta property="twitter:description" content="Cargá tu factura y participá.">
    <meta property="twitter:image" content="{{asset('img/imagen-seo.jpg')}}">

    <link rel="icon" type="image/png" href="{{ asset('img/favicon/favicon-96x96.png') }}" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/favicon/favicon.svg') }}" />
    <link rel="shortcut icon" href="{{ asset('img/favicon/favicon.ico') }}" />
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('img/favicon/apple-touch-icon.png') }}" />
    <link rel="manifest" href="{{ asset('img/favicon/site.webmanifest') }}" />

    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=2">

</head>
<body>
@php
    // La home ya trae $draw. rescue(): las páginas de error usan este layout y tienen que mostrarse aunque falle la base.
    $publishedDraw = $draw ?? rescue(fn () => \App\Models\Draw::published(), null, false);
    $isOpen = \App\Support\Promotion::isOpen();
@endphp
<a class="skip" href="#contenido">Saltar al contenido</a>

<header class="site-header">
    <a class="brand" href="{{ route('home') }}">
        <img class="brand-logo" src="{{ asset('img/logo.svg') }}" alt="{{ config('sorteo.empresa') }}" width="81" height="54">
    </a>
    <nav class="nav" aria-label="Principal">
        @if ($publishedDraw)
            <a href="{{ route('home') }}#ganadores">Ganadores</a>
        @endif
        <a href="{{ route('home') }}#como-participar">Cómo participar</a>
        <a href="{{ route('home') }}#premios">Premios</a>
        @if ($isOpen)
            <a class="btn btn-small" href="{{ route('home') }}#participar">Participar</a>
        @endif
    </nav>
</header>

<main id="contenido">
    @yield('content')
</main>

<footer class="site-footer">
    <div class="wrap footer-grid">
        <div>
            <p class="brand"><img class="brand-logo" src="{{ asset('img/logo.svg') }}" alt="{{ config('sorteo.empresa') }}" width="72" height="48"></p>
            <p class="muted">{{ config('sorteo.titulo') }}. Promoción válida del {{ \App\Support\Promotion::longDate(\App\Support\Promotion::starts()) }} al {{ \App\Support\Promotion::longDate(\App\Support\Promotion::ends()) }}.</p>
        </div>
        <div>
            <p class="footer-title">Información</p>
            <ul class="plain">
                <li><a href="{{ route('terms') }}">Bases y condiciones</a></li>
                <li><a href="{{ route('privacy') }}">Política de privacidad</a></li>
                @if ($publishedDraw)
                    <li><a href="{{ route('home') }}#ganadores">Ganadores</a></li>
                @endif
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
