@extends('layouts.admin')

@section('title', 'Ingresar')

@section('content')
<div class="login">
    <h1>Panel del sorteo</h1>
    <p class="muted">{{ config('sorteo.empresa') }} · Acceso restringido</p>

    <form method="post" action="{{ route('admin.login.store') }}" class="card form">
        @csrf
        <div class="field">
            <label for="email">Correo</label>
            <input id="email" name="email" type="email" autocomplete="username" required autofocus value="{{ old('email') }}" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email')<p class="field-error" id="email-error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="password">Contraseña</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            {{-- Oculto hasta que cargue admin.js, que es el que lo hace funcionar. --}}
            <label class="show-password" hidden>
                <input type="checkbox" data-show-password="password"> Mostrar contraseña
            </label>
        </div>
        <button type="submit" class="btn btn-block">Ingresar</button>
    </form>
</div>
@endsection
