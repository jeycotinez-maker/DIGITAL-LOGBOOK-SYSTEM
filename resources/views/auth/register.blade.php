@extends('layouts.app')
@section('title',ucfirst($role).' registration')
@section('content')
<main class="auth-wrap">
    <a class="back-link" href="{{ route('roles','signup') }}" aria-label="Change account type" title="Change account type"><span aria-hidden="true">&lt;</span></a>
    <section class="auth-card">
        <div class="eyebrow">{{ strtoupper($role) }} ACCOUNT</div>
        <h1>Create your {{ $role }} account</h1>
        <p class="muted">{{ $role === 'student' ? 'Enter your information. Your PN ID will be generated automatically.' : 'Enter your name, email, and password to register.' }}</p>
        <form method="POST" action="{{ route('register.submit') }}" class="form-stack">
            @csrf
            <input type="hidden" name="role" value="{{ $role }}">
            <label>Full name
                <input name="name" value="{{ old('name') }}" required>
            </label>
            <label>Official email
                <input type="email" name="email" value="{{ old('email') }}" required>
                <small class="muted">Use @passerellesnumeriques.org with no more than 6 characters before @.</small>
            </label>
            @if($role === 'student')
                <div class="form-two">
                    <label>Batch year
                        <input name="batch_year" value="{{ old('batch_year',date('Y')) }}" inputmode="numeric" maxlength="4" required>
                    </label>
                    <label>Block section
                        <input name="block_section" value="{{ old('block_section') }}" required>
                    </label>
                </div>
                <div class="form-two">
                    <label>School year
                        <input name="school_year" value="{{ old('school_year','2026-2027') }}" required>
                    </label>
                    <label>Semester
                        <select name="semester" required>
                            <option value="1st Semester">1st Semester</option>
                            <option value="2nd Semester">2nd Semester</option>
                            <option value="Summer">Summer</option>
                        </select>
                    </label>
                </div>
            @endif
            <label>Password
                <input type="password" name="password" required
                    @if($role === 'student') minlength="4" maxlength="4" @else minlength="8" @endif>
                @if($role === 'student')
                    <small class="muted">Use exactly 4 characters, such as letters, numbers, or symbols.</small>
                @endif
            </label>
            <label>Confirm password
                <input type="password" name="password_confirmation" required
                    @if($role === 'student') minlength="4" maxlength="4" @else minlength="8" @endif>
            </label>
            <button class="btn btn-primary full">Register</button>
        </form>
        <p class="form-foot">Already registered? <a href="{{ route('login') }}">Log in</a></p>
    </section>
</main>
@endsection
