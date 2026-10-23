<x-mail::message>
# ¡Tu factura quedó registrada!

Hola {{ \Illuminate\Support\Str::title(mb_strtolower(strtok($entry->full_name, ' '))) }}, recibimos tu participación en **{{ config('sorteo.titulo') }}**.

<x-mail::panel>
**Código de participación:** {{ $entry->code }}<br>
**Factura:** {{ $entry->invoice_number }}<br>
**Estación:** {{ $entry->station->name }}<br>
**Monto:** {{ $entry->formattedAmount() }}
</x-mail::panel>

Nuestro equipo va a verificar la factura con la foto que subiste. Guardá la factura original: si salís sorteado, te la vamos a pedir para entregarte el premio.

El sorteo se realiza el {{ \App\Support\Promotion::longDate(\App\Support\Promotion::drawDate(), true) }}.

¡Mucha suerte!<br>
{{ config('sorteo.empresa') }}
</x-mail::message>
