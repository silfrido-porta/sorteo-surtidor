<table class="table">
    <thead><tr><th>#</th><th>Participante</th><th>Cédula</th><th>Celular</th><th>Estación</th><th>Factura</th><th>Código</th></tr></thead>
    <tbody>
    @forelse ($results as $result)
        <tr>
            <td><strong>{{ $result->position }}</strong></td>
            <td>{{ $result->entry->full_name }}</td>
            <td>{{ $result->entry->document_number }}</td>
            <td class="nowrap">{{ $result->entry->phone }}</td>
            <td>{{ $result->entry->station->name }}</td>
            <td class="nowrap">{{ $result->entry->invoice_number }}</td>
            <td><a href="{{ route('admin.entries.show', $result->entry) }}">{{ $result->entry->code }}</a></td>
        </tr>
    @empty
        <tr><td colspan="7" class="muted">Sin resultados.</td></tr>
    @endforelse
    </tbody>
</table>
