<x-mail::message>
# ¡Tu factura quedó registrada!

Hola {{ \Illuminate\Support\Str::title(mb_strtolower(strtok($entry->full_name, ' '))) }}, recibimos tu participación en **{{ config('sorteo.titulo') }}**.

Ya estás participando, no tenés que hacer nada más.

<x-mail::panel>
**Factura:** {{ $entry->invoice_number }}<br>
**Estación:** {{ $entry->station->name }}<br>
**Monto:** {{ $entry->formattedAmount() }}<br>
**N° de registro:** {{ $entry->code }}
</x-mail::panel>

- **Guardá la factura original.** Si salís sorteado, te la pedimos para entregarte el premio.
- **Vamos a verificar la factura** con la foto que subiste.
- **El sorteo es el {{ \App\Support\Promotion::longDate(\App\Support\Promotion::drawDate(), true) }}.** Si ganás, te llamamos al celular que cargaste.

Si nos escribís por esta factura, mencioná el número de registro y la encontramos más rápido.

¡Mucha suerte!<br>
{{ config('sorteo.empresa') }}
</x-mail::message>
