@extends('layouts.public')

@section('title', 'Cargar factura')

@php use App\Support\Promotion; @endphp

@section('content')
<section class="section">
    <div class="wrap narrow">
        <h1>Cargá tu factura</h1>

        @if (session('error'))
            <p class="alert alert-error" role="alert">{{ session('error') }}</p>
        @endif

        @if ($status === 'upcoming')
            <p class="notice">La promoción empieza el {{ Promotion::longDate(Promotion::starts()) }}. Volvé ese día para cargar tu factura.</p>
        @elseif ($status === 'closed')
            <p class="notice">La carga de facturas cerró el {{ Promotion::longDate(Promotion::ends()) }}. El sorteo es el {{ Promotion::longDate(Promotion::drawDate(), true) }}.</p>
        @else
            <p class="section-lead">Facturas de {{ Promotion::gs(Promotion::minAmount()) }} o más, emitidas desde el {{ Promotion::longDate(Promotion::starts()) }}. Todos los campos son obligatorios.</p>

            @if ($errors->any())
                <div class="alert alert-error" role="alert" tabindex="-1" id="errores">
                    <p><strong>Revisá estos datos:</strong></p>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="post" action="{{ route('participate.store') }}" enctype="multipart/form-data" class="form" id="form-participar" novalidate>
                @csrf

                <fieldset>
                    <legend>Tus datos</legend>

                    <div class="field">
                        <label for="full_name">Nombre y apellido</label>
                        <input id="full_name" name="full_name" type="text" autocomplete="name" maxlength="120" required value="{{ old('full_name') }}" @error('full_name') aria-invalid="true" aria-describedby="full_name-error" @enderror>
                        @error('full_name')<p class="field-error" id="full_name-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field-row">
                        <div class="field">
                            <label for="document_number">Cédula de identidad</label>
                            <input id="document_number" name="document_number" type="text" inputmode="numeric" autocomplete="off" maxlength="12" required value="{{ old('document_number') }}" aria-describedby="document_number-hint @error('document_number') document_number-error @enderror" @error('document_number') aria-invalid="true" @enderror>
                            <p class="hint" id="document_number-hint">Sin puntos. Ej: 4567890</p>
                            @error('document_number')<p class="field-error" id="document_number-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="field">
                            <label for="birth_date">Fecha de nacimiento</label>
                            <input id="birth_date" name="birth_date" type="date" autocomplete="bday" required max="{{ now()->subYears(config('sorteo.edad_minima'))->toDateString() }}" value="{{ old('birth_date') }}" aria-describedby="birth_date-hint @error('birth_date') birth_date-error @enderror" @error('birth_date') aria-invalid="true" @enderror>
                            <p class="hint" id="birth_date-hint">Solo mayores de {{ config('sorteo.edad_minima') }} años.</p>
                            @error('birth_date')<p class="field-error" id="birth_date-error">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="field-row">
                        <div class="field">
                            <label for="phone">Celular</label>
                            <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="16" required value="{{ old('phone') }}" aria-describedby="phone-hint @error('phone') phone-error @enderror" @error('phone') aria-invalid="true" @enderror>
                            <p class="hint" id="phone-hint">Te llamamos a este número si ganás.</p>
                            @error('phone')<p class="field-error" id="phone-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="field">
                            <label for="email">Correo electrónico</label>
                            <input id="email" name="email" type="email" autocomplete="email" maxlength="150" required value="{{ old('email') }}" aria-describedby="email-hint @error('email') email-error @enderror" @error('email') aria-invalid="true" @enderror>
                            <p class="hint" id="email-hint">Te enviamos la confirmación.</p>
                            @error('email')<p class="field-error" id="email-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </fieldset>

                <fieldset>
                    <legend>Tu factura</legend>

                    <div class="field">
                        <label for="station_id">Estación donde compraste</label>
                        <select id="station_id" name="station_id" required @error('station_id') aria-invalid="true" aria-describedby="station_id-error" @enderror>
                            <option value="">Elegí una estación</option>
                            @foreach ($stations as $station)
                                <option value="{{ $station->id }}" @selected(old('station_id') == $station->id)>{{ $station->name }}{{ $station->city ? ' · '.$station->city : '' }}</option>
                            @endforeach
                        </select>
                        @error('station_id')<p class="field-error" id="station_id-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field">
                        <label for="invoice_number">Número de factura</label>
                        <input id="invoice_number" name="invoice_number" type="text" inputmode="numeric" autocomplete="off" maxlength="17" placeholder="001-001-0000123" required value="{{ old('invoice_number_raw', old('invoice_number')) }}" aria-describedby="invoice_number-hint @error('invoice_number') invoice_number-error @enderror" @error('invoice_number') aria-invalid="true" @enderror>
                        <p class="hint" id="invoice_number-hint">Son 13 números, arriba a la derecha de la factura.</p>
                        @error('invoice_number')<p class="field-error" id="invoice_number-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field-row">
                        <div class="field">
                            <label for="invoice_date">Fecha de la factura</label>
                            <input id="invoice_date" name="invoice_date" type="date" required min="{{ Promotion::starts()->toDateString() }}" max="{{ now()->toDateString() }}" value="{{ old('invoice_date') }}" @error('invoice_date') aria-invalid="true" aria-describedby="invoice_date-error" @enderror>
                            @error('invoice_date')<p class="field-error" id="invoice_date-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="field">
                            <label for="amount">Monto total (Gs.)</label>
                            <input id="amount" name="amount" type="text" inputmode="numeric" autocomplete="off" maxlength="13" required value="{{ old('amount') ? number_format((int) preg_replace('/\D/', '', old('amount')), 0, ',', '.') : '' }}" aria-describedby="amount-hint @error('amount') amount-error @enderror" @error('amount') aria-invalid="true" @enderror>
                            <p class="hint" id="amount-hint">Mínimo {{ Promotion::gs(Promotion::minAmount()) }}.</p>
                            @error('amount')<p class="field-error" id="amount-error">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="field">
                        <label for="receipt">Foto de la factura</label>
                        <input id="receipt" name="receipt" type="file" accept="image/jpeg,image/png,image/webp" required aria-describedby="receipt-hint @error('receipt') receipt-error @enderror" @error('receipt') aria-invalid="true" @enderror>
                        <p class="hint" id="receipt-hint">Que se lean bien el número, la fecha y el monto. JPG, PNG o WEBP, hasta {{ (int) (config('sorteo.foto_max_kb') / 1024) }} MB.</p>
                        @error('receipt')<p class="field-error" id="receipt-error">{{ $message }}</p>@enderror
                        <img id="receipt-preview" class="receipt-preview" alt="Vista previa de la foto" hidden>
                    </div>
                </fieldset>

                {{-- Campo trampa para robots: oculto para las personas. --}}
                <div class="hp" aria-hidden="true">
                    <label for="website">No completar</label>
                    <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                </div>

                <div class="field check">
                    <input id="terms" name="terms" type="checkbox" value="1" required @checked(old('terms')) @error('terms') aria-invalid="true" aria-describedby="terms-error" @enderror>
                    <label for="terms">Leí y acepto las <a href="{{ route('terms') }}" target="_blank">bases y condiciones</a> y la <a href="{{ route('privacy') }}" target="_blank">política de privacidad</a>.</label>
                    @error('terms')<p class="field-error" id="terms-error">{{ $message }}</p>@enderror
                </div>

                <button class="btn btn-large btn-block" type="submit" data-loading-text="Enviando…">Registrar factura</button>
            </form>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('js/participar.js') }}?v=1" defer></script>
@endpush
