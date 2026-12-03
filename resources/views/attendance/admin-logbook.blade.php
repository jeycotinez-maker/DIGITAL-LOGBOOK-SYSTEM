@extends('layouts.app')
@section('title','Logbook')
@section('content')
<div class="app-shell">
    @include('components.sidebar')
    <main class="dashboard">
        <header class="page-heading">
            <div><div class="eyebrow">CENTER MONITORING</div><h1>Logbook</h1><p>Record attendance for a registered student.</p></div>
        </header>
        <section class="panel admin-logbook-panel">
            <form class="admin-logbook-form" method="POST" action="{{ route('admin.students.logbook.timein') }}" autocomplete="off">
                @csrf
                <label>
                    Student ID Number (PN ID)
                    <input type="text" name="pn_id" maxlength="20" autocomplete="off" required
                        @if($errors->has('pn_id')) aria-invalid="true" aria-describedby="pn-id-error" @endif>
                    @error('pn_id')<span class="field-error" id="pn-id-error" role="alert">{{ $message }}</span>@enderror
                </label>
                <label>
                    Student Block
                    <input type="text" name="block_section" value="{{ old('block_section') }}" maxlength="40" autocomplete="off" required
                        @if($errors->has('block_section')) aria-invalid="true" aria-describedby="block-section-error" @endif>
                    @error('block_section')<span class="field-error" id="block-section-error" role="alert">{{ $message }}</span>@enderror
                </label>
                <label>
                    Student Account Password
                    <input type="password" name="password" autocomplete="new-password" required
                        @if($errors->has('password')) aria-invalid="true" aria-describedby="student-password-error" @endif>
                    @error('password')<span class="field-error" id="student-password-error" role="alert">{{ $message }}</span>@enderror
                </label>
                <div class="admin-logbook-actions">
                    <button class="btn btn-green" type="submit">Log In</button>
                    <button class="btn btn-red" type="submit" formaction="{{ route('admin.students.logbook.timeout') }}">Log Out</button>
                </div>
                @error('attendance')<p class="inline-error" role="alert">{{ $message }}</p>@enderror
            </form>
        </section>
    </main>
</div>
@endsection
