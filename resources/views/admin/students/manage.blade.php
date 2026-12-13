@extends('layouts.app')
@section('title','Account Control')
@section('content')
<div class="app-shell">
    @include('components.sidebar')
    <main class="dashboard">
        <header class="page-heading">
            <div>
                <div class="eyebrow">ADMINISTRATION</div>
                <h1>Account Control</h1>
                <p>Active student accounts grouped by batch and section.</p>
            </div>
        </header>
        <section class="panel">
            <p class="muted">Deactivating an account prevents sign-in and removes it from active student lists. Attendance and audit history are retained.</p>
            @forelse($studentsByBatchAndSection as $batch => $sections)
                <section class="panel">
                    <div class="panel-head"><h2>Batch {{ $batch }}</h2></div>
                    @foreach($sections as $section => $students)
                        <div class="panel-head">
                            <h3>Section {{ $section }}</h3>
                            <span class="badge badge-muted">{{ $students->count() }} students</span>
                        </div>
                        <div class="table-wrap">
                            <table class="student-account-table">
                                <thead><tr><th>PN ID</th><th>Student</th><th>Email</th><th>Action</th></tr></thead>
                                <tbody>
                                    @foreach($students as $student)
                                        <tr>
                                            <td>{{ $student->pn_id ?? '—' }}</td>
                                            <td>{{ $student->name }}</td>
                                            <td>{{ $student->email }}</td>
                                            <td>
                                                <button class="btn btn-red btn-sm" type="button" data-dialog-open="deactivate-dialog-{{ $student->id }}" aria-haspopup="dialog">Deactivate</button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @foreach($students as $student)
                            <dialog class="logbook-dialog account-deactivate-dialog" id="deactivate-dialog-{{ $student->id }}" aria-labelledby="deactivate-title-{{ $student->id }}">
                                <div class="logbook-dialog-head">
                                    <div>
                                        <div class="eyebrow">ACCOUNT CONTROL</div>
                                        <h2 id="deactivate-title-{{ $student->id }}">Confirm Deactivation</h2>
                                        <p class="muted">Deactivate {{ $student->name }}’s account? They will no longer be able to sign in. Their attendance will remain in Logbook History.</p>
                                    </div>
                                    <button class="dialog-close" type="button" aria-label="Close" data-dialog-close>&times;</button>
                                </div>
                                <div class="account-deactivate-actions">
                                    <button class="btn btn-outline" type="button" data-dialog-close>No, go back</button>
                                    <form method="POST" action="{{ route('admin.students.deactivate',$student) }}">
                                        @csrf
                                        <button class="btn btn-red" type="submit">Yes, deactivate</button>
                                    </form>
                                </div>
                            </dialog>
                        @endforeach
                    @endforeach
                </section>
            @empty
                <p class="empty">There are no active student accounts.</p>
            @endforelse
        </section>
    </main>
</div>
@endsection
