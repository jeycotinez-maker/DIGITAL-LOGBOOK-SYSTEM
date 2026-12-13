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
                                                <form method="POST" action="{{ route('admin.students.deactivate',$student) }}" onsubmit="return confirm('Deactivate this student account? The student will no longer be able to sign in, and attendance history will be retained.')">
                                                    @csrf
                                                    <button class="btn btn-red btn-sm" type="submit">Deactivate</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endforeach
                </section>
            @empty
                <p class="empty">There are no active student accounts.</p>
            @endforelse
        </section>
    </main>
</div>
@endsection
