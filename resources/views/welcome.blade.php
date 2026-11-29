@extends('layouts.app')
@section('title','Welcome')
@section('content')
<main class="landing prototype-landing">
    <section class="hero">
        <div class="eyebrow">PASSERELLES NUMÉRIQUES PHILIPPINES</div>
        <div class="hero-logo">PN</div>
        <h1>Smart Logbook Tracker</h1>
        <p>Track. Monitor. Ensure.</p>
        <div class="hero-actions">
            <a class="btn btn-primary btn-large" href="{{ route('roles','signup') }}">Create an account</a>
            <a class="btn btn-light btn-large" href="{{ route('roles','login') }}">Log in</a>
        </div>
    </section>

    <section class="landing-brand" aria-label="Smart Logbook Tracker branding">
        <aside class="brand-panel">
            <svg class="brand-book" viewBox="0 0 96 76" aria-hidden="true">
                <path d="M48 18C36 7 19 8 6 13v48c15-5 30-4 42 5 12-9 27-10 42-5V13c-13-5-30-6-42 5Z" fill="none" stroke="currentColor" stroke-width="4" stroke-linejoin="round"/>
                <path d="M48 18v48M16 25c9-2 17-1 24 3M16 37c9-2 17-1 24 3M56 28c7-4 15-5 24-3M56 40c7-4 15-5 24-3" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
            </svg>
            <strong>SMART<br>LOGBOOK<br>TRACKER</strong>
            <span>Track. Monitor. Ensure.</span>
        </aside>
    </section>
</main>
@endsection
