@extends('layouts.admin')

@section('title', 'Usuarios')

@php use App\Models\User; @endphp

@section('content')
<h1>Usuarios</h1>
<p class="muted">El Administrador usa todo el panel. El Revisor solo ve, aprueba y rechaza participaciones: no exporta, no sortea ni cambia estaciones o usuarios. Para quitarle el acceso a alguien, desactivalo.</p>

<section class="card">
    <h2>Agregar usuario</h2>
    @php $create = $errors->getBag('create'); @endphp
    <form method="post" action="{{ route('admin.users.store') }}" class="filters">
        @csrf
        <div class="field grow">
            <label for="name">Nombre</label>
            <input id="name" name="name" type="text" maxlength="120" required value="{{ $create->any() ? old('name') : '' }}">
        </div>
        <div class="field grow">
            <label for="email">Correo</label>
            <input id="email" name="email" type="email" maxlength="255" required value="{{ $create->any() ? old('email') : '' }}">
        </div>
        <div class="field">
            <label for="role">Rol</label>
            <select id="role" name="role" required>
                @foreach (User::ROLES as $value => $label)
                    <option value="{{ $value }}" @selected(($create->any() ? old('role') : User::REVIEWER) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="password">Contraseña</label>
            <input id="password" name="password" type="password" minlength="12" required autocomplete="new-password" placeholder="Mínimo 12 caracteres">
        </div>
        <div class="filter-actions"><button class="btn" type="submit">Agregar</button></div>
    </form>
    @if ($create->any())<p class="field-error">{{ $create->first() }}</p>@endif
</section>

@if ($errors->any())
    <p class="alert alert-error" role="alert">{{ $errors->first() }}</p>
@endif

<section class="card table-wrap">
    @foreach ($users as $user)
        <form method="post" action="{{ route('admin.users.update', $user) }}" id="us-{{ $user->id }}">
            @csrf @method('patch')
        </form>
    @endforeach
    <table class="table">
        <thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Activo</th><th>Nueva contraseña</th><th></th></tr></thead>
        <tbody>
        @foreach ($users as $user)
            @php $self = $user->is(auth()->user()); @endphp
            <tr>
                <td><input form="us-{{ $user->id }}" name="name" type="text" value="{{ $user->name }}" maxlength="120" required aria-label="Nombre"></td>
                <td><input form="us-{{ $user->id }}" name="email" type="email" value="{{ $user->email }}" maxlength="255" required aria-label="Correo"></td>
                <td>
                    @if ($self)
                        <input form="us-{{ $user->id }}" name="role" type="hidden" value="{{ User::ADMIN }}">
                        {{ $user->roleLabel() }} <span class="muted small">(vos)</span>
                    @else
                        <select form="us-{{ $user->id }}" name="role" aria-label="Rol">
                            @foreach (User::ROLES as $value => $label)
                                <option value="{{ $value }}" @selected($user->role === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    @endif
                </td>
                <td>
                    @if ($self)
                        <input form="us-{{ $user->id }}" name="active" type="hidden" value="1">Sí
                    @else
                        <input form="us-{{ $user->id }}" name="active" type="checkbox" value="1" @checked($user->active) aria-label="Activo">
                    @endif
                </td>
                <td><input form="us-{{ $user->id }}" name="password" type="password" minlength="12" autocomplete="new-password" placeholder="Dejá vacío para no cambiarla" aria-label="Nueva contraseña"></td>
                <td><button form="us-{{ $user->id }}" class="btn btn-ghost btn-small" type="submit">Guardar</button></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</section>
@endsection
