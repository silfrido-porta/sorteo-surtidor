@extends('layouts.admin')

@section('title', 'Sorteo '.$draw->code)

@section('content')
<p><a href="{{ route('admin.draws.index') }}">← Sorteo</a></p>

<div class="page-head">
    <div>
        <h1>Sorteo {{ $draw->code }}
            @if ($draw->isValid())
                <span class="badge badge-approved">Vigente</span>
            @else
                <span class="badge badge-rejected">Anulado</span>
            @endif
        </h1>
        <p class="muted">{{ $draw->performed_at->format('d/m/Y H:i:s') }} · {{ $draw->performer?->name }} · {{ number_format($draw->pool_size, 0, ',', '.') }} participaciones en el padrón</p>
    </div>
    <div class="head-actions">
        <a class="btn btn-ghost" href="{{ route('admin.draws.certificate', $draw) }}" target="_blank">Acta para imprimir</a>
        <a class="btn btn-ghost" href="{{ route('admin.draws.pool', $draw) }}">Descargar padrón</a>
        @if ($draw->isValid())
            <form method="post" action="{{ route('admin.draws.publish', $draw) }}">
                @csrf @method('patch')
                <button class="btn" type="submit">{{ $draw->published ? 'Ocultar del sitio' : 'Publicar ganadores en el sitio' }}</button>
            </form>
        @endif
    </div>
</div>

@unless ($draw->isValid())
    <p class="alert alert-error">Sorteo anulado. Motivo: {{ $draw->void_reason }}</p>
@endunless

<section class="card">
    <h2>Ganadores</h2>
    @include('admin.draws.results', ['results' => $draw->winners])
</section>

<section class="card">
    <h2>Suplentes</h2>
    @include('admin.draws.results', ['results' => $draw->substitutes])
</section>

<section class="card">
    <h2>Datos de verificación</h2>
    <dl class="data mono">
        <div><dt>Hash del padrón (SHA-256)</dt><dd>{{ $draw->pool_hash }}</dd></div>
        <div><dt>Semilla</dt><dd>{{ $draw->seed }}</dd></div>
    </dl>
    <p class="muted small">Con el padrón y la semilla, el resultado se puede reproducir: cada participación se ordena por HMAC-SHA256(semilla, ID) de menor a mayor y se toman en ese orden, sin repetir cédula.</p>
</section>

@if ($draw->isValid())
    <details class="card danger-zone">
        <summary>Anular este sorteo</summary>
        <p>Usalo solo si hubo un error (por ejemplo, se sorteó antes de terminar de revisar). El sorteo anulado queda en el historial con su motivo.</p>
        <form method="post" action="{{ route('admin.draws.void', $draw) }}" class="form">
            @csrf @method('patch')
            <div class="field">
                <label for="reason">Motivo</label>
                <input id="reason" name="reason" type="text" maxlength="255" required>
            </div>
            <button class="btn btn-bad" type="submit">Anular sorteo</button>
        </form>
    </details>
@endif
@endsection
