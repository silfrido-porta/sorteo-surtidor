@extends('layouts.public')

@section('title', 'Factura registrada')

@section('content')
<section class="section">
    <div class="wrap narrow">
        <div class="success-card" role="status">
            <p class="eyebrow">Listo</p>
            <h1>Tu factura quedó registrada para el sorteo</h1>
            <p>Guardá este código. También te lo enviamos a <strong>{{ $entry->email }}</strong>.</p>
            <p class="entry-code">{{ $entry->code }}</p>

            <dl class="summary">
                <div><dt>Factura</dt><dd>{{ $entry->invoice_number }}</dd></div>
                <div><dt>Estación</dt><dd>{{ $entry->station->name }}</dd></div>
                <div><dt>Monto</dt><dd>{{ $entry->formattedAmount() }}</dd></div>
            </dl>

            <p class="muted">Vamos a verificar la factura con la foto que subiste. Guardá la factura original: si salís sorteado, te la vamos a pedir.</p>

            <div class="actions">
                <a class="btn" href="{{ route('participate') }}">Cargar otra factura</a>
                <a class="btn btn-ghost" href="{{ route('home') }}">Volver al inicio</a>
            </div>
        </div>
    </div>
</section>
@endsection
