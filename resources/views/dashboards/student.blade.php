@extends('layouts.app')
@section('title','Student Dashboard')
@section('content')
<div class="app-shell">
    @include('components.sidebar')
    <main class="dashboard">
        <header class="page-heading">
            <div>
                <h1>Student Dashboard</h1>
                <p>View your records, anytime.</p>
            </div>
        </header>

        <section class="panel student-profile-panel">
            <div class="student-avatar" aria-hidden="true">{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
            <div class="student-profile-copy">
                <span class="eyebrow">YOUR ACCOUNT</span>
                <h2>{{ auth()->user()->name }}</h2>
                <p><strong>PN ID:</strong> {{ auth()->user()->pn_id ?: 'Not assigned' }}</p>
                <p><strong>Email:</strong> {{ auth()->user()->email }}</p>
                <p><strong>Batch:</strong> {{ auth()->user()->batch_year ?: '—' }} &nbsp;·&nbsp; <strong>Section:</strong> {{ auth()->user()->block_section ?: '—' }}</p>
            </div>
            <span class="profile-readonly">🔒 Read-only</span>
        </section>

        <section class="panel student-history-panel">
            <div class="panel-head">
                <div><h2>Attendance Records</h2><p class="muted">Your latest recorded entry and exit times.</p></div>
                <a href="{{ route('attendance.index') }}">Full history →</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Date</th><th>Time In</th><th>Time Out</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($recentAttendance as $record)
                            <tr>
                                <td>{{ $record->date?->format('M d, Y') ?? '—' }}</td>
                                <td><div class="attendance-times">@forelse($record->time_ins as $timeIn)<span>{{ $timeIn->timezone(config('app.display_timezone'))->format('h:i A') }}</span>@empty—@endforelse</div></td>
                                <td><div class="attendance-times">@forelse($record->time_outs as $timeOut)<span>{{ $timeOut->timezone(config('app.display_timezone'))->format('h:i A') }}</span>@empty—@endforelse</div></td>
                                <td>
                                    @if($record->status === 'complete')
                                        <span class="badge badge-muted">Complete</span>
                                    @elseif($record->status === 'outside')
                                        <span class="badge badge-muted">Outside</span>
                                    @else
                                        <span class="badge badge-green">Inside</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty">No attendance records yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <dialog class="logbook-dialog" id="logbook-dialog" aria-labelledby="logbook-title">
            <div class="logbook-dialog-head">
                <div><div class="eyebrow">ATTENDANCE</div><h2 id="logbook-title">Log Book</h2><p class="muted">Choose an action to record your attendance.</p></div>
                <button class="dialog-close" type="button" aria-label="Close" data-dialog-close>&times;</button>
            </div>
            <div class="logbook-actions">
                <form method="POST" action="{{ route('attendance.timein') }}" class="logbook-choice">
                    @csrf
                    <span class="logbook-icon logbook-icon-in">↓</span><h3>Time In</h3><p>Record your arrival at the center.</p>
                    <button class="btn btn-green full" type="submit" {{ $openAttendance ? 'disabled' : '' }}>Sign In</button>
                    @if($openAttendance)<small class="muted">You are currently signed in.</small>@endif
                </form>
                <form method="POST" action="{{ route('attendance.timeout') }}" class="logbook-choice">
                    @csrf
                    <span class="logbook-icon logbook-icon-out">↑</span><h3>Time Out</h3><p>Record your departure from the center.</p>
                    <button class="btn btn-red full" type="submit" {{ $canTimeOut ? '' : 'disabled' }}>Sign Out</button>
                    @if(!$openAttendance && !$canTimeOut)<small class="muted">Complete a Log In and Log Out cycle before logging out again.</small>@endif
                </form>
            </div>
            <div class="logbook-dialog-footer"><button class="btn btn-outline" type="button" data-dialog-close>Cancel</button></div>
        </dialog>
    </main>
</div>
@endsection
