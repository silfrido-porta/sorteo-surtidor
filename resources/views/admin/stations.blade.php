@extends('layouts.admin')

@section('title', 'Estaciones')

@section('content')
<h1>Estaciones</h1>
<p class="muted">Las estaciones activas aparecen en el formulario. Una estación con participaciones no se puede borrar: desactivala.</p>

<section class="card">
    <h2>Agregar estación</h2>
    <form method="post" action="{{ route('admin.stations.store') }}" class="filters">
        @csrf
        <div class="field grow">
            <label for="name">Nombre</label>
            <input id="name" name="name" type="text" maxlength="120" required value="{{ old('name') }}">
        </div>
        <div class="field">
            <label for="city">Ciudad</label>
            <input id="city" name="city" type="text" maxlength="120" value="{{ old('city') }}">
        </div>
        <div class="field grow">
            <label for="address">Dirección</label>
            <input id="address" name="address" type="text" maxlength="200" value="{{ old('address') }}">
        </div>
        <div class="filter-actions"><button class="btn" type="submit">Agregar</button></div>
    </form>
    @if ($errors->any())<p class="field-error">{{ $errors->first() }}</p>@endif
</section>

<section class="card table-wrap">
    @foreach ($stations as $station)
        <form method="post" action="{{ route('admin.stations.update', $station) }}" id="st-{{ $station->id }}">
            @csrf @method('patch')
        </form>
    @endforeach
    <table class="table">
        <thead><tr><th>Nombre</th><th>Ciudad</th><th>Dirección</th><th>Activa</th><th class="num">Participaciones</th><th></th></tr></thead>
        <tbody>
        @foreach ($stations as $station)
            <tr>
                <td><input form="st-{{ $station->id }}" name="name" type="text" value="{{ $station->name }}" maxlength="120" required aria-label="Nombre"></td>
                <td><input form="st-{{ $station->id }}" name="city" type="text" value="{{ $station->city }}" maxlength="120" aria-label="Ciudad"></td>
                <td><input form="st-{{ $station->id }}" name="address" type="text" value="{{ $station->address }}" maxlength="200" aria-label="Dirección"></td>
                <td><input form="st-{{ $station->id }}" name="active" type="checkbox" value="1" @checked($station->active) aria-label="Activa"></td>
                <td class="num">{{ $station->entries_count }}</td>
                <td><button form="st-{{ $station->id }}" class="btn btn-ghost btn-small" type="submit">Guardar</button></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</section>
@endsection
