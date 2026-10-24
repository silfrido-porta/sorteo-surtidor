@extends('layouts.admin')

@section('title', 'Resumen')

@php
    use App\Support\Promotion;
    $max = max(1, $days->max('count'));
    $statusLabel = ['open' => 'Abierta', 'upcoming' => 'Todavía no empezó', 'closed' => 'Cerrada'][Promotion::status()];
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>Resumen</h1>
        <p class="muted">Promoción: <strong>{{ $statusLabel }}</strong> · del {{ Promotion::starts()->format('d/m/Y') }} al {{ Promotion::ends()->format('d/m/Y') }} · sorteo el {{ Promotion::drawDate()->format('d/m/Y H:i') }}</p>
    </div>
    @if ($pending > 0)
        <a class="btn" href="{{ route('admin.entries.index', ['status' => 'pending']) }}">Revisar {{ $pending }} pendiente{{ $pending === 1 ? '' : 's' }}</a>
    @endif
</div>

<div class="stats">
    <div class="stat"><span>Total cargadas</span><strong>{{ number_format($total, 0, ',', '.') }}</strong></div>
    <div class="stat stat-warn"><span>Pendientes</span><strong>{{ number_format($pending, 0, ',', '.') }}</strong></div>
    <div class="stat stat-ok"><span>Aprobadas (entran al sorteo)</span><strong>{{ number_format($approved, 0, ',', '.') }}</strong></div>
    <div class="stat stat-bad"><span>Rechazadas</span><strong>{{ number_format($rejected, 0, ',', '.') }}</strong></div>
</div>

<div class="grid-2">
    <section class="card">
        <h2>Cargas de los últimos 14 días</h2>
        <div class="bars" role="img" aria-label="Facturas cargadas por día en los últimos 14 días">
            @foreach ($days as $day)
                <div class="bar-col" title="{{ $day['date']->format('d/m') }}: {{ $day['count'] }}">
                    <span class="bar-value">{{ $day['count'] ?: '' }}</span>
                    <span class="bar" data-h="{{ (int) round($day['count'] / $max * 100) }}"></span>
                    <span class="bar-label">{{ $day['date']->format('d/m') }}</span>
                </div>
            @endforeach
        </div>
    </section>

    <section class="card">
        <h2>Por estación</h2>
        <table class="table">
            <thead><tr><th>Estación</th><th class="num">Total</th><th class="num">Pendientes</th><th class="num">Aprobadas</th></tr></thead>
            <tbody>
            @forelse ($byStation as $station)
                <tr>
                    <td><a href="{{ route('admin.entries.index', ['station' => $station->id]) }}">{{ $station->name }}</a></td>
                    <td class="num">{{ $station->entries_count }}</td>
                    <td class="num">{{ $station->pending_count }}</td>
                    <td class="num">{{ $station->approved_count }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">Todavía no hay estaciones cargadas.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
</div>

@if ($draw)
    <p class="alert alert-success">Sorteo realizado: @can('admin')<a href="{{ route('admin.draws.show', $draw) }}">{{ $draw->code }}</a>@else{{ $draw->code }}@endcan{{ $draw->published ? ' · ganadores publicados' : ' · sin publicar' }}</p>
@endif
@endsection
