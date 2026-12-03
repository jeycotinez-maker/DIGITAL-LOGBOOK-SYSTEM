@extends('layouts.app')
@section('title','Welcome')
@section('content')
<main class="landing prototype-landing">
    <section class="hero">
        <div class="eyebrow">PASSERELLES NUMÉRIQUES PHILIPPINES</div>
        <h1>Smart Logbook Tracker</h1>
        <p>Track. Monitor. Ensure.</p>
        <div class="hero-actions">
            <a class="btn btn-primary btn-large" href="{{ route('roles','signup') }}">Create an account</a>
            <a class="btn btn-light btn-large" href="{{ route('roles','login') }}">Log in</a>
        </div>
    </section>

    <section class="landing-brand" aria-label="Smart Logbook Tracker branding">
        <aside class="brand-panel">
            <strong>SMART<br>LOGBOOK<br>TRACKER</strong>
            <span>Track. Monitor. Ensure.</span>
        </aside>
    </section>
</main>
@endsection
