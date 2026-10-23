@extends('layouts.public')

@section('title', 'Bases y condiciones')

@php use App\Support\Promotion; @endphp

@section('content')
<section class="section">
    <div class="wrap narrow prose">
        <h1>Bases y condiciones</h1>
        <p class="muted">{{ config('sorteo.titulo') }} · {{ config('sorteo.empresa') }}</p>

        {{-- IMPORTANTE: este texto es un modelo. El cliente tiene que revisarlo con su asesor legal
             y completar los datos entre corchetes antes de publicar el sitio. --}}

        <h2>1. Organizador</h2>
        <p>La promoción es organizada por [RAZÓN SOCIAL], RUC [NÚMERO], con domicilio en [DIRECCIÓN] (en adelante, "el Organizador"), con autorización de la Comisión Nacional de Juegos de Azar (Conajzar) N° [NÚMERO DE RESOLUCIÓN].</p>

        <h2>2. Vigencia</h2>
        <p>Desde el {{ Promotion::longDate(Promotion::starts(), true) }} hasta el {{ Promotion::longDate(Promotion::ends(), true) }}, en todo el territorio de la República del Paraguay.</p>

        <h2>3. Quiénes pueden participar</h2>
        <p>Personas físicas mayores de {{ config('sorteo.edad_minima') }} años, con cédula de identidad paraguaya o documento válido de residencia. No pueden participar empleados del Organizador ni sus familiares directos.</p>

        <h2>4. Mecánica</h2>
        <p>Por cada factura de compra de {{ Promotion::gs(Promotion::minAmount()) }} o más, emitida en una de las estaciones adheridas dentro del período de vigencia, el participante puede registrar una participación en este sitio, completando sus datos, los datos de la factura y una foto legible del comprobante.</p>
        <p>Cada factura se puede registrar una sola vez. No se pueden sumar facturas de menor monto. El Organizador verificará cada participación y podrá rechazar las que tengan datos incorrectos, fotos ilegibles o facturas que no correspondan a la promoción.</p>

        <h2>5. Premios</h2>
        <p>Se sortean {{ config('sorteo.premios') }} {{ config('sorteo.premio') }} [DETALLAR MARCA, MODELO Y CARACTERÍSTICAS]. Los premios no son canjeables por dinero. Los gastos de [PATENTAMIENTO, SEGURO, ETC.] corren por cuenta de [DEFINIR].</p>

        <h2>6. Sorteo</h2>
        <p>El sorteo se realizará el {{ Promotion::longDate(Promotion::drawDate(), true) }} en [LUGAR], por medio electrónico y ante escribano público, entre todas las participaciones verificadas. Se elegirán {{ config('sorteo.premios') }} ganadores y {{ config('sorteo.suplentes') }} suplentes. Una misma persona no puede ganar más de un premio.</p>

        <h2>7. Comunicación y entrega</h2>
        <p>Los ganadores serán contactados por teléfono y correo dentro de las [48] horas posteriores al sorteo, y publicados en este sitio. Para recibir el premio deberán presentar su cédula y la factura original registrada. Si un ganador no puede ser contactado o no presenta la documentación en [PLAZO], el premio pasará al suplente en orden.</p>

        <h2>8. Datos personales</h2>
        <p>Los datos se tratan según la <a href="{{ route('privacy') }}">política de privacidad</a>.</p>

        <h2>9. Aceptación</h2>
        <p>Participar implica aceptar estas bases. El Organizador podrá resolver cualquier situación no prevista, de acuerdo con la normativa vigente.</p>
    </div>
</section>
@endsection
