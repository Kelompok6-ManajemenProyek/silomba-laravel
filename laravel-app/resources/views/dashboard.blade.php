@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Halo, {{ Auth::user()->nama }}!</h1>
            <p class="page-description">
                Anda masuk sebagai {{ strtoupper(Auth::user()->role) }}.
                Dashboard untuk peran ini akan dimigrasikan pada tahap berikutnya.
            </p>
        </div>
    </section>
@endsection
