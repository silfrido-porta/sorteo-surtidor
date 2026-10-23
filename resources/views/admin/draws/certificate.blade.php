<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="robots" content="noindex, nofollow">
    <title>Acta del sorteo {{ $draw->code }}</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v=1">
</head>
<body class="certificate">
<div class="no-print certificate-tools">
    <button class="btn" type="button" data-print>Imprimir o guardar como PDF</button>
</div>

<h1>Acta del sorteo</h1>
<p><strong>{{ config('sorteo.titulo') }}</strong> · {{ config('sorteo.empresa') }}</p>

@unless ($draw->isValid())
    <p class="void-stamp">SORTEO ANULADO · {{ $draw->void_reason }}</p>
@endunless

<table class="table">
    <tr><th>Código del sorteo</th><td>{{ $draw->code }}</td></tr>
    <tr><th>Fecha y hora</th><td>{{ $draw->performed_at->format('d/m/Y H:i:s') }} (hora de Paraguay)</td></tr>
    <tr><th>Realizado por</th><td>{{ $draw->performer?->name }}</td></tr>
    <tr><th>Participaciones en el padrón</th><td>{{ number_format($draw->pool_size, 0, ',', '.') }} (todas las aprobadas al momento del sorteo)</td></tr>
    <tr><th>Hash del padrón (SHA-256)</th><td class="mono">{{ $draw->pool_hash }}</td></tr>
    <tr><th>Semilla aleatoria</th><td class="mono">{{ $draw->seed }}</td></tr>
</table>

<h2>Ganadores</h2>
<table class="table">
    <thead><tr><th>#</th><th>Nombre</th><th>Cédula</th><th>Estación</th><th>Factura</th><th>Código</th></tr></thead>
    <tbody>
    @foreach ($draw->winners as $r)
        <tr><td>{{ $r->position }}</td><td>{{ $r->entry->full_name }}</td><td>{{ $r->entry->document_number }}</td><td>{{ $r->entry->station->name }}</td><td>{{ $r->entry->invoice_number }}</td><td>{{ $r->entry->code }}</td></tr>
    @endforeach
    </tbody>
</table>

<h2>Suplentes</h2>
<table class="table">
    <thead><tr><th>#</th><th>Nombre</th><th>Cédula</th><th>Estación</th><th>Factura</th><th>Código</th></tr></thead>
    <tbody>
    @foreach ($draw->substitutes as $r)
        <tr><td>{{ $r->position }}</td><td>{{ $r->entry->full_name }}</td><td>{{ $r->entry->document_number }}</td><td>{{ $r->entry->station->name }}</td><td>{{ $r->entry->invoice_number }}</td><td>{{ $r->entry->code }}</td></tr>
    @endforeach
    </tbody>
</table>

<h2>Método</h2>
<p>Se tomaron todas las participaciones aprobadas, ordenadas por ID, y se calculó el hash SHA-256 de esa lista. Se generó una semilla de 32 bytes con el generador aleatorio seguro del sistema. Cada participación se ordenó por el valor HMAC-SHA256(semilla, ID), de menor a mayor, y se eligieron en ese orden los ganadores y luego los suplentes, sin repetir cédula. Con el padrón y la semilla, el resultado puede ser reproducido por cualquier persona.</p>

<div class="signatures">
    <div><span></span>Escribano público</div>
    <div><span></span>Representante del organizador</div>
</div>
<script src="{{ asset('js/admin.js') }}?v=1" defer></script>
</body>
</html>
