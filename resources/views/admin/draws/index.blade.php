@extends('layouts.admin')

@section('title', 'Sorteo')

@section('content')
<h1>Sorteo</h1>

@if ($current)
    <section class="card">
        <h2>Sorteo vigente: {{ $current->code }}</h2>
        <p class="muted">Realizado el {{ $current->performed_at->format('d/m/Y H:i:s') }} por {{ $current->performer?->name }} entre {{ number_format($current->pool_size, 0, ',', '.') }} participaciones aprobadas.
            {{ $current->published ? 'Los ganadores están publicados en el sitio.' : 'Los ganadores todavía no están publicados.' }}</p>
        <a class="btn" href="{{ route('admin.draws.show', $current) }}">Ver resultado y acta</a>
    </section>
@else
    <section class="card draw-box">
        <h2>Realizar el sorteo</h2>
        <ul class="checklist">
            <li><strong>{{ number_format($approved, 0, ',', '.') }}</strong> participaciones aprobadas entran al sorteo.</li>
            <li>Se eligen <strong>{{ config('sorteo.premios') }} ganadores</strong> y <strong>{{ config('sorteo.suplentes') }} suplentes</strong>. Una misma cédula no puede salir dos veces.</li>
            @if ($pending > 0)
                <li class="warn">Hay <a href="{{ route('admin.entries.index', ['status' => 'pending']) }}">{{ $pending }} participaciones pendientes</a>: no entran al sorteo si no las revisás antes.</li>
            @endif
            <li>Hacelo en presencia del escribano, con la pantalla a la vista. El resultado queda guardado y no se puede modificar: solo anular, con motivo, y queda registrado.</li>
        </ul>

        @if ($approved === 0)
            <p class="alert alert-warn">Todavía no hay participaciones aprobadas.</p>
        @else
            <form method="post" action="{{ route('admin.draws.store') }}" class="form draw-form">
                @csrf
                <div class="field">
                    <label for="password">Tu contraseña</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    @error('password')<p class="field-error" id="password-error">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label for="confirm">Escribí SORTEAR para confirmar</label>
                    <input id="confirm" name="confirm" type="text" autocomplete="off" required @error('confirm') aria-invalid="true" aria-describedby="confirm-error" @enderror>
                    @error('confirm')<p class="field-error" id="confirm-error">{{ $message }}</p>@enderror
                </div>
                <button class="btn btn-large" type="submit">Realizar sorteo</button>
            </form>
        @endif
    </section>
@endif

@if ($history->isNotEmpty())
    <section class="card">
        <h2>Historial</h2>
        <table class="table">
            <thead><tr><th>Código</th><th>Fecha</th><th>Realizado por</th><th class="num">Padrón</th><th>Estado</th></tr></thead>
            <tbody>
            @foreach ($history as $draw)
                <tr>
                    <td><a href="{{ route('admin.draws.show', $draw) }}">{{ $draw->code }}</a></td>
                    <td>{{ $draw->performed_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $draw->performer?->name }}</td>
                    <td class="num">{{ number_format($draw->pool_size, 0, ',', '.') }}</td>
                    <td>
                        @if ($draw->isValid())
                            <span class="badge badge-approved">Vigente</span>
                        @else
                            <span class="badge badge-rejected">Anulado</span> <span class="muted small">{{ $draw->void_reason }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>
@endif
@endsection
