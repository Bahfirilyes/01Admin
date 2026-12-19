@extends('layouts.app', ['title' => 'Produit indisponible'])
@section('content')
<div class="card p-8">
    <h1 class="text-2xl font-extrabold text-navy">Produit indisponible</h1>
    <p class="mt-3 text-muted">{{ $message }}</p>
    <a class="btn mt-6" href="{{ url()->current() }}">Réessayer</a>
</div>
@endsection
