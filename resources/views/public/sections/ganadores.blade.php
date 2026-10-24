{{-- Ganadores: la home lo muestra solo cuando el sorteo está publicado desde el panel. --}}
@php use App\Support\Promotion; @endphp

<section id="ganadores" class="section section-winners">
    <div class="wrap narrow">
        <p class="eyebrow">Sorteo realizado</p>
        <h2>Ganadores</h2>
        <p class="section-lead">Sorteo realizado el {{ Promotion::longDate($draw->performed_at, true) }} ante escribano público, entre {{ number_format($draw->pool_size, 0, ',', '.') }} facturas verificadas. ¡Felicitaciones! Los vamos a contactar por teléfono para coordinar la entrega.</p>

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
            <h3>Suplentes</h3>
            <p class="muted">Reciben el premio, en este orden, si un ganador no puede ser contactado o no cumple las bases.</p>
            <ol class="alternate-list">
                @foreach ($draw->substitutes as $result)
                    <li>{{ $result->entry->publicName() }} · C.I. {{ $result->entry->maskedDocument() }}</li>
                @endforeach
            </ol>
        @endif

        <p class="muted small">Código de verificación del sorteo: {{ $draw->code }}</p>
    </div>
</section>
