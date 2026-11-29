@extends('layouts.app')
@section('title','Social Worker Dashboard')
@section('content')
<div class="app-shell">
    @include('components.sidebar')
    <main class="dashboard">
        <header class="page-heading">
            <div><h1>Social Worker Dashboard</h1><p>Monitor. Ensure. Support.</p></div>
            <span class="status-pill">Live attendance records</span>
        </header>

        <section class="stats-grid" aria-label="Attendance summary">
            <div class="stat"><span>Students Inside</span><strong>{{ number_format($monitorStats['inside']) }}</strong></div>
            <div class="stat stat-green"><span>Students Outside</span><strong>{{ number_format($monitorStats['outside']) }}</strong></div>
            <div class="stat stat-orange"><span>Not Yet Returned <small>(8+ hours)</small></span><strong>{{ number_format($monitorStats['not_returned']) }}</strong></div>
            <div class="stat stat-purple"><span>Total Logs Today</span><strong>{{ number_format($monitorStats['today']) }}</strong></div>
        </section>

        <div class="monitoring-layout">
            <section class="panel monitoring-panel" id="monitoring" data-auto-refresh="60000">
                <div class="panel-head">
                    <div><h2>Real-Time Monitoring</h2><p class="muted">Status is based on each student's latest logbook session.</p></div>
                </div>
                <form class="filter-row monitoring-filters" method="GET" action="{{ route('dashboard.role', ['role'=>'staff']) }}">
                    <label>Batch
                        <select name="batch">
                            <option value="">All batches</option>
                            @foreach($batches as $batch)
                                <option value="{{ $batch }}" @selected(request('batch') === (string) $batch)>{{ $batch }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Student search
                        <input type="search" name="q" value="{{ request('q') }}" placeholder="Name or PN ID">
                    </label>
                    <label>Status
                        <select name="status">
                            <option value="">All statuses</option>
                            <option value="inside" @selected(request('status') === 'inside')>Inside</option>
                            <option value="outside" @selected(request('status') === 'outside')>Outside</option>
                            <option value="not_logged_in" @selected(request('status') === 'not_logged_in')>Not logged in</option>
                            <option value="not_returned" @selected(request('status') === 'not_returned')>Not yet returned</option>
                        </select>
                    </label>
                    <div class="filter-buttons">
                        <button class="btn btn-primary btn-sm" type="submit">Filter</button>
                        <a class="btn btn-light btn-sm" href="{{ request()->fullUrl() }}">Refresh</a>
                        <a class="btn btn-outline btn-sm" href="{{ route('dashboard.role', ['role'=>'staff']) }}">Clear</a>
                    </div>
                </form>
                <p class="monitoring-refresh-note">This view refreshes every minute. Open sessions are marked overdue after eight hours.</p>
                <div class="table-wrap">
                    <table class="monitoring-table">
                        <thead><tr><th>PN ID</th><th>Student</th><th>Batch / Section</th><th>Time In</th><th>Last Time Out</th><th>Status</th><th>Duration</th></tr></thead>
                        <tbody>
                            @forelse($students as $student)
                                @php($last = $student->latestAttendance)
                                <tr>
                                    <td>{{ $student->pn_id ?: '—' }}</td>
                                    <td><a href="{{ route('students.show', $student) }}">{{ $student->name }}</a></td>
                                    <td>{{ $student->batch_year ?: '—' }} / {{ $student->block_section ?: '—' }}</td>
                                    <td>{{ $last?->time_in?->format('g:i A') ?? '—' }}</td>
                                    <td>{{ $student->latestTimeOut?->time_out?->format('g:i A') ?? '—' }}</td>
                                    <td>
                                        @switch($student->dashboard_status)
                                            @case('inside') <span class="badge badge-green">Inside</span> @break
                                            @case('outside') <span class="badge badge-blue">Outside</span> @break
                                            @case('not_returned') <span class="badge badge-warn">Not returned</span> @break
                                            @default <span class="badge badge-muted">Not logged in</span>
                                        @endswitch
                                    </td>
                                    <td>{{ $student->dashboard_duration }}</td>
                                </tr>
                            @empty
                                <tr><td class="empty" colspan="7">No students match these filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="monitoring-footer">
                    <span class="muted">{{ number_format($students->total()) }} students found</span>
                    <div class="pagination">{{ $students->links() }}</div>
                </div>
            </section>

            <aside class="panel alerts-panel" id="alerts">
                <div class="panel-head"><h2>Alerts</h2><span class="alert-count">{{ $monitorStats['not_returned'] }}</span></div>
                <p class="muted">Open sessions with no Time Out after eight hours.</p>
                @forelse($alerts as $student)
                    @php($minutes = intdiv(abs(now()->getTimestamp() - $student->latestAttendance->time_in->getTimestamp()), 60))
                    <a class="alert-item" href="{{ route('students.show', $student) }}">
                        <span class="alert-symbol">!</span>
                        <span><strong>{{ $student->name }}</strong><small>PN ID {{ $student->pn_id }} · Signed in {{ $student->latestAttendance->time_in->format('M j, g:i A') }}</small><small>Open for {{ intdiv($minutes,60) }}h {{ $minutes % 60 }}m</small></span>
                    </a>
                @empty
                    <p class="empty alert-empty">No overdue open sessions.</p>
                @endforelse
                <a class="btn btn-outline full" href="{{ route('attendance.index') }}">All Attendance Records</a>
            </aside>
        </div>

        <details class="staff-daily-panel">
            <summary><strong>Daily Attendance by Batch and Block</strong><span>{{ $isToday ? "Today's records" : 'Selected date: '.$date }}</span></summary>
            @include('dashboards.partials.scholar-groups')
        </details>
    </main>
</div>
@endsection
