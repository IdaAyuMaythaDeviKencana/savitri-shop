@extends('layouts.app')

@section('title', $judul)

@section('content')
<div class="container py-5">
    <h1 class="h4">{{ $judul }}</h1>
    <p>Masuk sebagai <strong>{{ auth()->user()->nama }}</strong> (role: {{ auth()->user()->role }})</p>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn btn-outline-dark">Keluar</button>
    </form>
</div>
@endsection