@extends('layouts.admin')

@section('title', 'Actividad')

@section('content')
<h1>Actividad</h1>
<p class="muted">Registro de cada acción en el panel. No se puede editar ni borrar desde el sitio.</p>

<div class="card table-wrap">
    <table class="table">
        <thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Detalle</th><th>IP</th></tr></thead>
        <tbody>
        @forelse ($logs as $log)
            <tr>
                <td class="nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                <td>{{ $log->user?->name ?? '—' }}</td>
                <td>{{ $log->label() }}</td>
                <td class="small">
                    @foreach ((array) $log->details as $key => $value)
                        <span class="muted">{{ $key }}:</span> {{ is_array($value) ? json_encode(array_filter($value), JSON_UNESCAPED_UNICODE) : $value }}@if (! $loop->last) · @endif
                    @endforeach
                </td>
                <td class="small">{{ $log->ip_address }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">Sin actividad todavía.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $logs->links() }}
@endsection
