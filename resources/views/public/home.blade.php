@extends('layouts.public')

@php use App\Support\Promotion; @endphp

@section('content')
<section class="hero" style="border: 4px solid red;">
    <div class="wrap hero-grid">
        <div>
            <p class="eyebrow">{{ config('sorteo.empresa') }} · Promoción</p>
            <h1>{{ config('sorteo.titulo') }}</h1>
            <p class="lead">Cargá tu factura de {{ Promotion::gs(Promotion::minAmount()) }} o más y participá por una de las {{ config('sorteo.premios') }} {{ config('sorteo.premio') }}.</p>

            @if (session('error'))
                <p class="notice" role="alert">{{ session('error') }}</p>
            @endif

            @if ($draw)
                <a class="btn btn-large" href="#ganadores">Ver los ganadores</a>
            @elseif ($status === 'open')
                <a class="btn btn-large" href="#participar">Cargar mi factura</a>
                <p class="hero-note">Te lleva menos de 2 minutos. Tené a mano tu factura y tu cédula.</p>
            @elseif ($status === 'upcoming')
                <p class="notice">La promoción empieza el {{ Promotion::longDate(Promotion::starts()) }}. Volvé ese día para cargar tu factura.</p>
            @else
                <p class="notice">La carga de facturas cerró el {{ Promotion::longDate(Promotion::ends()) }}. El sorteo es el {{ Promotion::longDate(Promotion::drawDate(), true) }} y los ganadores se publican en esta página.</p>
            @endif
        </div>
        <dl class="key-facts">
            <div><dt>Premios</dt><dd>{{ config('sorteo.premios') }} × {{ config('sorteo.premio') }}</dd></div>
            <div><dt>Compra mínima</dt><dd>{{ Promotion::gs(Promotion::minAmount()) }}</dd></div>
            <div><dt>Cargá hasta el</dt><dd>{{ Promotion::longDate(Promotion::ends()) }}</dd></div>
            <div><dt>Sorteo</dt><dd>{{ Promotion::longDate(Promotion::drawDate(), true) }}</dd></div>
        </dl>
    </div>
</section>

@if ($draw)
    @include('public.sections.ganadores')
@endif

@if ($status === 'open')
    @include('public.sections.participar')
@endif

<section id="premios" class="section">
    <div class="wrap">
        <h2>Premios</h2>
        <p class="section-lead">Se sortean {{ config('sorteo.premios') }} {{ config('sorteo.premio') }} entre todas las facturas verificadas.</p>
        <div class="prize-grid">
            @for ($i = 1; $i <= config('sorteo.premios'); $i++)
                <div class="prize">
                    <span class="prize-number">{{ $i }}</span>
                    <span>{{ config('sorteo.premio') }}</span>
                </div>
            @endfor
        </div>
    </div>
</section>

<section id="como-participar" class="section section-alt">
    <div class="wrap">
        <h2>Cómo participar</h2>
        <ol class="steps">
            <li>
                <span class="step-number">1</span>
                <h3>Comprá</h3>
                <p>Comprá en cualquiera de las estaciones adheridas por {{ Promotion::gs(Promotion::minAmount()) }} o más.</p>
            </li>
            <li>
                <span class="step-number">2</span>
                <h3>Cargá tu factura</h3>
                <p>Completá el formulario con tus datos, el número de factura y una foto del comprobante.</p>
            </li>
            <li>
                <span class="step-number">3</span>
                <h3>Guardá la factura</h3>
                <p>Cada factura cuenta como una participación. Si salís sorteado, te pedimos la factura original para entregarte el premio.</p>
            </li>
        </ol>
    </div>
</section>

@if ($stations->isNotEmpty())
<section class="section">
    <div class="wrap">
        <h2>Estaciones adheridas</h2>
        <ul class="station-list">
            @foreach ($stations as $station)
                <li>
                    <strong>{{ $station->name }}</strong>
                    @if ($station->city || $station->address)
                        <span class="muted">{{ collect([$station->address, $station->city])->filter()->join(', ') }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</section>
@endif

<section class="section section-alt">
    <div class="wrap faq">
        <h2>Preguntas frecuentes</h2>
        <details>
            <summary>¿Puedo cargar más de una factura?</summary>
            <p>Sí. Cada factura de {{ Promotion::gs(Promotion::minAmount()) }} o más es una participación. Una misma persona puede ganar un solo premio.</p>
        </details>
        <details>
            <summary>¿Puedo juntar dos facturas chicas?</summary>
            <p>No. Cada factura tiene que ser de {{ Promotion::gs(Promotion::minAmount()) }} o más por sí sola.</p>
        </details>
        <details>
            <summary>¿Cómo sé si mi factura es válida?</summary>
            <p>Al cargarla recibís un correo de confirmación. Nuestro equipo verifica cada factura con la foto antes del sorteo. No tenés que hacer nada más.</p>
        </details>
        <details>
            <summary>¿Cómo se hace el sorteo?</summary>
            <p>Es electrónico, ante escribano público, entre todas las facturas verificadas. Los ganadores se publican en esta página y se los contacta por teléfono.</p>
        </details>
    </div>
</section>
@endsection

@if ($status === 'open')
    @push('scripts')
    <script src="{{ asset('js/participar.js') }}?v=2" defer></script>
    @endpush
@endif
