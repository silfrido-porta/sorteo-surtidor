@extends('layouts.public')

@section('title', 'Ganadores')

@php use App\Support\Promotion; @endphp

@section('content')
<section class="section">
    <div class="wrap narrow">
        <h1>Ganadores</h1>

        @if (! $draw)
            <p class="notice">El sorteo se realiza el {{ Promotion::longDate(Promotion::drawDate(), true) }}. Los ganadores se publican en esta página.</p>
        @else
            <p class="section-lead">Sorteo realizado el {{ Promotion::longDate($draw->performed_at, true) }} ante escribano público, entre {{ number_format($draw->pool_size, 0, ',', '.') }} facturas verificadas.</p>

            <ol class="winner-list">
                @foreach ($draw->winners as $result)
                    <li>
                        <span class="winner-position">{{ $result->position }}</span>
                        <span>
                            <strong>{{ $result->entry->publicName() }}</strong>
                            <span class="muted">C.I. {{ $result->entry->maskedDocument() }} · {{ $result->entry->station->name }}</span>
                        </span>
                    </li>
                @endforeach
            </ol>

            @if ($draw->substitutes->isNotEmpty())
                <h2>Suplentes</h2>
                <p class="muted">Reciben el premio, en este orden, si un ganador no puede ser contactado o no cumple las bases.</p>
                <ol class="alternate-list">
                    @foreach ($draw->substitutes as $result)
                        <li>{{ $result->entry->publicName() }} · C.I. {{ $result->entry->maskedDocument() }}</li>
                    @endforeach
                </ol>
            @endif

            <p class="muted small">Código de verificación del sorteo: {{ $draw->code }}</p>
        @endif
    </div>
</section>
@endsection
