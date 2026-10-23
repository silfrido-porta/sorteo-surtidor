@extends('layouts.admin')

@section('title', $entry->code)

@section('content')
<p><a href="{{ route('admin.entries.index') }}">← Participaciones</a></p>

<div class="page-head">
    <div>
        <h1>{{ $entry->code }} <span class="badge badge-{{ $entry->status }}">{{ $entry->statusLabel() }}</span></h1>
        <p class="muted">Cargada el {{ $entry->created_at->format('d/m/Y H:i') }}
            @if ($entry->reviewed_at) · revisada por {{ $entry->reviewer?->name ?? 'usuario eliminado' }} el {{ $entry->reviewed_at->format('d/m/Y H:i') }}@endif
        </p>
    </div>
    @if ($next)
        <a class="btn btn-ghost" href="{{ route('admin.entries.show', $next) }}">Siguiente pendiente →</a>
    @endif
</div>

@if ($samePhoto->isNotEmpty() || $sameInvoice->isNotEmpty() || $sameDocumentCount > 1)
    <div class="alert alert-warn">
        <p><strong>Para revisar con atención:</strong></p>
        <ul>
            @foreach ($samePhoto as $other)
                <li>La misma foto ya se usó en <a href="{{ route('admin.entries.show', $other) }}">{{ $other->code }}</a> (factura {{ $other->invoice_number }}, {{ $other->station->name }}).</li>
            @endforeach
            @foreach ($sameInvoice as $other)
                <li>El mismo número de factura está cargado en otra estación: <a href="{{ route('admin.entries.show', $other) }}">{{ $other->code }}</a> ({{ $other->station->name }}).</li>
            @endforeach
            @if ($sameDocumentCount > 1)
                <li>Esta cédula tiene <a href="{{ route('admin.entries.index', ['q' => $entry->document_number]) }}">{{ $sameDocumentCount }} participaciones</a>. Es válido, solo para tenerlo en cuenta.</li>
            @endif
        </ul>
    </div>
@endif

@if ($entry->status === 'rejected' && $entry->rejection_reason)
    <p class="alert alert-error">Motivo del rechazo: {{ $entry->rejection_reason }}</p>
@endif

<div class="review">
    <section class="card receipt">
        <h2>Foto de la factura</h2>
        <a href="{{ route('admin.entries.receipt', $entry) }}" target="_blank" rel="noopener">
            <img src="{{ route('admin.entries.receipt', $entry) }}" alt="Foto de la factura {{ $entry->invoice_number }}">
        </a>
        <p class="muted small">Tocá la imagen para verla en tamaño completo.</p>
    </section>

    <div>
        <section class="card">
            <h2>Datos a verificar en la foto</h2>
            <dl class="data">
                <div><dt>Estación</dt><dd>{{ $entry->station->name }}</dd></div>
                <div><dt>N° de factura</dt><dd class="big">{{ $entry->invoice_number }}</dd></div>
                <div><dt>Fecha</dt><dd class="big">{{ $entry->invoice_date->format('d/m/Y') }}</dd></div>
                <div><dt>Monto</dt><dd class="big">{{ $entry->formattedAmount() }}</dd></div>
            </dl>
        </section>

        <section class="card">
            <h2>Participante</h2>
            <dl class="data">
                <div><dt>Nombre</dt><dd>{{ $entry->full_name }}</dd></div>
                <div><dt>Cédula</dt><dd>{{ $entry->document_number }}</dd></div>
                <div><dt>Nacimiento</dt><dd>{{ $entry->birth_date->format('d/m/Y') }} ({{ $entry->birth_date->age }} años)</dd></div>
                <div><dt>Celular</dt><dd>{{ $entry->phone }}</dd></div>
                <div><dt>Correo</dt><dd>{{ $entry->email }}</dd></div>
            </dl>
        </section>

        <section class="card">
            <h2>Decisión</h2>
            @if ($entry->status !== 'approved')
                <form method="post" action="{{ route('admin.entries.approve', $entry) }}" class="inline-form">
                    @csrf @method('patch')
                    <input type="hidden" name="next" value="1">
                    <button class="btn btn-ok" type="submit">Aprobar y pasar a la siguiente</button>
                </form>
            @endif

            @if ($entry->status !== 'rejected')
                <form method="post" action="{{ route('admin.entries.reject', $entry) }}" class="reject-form">
                    @csrf @method('patch')
                    <input type="hidden" name="next" value="1">
                    <div class="field">
                        <label for="reason">Motivo del rechazo</label>
                        <select id="reason-preset" data-target="reason" aria-label="Motivos frecuentes">
                            <option value="">Motivos frecuentes…</option>
                            <option>La foto no se lee.</option>
                            <option>El número de factura no coincide con la foto.</option>
                            <option>El monto de la factura es menor al mínimo.</option>
                            <option>La fecha de la factura está fuera de la promoción.</option>
                            <option>La factura no es de la estación indicada.</option>
                            <option>La foto no corresponde a una factura.</option>
                            <option>Factura duplicada.</option>
                        </select>
                        <input id="reason" name="reason" type="text" maxlength="255" value="{{ old('reason') }}" @error('reason') aria-invalid="true" aria-describedby="reason-error" @enderror>
                        @error('reason')<p class="field-error" id="reason-error">{{ $message }}</p>@enderror
                    </div>
                    <button class="btn btn-bad" type="submit">Rechazar</button>
                </form>
            @endif

            @if ($entry->status !== 'pending')
                <form method="post" action="{{ route('admin.entries.reset', $entry) }}" class="inline-form">
                    @csrf @method('patch')
                    <button class="btn btn-ghost btn-small" type="submit">Volver a pendiente</button>
                </form>
            @endif
        </section>
    </div>
</div>
@endsection
