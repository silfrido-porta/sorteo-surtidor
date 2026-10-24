@extends('layouts.public')

@section('title', 'Factura registrada')

@section('content')
<section class="section">
    <div class="wrap narrow">
        <div class="success-card" role="status">
            <p class="eyebrow">Listo</p>
            <h1>Tu factura quedó registrada para el sorteo</h1>
            <p>Ya estás participando. No tenés que hacer nada más: te enviamos la confirmación a <strong>{{ $entry->email }}</strong>.</p>

            <dl class="summary">
                <div><dt>Factura</dt><dd>{{ $entry->invoice_number }}</dd></div>
                <div><dt>Estación</dt><dd>{{ $entry->station->name }}</dd></div>
                <div><dt>Monto</dt><dd>{{ $entry->formattedAmount() }}</dd></div>
                <div><dt>N° de registro</dt><dd>{{ $entry->code }}</dd></div>
            </dl>

            <ol class="next-steps">
                <li><strong>Guardá la factura original.</strong> Si salís sorteado, te la pedimos para entregarte el premio.</li>
                <li><strong>Vamos a verificar la factura</strong> con la foto que subiste.</li>
                <li><strong>El sorteo es el {{ \App\Support\Promotion::longDate(\App\Support\Promotion::drawDate(), true) }}.</strong> Si ganás, te llamamos al celular que cargaste.</li>
            </ol>

            <p class="muted small">Si nos escribís por esta factura, mencioná el número de registro y la encontramos más rápido.</p>

            <div class="actions">
                <a class="btn" href="{{ route('home') }}#participar">Cargar otra factura</a>
                <a class="btn btn-ghost" href="{{ route('home') }}">Volver al inicio</a>
            </div>
        </div>
    </div>
</section>
@endsection
