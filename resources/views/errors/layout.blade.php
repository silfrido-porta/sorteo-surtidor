@extends('layouts.public')

@section('title', $title)

@section('content')
<section class="error-page">
    <div>
        <h1>{{ $title }}</h1>
        <p class="muted">{{ $message }}</p>
        <a class="btn" href="{{ route('home') }}">Volver al inicio</a>
    </div>
</section>
@endsection
