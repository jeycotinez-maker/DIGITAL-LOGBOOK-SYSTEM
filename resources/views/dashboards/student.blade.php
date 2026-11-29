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
            <span class="status-pill">🔒 Read-only access</span>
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

        <div class="student-dashboard-grid">
            <section class="panel student-activity-panel" id="recent-logbook">
                <div class="panel-head">
                    <div>
                        <h2>Recent Logbook Activity</h2>
                        <p class="muted">Your latest recorded sign-ins and sign-outs.</p>
                    </div>
                    <a href="{{ route('attendance.mine') }}">View all →</a>
                </div>
                <div class="student-event-list">
                    @forelse($events as $event)
                        <div class="student-event-row">
                            <span class="event-arrow {{ $event['type'] === 'IN' ? 'event-arrow-in' : 'event-arrow-out' }}">{{ $event['type'] === 'IN' ? '↓' : '↑' }}</span>
                            <div>
                                <strong>{{ $event['type'] === 'IN' ? 'Time In' : 'Time Out' }}</strong>
                                <span>{{ $event['at']->format('M j, Y · g:i A') }}</span>
                            </div>
                            <span class="badge {{ $event['type'] === 'IN' ? 'badge-green' : 'badge-blue' }}">{{ $event['type'] }}</span>
                        </div>
                    @empty
                        <p class="empty">No logbook activity yet. Use Log Book to record your first Time In.</p>
                    @endforelse
                </div>
                <div class="logbook-action">
                    <button class="btn btn-primary btn-large" type="button" data-dialog-open="logbook-dialog">Open Log Book</button>
                </div>
            </section>

            <section class="panel student-academic-panel" id="academic-info">
                <div class="panel-head"><h2>Your Academic Information</h2></div>
                <dl class="academic-details">
                    <div><dt>Batch Year</dt><dd>{{ auth()->user()->batch_year ?: '—' }}</dd></div>
                    <div><dt>Block / Section</dt><dd>{{ auth()->user()->block_section ?: '—' }}</dd></div>
                    <div><dt>School Year</dt><dd>{{ auth()->user()->school_year ?: ($academicSetting?->school_year ?? '—') }}</dd></div>
                    <div><dt>Semester</dt><dd>{{ auth()->user()->semester ?: ($academicSetting?->semester ?? '—') }}</dd></div>
                </dl>
                <p class="academic-readonly">Academic information is read-only. Contact staff if a correction is needed.</p>
                <a class="btn btn-outline full" href="{{ route('academic.edit') }}">View Academic Information</a>
            </section>
        </div>

        <section class="panel student-history-panel">
            <div class="panel-head">
                <div><h2>Attendance Records</h2><p class="muted">Your latest recorded entry and exit times.</p></div>
                <a href="{{ route('attendance.mine') }}">Full history →</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Date</th><th>Time In</th><th>Time Out</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($recentAttendance as $record)
                            <tr>
                                <td>{{ $record->date?->format('M d, Y') }}</td>
                                <td>{{ $record->time_in?->format('h:i A') ?? '—' }}</td>
                                <td>{{ $record->time_out?->format('h:i A') ?? '—' }}</td>
                                <td><span class="badge {{ $record->time_out ? 'badge-muted' : 'badge-green' }}">{{ $record->time_out ? 'Outside' : 'Inside' }}</span></td>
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
                    <button class="btn btn-red full" type="submit" {{ $openAttendance ? '' : 'disabled' }}>Sign Out</button>
                    @unless($openAttendance)<small class="muted">Sign in before signing out.</small>@endunless
                </form>
            </div>
            <div class="logbook-dialog-footer"><button class="btn btn-outline" type="button" data-dialog-close>Cancel</button></div>
        </dialog>
    </main>
</div>
@endsection
