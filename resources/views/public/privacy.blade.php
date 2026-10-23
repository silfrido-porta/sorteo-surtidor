@extends('layouts.public')

@section('title', 'Política de privacidad')

@section('content')
<section class="section">
    <div class="wrap narrow prose">
        <h1>Política de privacidad</h1>

        {{-- Modelo para revisar con el asesor legal del cliente antes de publicar. --}}

        <h2>Qué datos pedimos</h2>
        <p>Nombre y apellido, número de cédula, fecha de nacimiento, celular, correo electrónico, estación de compra, número, fecha y monto de la factura, y una foto del comprobante.</p>

        <h2>Para qué los usamos</h2>
        <ul>
            <li>Verificar que cada participación cumpla las bases.</li>
            <li>Realizar el sorteo y contactar a los ganadores.</li>
            <li>Publicar a los ganadores con datos parciales (nombre e inicial del apellido, y los últimos números de la cédula).</li>
        </ul>
        <p>No vendemos ni cedemos los datos a terceros. [Si el cliente quiere usar los datos para futuras promociones, agregar aquí la autorización expresa.]</p>

        <h2>Cómo los cuidamos</h2>
        <p>El sitio funciona con conexión segura (https). Las fotos de las facturas se guardan en un área privada del servidor a la que solo accede el personal autorizado, con usuario y contraseña. Cada acción del personal queda registrada.</p>

        <h2>Cuánto tiempo los guardamos</h2>
        <p>Hasta [PLAZO, por ejemplo 6 meses] después del sorteo, salvo que una norma exija conservarlos por más tiempo.</p>

        <h2>Tus derechos</h2>
        <p>Podés pedir acceder, corregir o eliminar tus datos escribiendo a {{ config('sorteo.contacto.email') ?: '[CORREO DE CONTACTO]' }}.</p>

        <p class="muted">Responsable: [RAZÓN SOCIAL], RUC [NÚMERO].</p>
    </div>
</section>
@endsection
