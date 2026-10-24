@extends('layouts.admin')

@section('title', 'Participaciones')

@php use App\Models\Entry; @endphp

@section('content')
<div class="page-head">
    <h1>Participaciones</h1>
    @can('admin')
        <a class="btn btn-ghost" href="{{ route('admin.entries.export', request()->query()) }}">Exportar a Excel (CSV)</a>
    @endcan
</div>

<form method="get" class="filters card" role="search">
    <div class="field grow">
        <label for="q">Buscar</label>
        <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Nombre, cédula, n° de factura, código o correo">
    </div>
    <div class="field">
        <label for="station">Estación</label>
        <select id="station" name="station">
            <option value="">Todas</option>
            @foreach ($stations as $station)
                <option value="{{ $station->id }}" @selected(($filters['station'] ?? '') == $station->id)>{{ $station->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="status">Estado</label>
        <select id="status" name="status">
            <option value="">Todos</option>
            @foreach (Entry::STATUSES as $value => $label)
                <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="from">Desde</label>
        <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}">
    </div>
    <div class="field">
        <label for="to">Hasta</label>
        <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}">
    </div>
    <div class="filter-actions">
        <button class="btn" type="submit">Filtrar</button>
        @if (array_filter($filters))
            <a href="{{ route('admin.entries.index') }}">Limpiar</a>
        @endif
    </div>
</form>

<p class="muted">{{ number_format($entries->total(), 0, ',', '.') }} resultado{{ $entries->total() === 1 ? '' : 's' }}</p>

<div class="card table-wrap">
    <table class="table">
        <thead>
        <tr>
            <th>Código</th>
            <th>Cargada</th>
            <th>Participante</th>
            <th>Estación</th>
            <th>Factura</th>
            <th class="num">Monto</th>
            <th>Estado</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($entries as $entry)
            <tr>
                <td><a href="{{ route('admin.entries.show', $entry) }}">{{ $entry->code }}</a></td>
                <td class="nowrap">{{ $entry->created_at->format('d/m/Y H:i') }}</td>
                <td>{{ $entry->full_name }}<br><span class="muted small">C.I. {{ $entry->document_number }}</span></td>
                <td>{{ $entry->station->name }}</td>
                <td class="nowrap">{{ $entry->invoice_number }}</td>
                <td class="num nowrap">{{ number_format($entry->amount, 0, ',', '.') }}</td>
                <td><span class="badge badge-{{ $entry->status }}">{{ $entry->statusLabel() }}</span></td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">No hay participaciones con estos filtros.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $entries->links() }}
@endsection
