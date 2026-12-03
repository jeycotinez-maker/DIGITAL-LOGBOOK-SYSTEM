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

        <section class="stats-grid" aria-label="Attendance summary" data-auto-refresh="60000">
            <div class="stat"><span>Students Inside</span><strong>{{ number_format($monitorStats['inside']) }}</strong></div>
            <div class="stat stat-green"><span>Students Outside</span><strong>{{ number_format($monitorStats['outside']) }}</strong></div>
            <div class="stat stat-orange"><span>Not Yet Returned <small>(8+ hours)</small></span><strong>{{ number_format($monitorStats['not_returned']) }}</strong></div>
            <div class="stat stat-purple"><span>Total Logs Today</span><strong>{{ number_format($monitorStats['today']) }}</strong></div>
        </section>

        <section class="panel alerts-panel" id="alerts">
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
        </section>

        <details class="staff-daily-panel">
            <summary><strong>Daily Attendance by Batch and Block</strong><span>{{ $isToday ? "Today's records" : 'Selected date: '.$date }}</span></summary>
            @include('dashboards.partials.scholar-groups')
        </details>
    </main>
</div>
@endsection
