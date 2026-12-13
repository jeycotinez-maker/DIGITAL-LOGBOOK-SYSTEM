@extends('layouts.app')
@section('title','Administrator Dashboard')
@section('content')
<div class="app-shell">
    @include('components.sidebar')
    <main class="dashboard admin-dashboard">
        <header class="page-heading">
            <div>
                <div class="eyebrow">SYSTEM ADMINISTRATION</div>
                <h1>Administrator Dashboard</h1>
                <p>Manage. Configure. Analyze.</p>
            </div>
            <span class="status-pill">Administrator access</span>
        </header>

        <section class="stats-grid" aria-label="System overview">
            <div class="stat"><span>Total Students</span><strong>{{ number_format($totalStudents) }}</strong></div>
            <div class="stat"><span>Registered Accounts</span><strong>{{ number_format($totalAccounts) }}</strong></div>
            <div class="stat"><span>Today's Logbook Sessions</span><strong>{{ number_format($todayLogs) }}</strong></div>
            <div class="stat stat-orange"><span>Sessions Completed Today</span><strong>{{ $completionRate === null ? '—' : $completionRate.'%' }}</strong></div>
        </section>

        <div class="admin-analysis-grid">
            <section class="panel chart-panel">
                <div class="panel-head">
                    <div><h2>Student Logbook Use</h2><p class="muted">Today’s students with logbook activity.</p></div>
                </div>
                @php
                    $chartMax = max(1, $usedLogbookToday, $notUsedLogbookToday);
                    $chartBottom = 170;
                    $chartHeight = 125;
                    $usedBarHeight = ($usedLogbookToday / $chartMax) * $chartHeight;
                    $notUsedBarHeight = ($notUsedLogbookToday / $chartMax) * $chartHeight;
                    $usedBarTop = $chartBottom - $usedBarHeight;
                    $notUsedBarTop = $chartBottom - $notUsedBarHeight;
                @endphp
                <div class="chart-wrap">
                    <svg class="attendance-chart" viewBox="0 0 530 220" role="img" aria-labelledby="logbook-chart-title logbook-chart-description">
                        <title id="logbook-chart-title">Student logbook use today</title>
                        <desc id="logbook-chart-description">{{ $usedLogbookToday }} students used the logbook today; {{ $notUsedLogbookToday }} students did not.</desc>
                        <line x1="70" y1="45" x2="460" y2="45" class="chart-grid-line"/>
                        <line x1="70" y1="85" x2="460" y2="85" class="chart-grid-line"/>
                        <line x1="70" y1="125" x2="460" y2="125" class="chart-grid-line"/>
                        <line x1="70" y1="{{ $chartBottom }}" x2="460" y2="{{ $chartBottom }}" class="chart-grid-line"/>
                        <rect x="150" y="{{ $usedBarTop }}" width="90" height="{{ $usedBarHeight }}" rx="6" class="chart-bar-used"/>
                        <rect x="290" y="{{ $notUsedBarTop }}" width="90" height="{{ $notUsedBarHeight }}" rx="6" class="chart-bar-not-used"/>
                        <text x="195" y="{{ max(32, $usedBarTop - 10) }}" text-anchor="middle" class="chart-value">{{ number_format($usedLogbookToday) }}</text>
                        <text x="335" y="{{ max(32, $notUsedBarTop - 10) }}" text-anchor="middle" class="chart-value">{{ number_format($notUsedLogbookToday) }}</text>
                        <text x="195" y="194" text-anchor="middle" class="chart-category">Used Logbook</text>
                        <text x="335" y="194" text-anchor="middle" class="chart-category">Did Not Logbook</text>
                    </svg>
                </div>
            </section>
            <section class="panel">
                <div class="panel-head"><h2>Quick Actions</h2></div>
                <div class="admin-quick-actions">
                    <a class="action-card" href="{{ route('students.index') }}"><span>♙</span><strong>Manage Students</strong><small>Student accounts and records</small></a>
                    <a class="action-card" href="{{ route('settings.academic') }}"><span>⚙</span><strong>System Settings</strong><small>Manage academic information</small></a>
                </div>
            </section>
        </div>

        <section class="panel current-status-panel" aria-label="Current student status">
            <div class="panel-head"><div><h2>Current Student Status</h2><p class="muted">Based on each student's latest logbook session.</p></div></div>
            <div class="status-summary">
                <span><i class="status-dot status-inside"></i>{{ number_format($inside) }} Inside</span>
                <span><i class="status-dot status-outside"></i>{{ number_format($outside) }} Outside</span>
                <span><i class="status-dot status-overdue"></i>{{ number_format($notReturned) }} Not Yet Returned</span>
                <span><i class="status-dot status-unlogged"></i>{{ number_format($notLoggedIn) }} Not Logged In</span>
            </div>
        </section>

        <section class="panel">
            <div class="panel-head admin-panel-head">
                <div>
                    <h2>Student Logbook</h2>
                    <p class="muted">Attendance status reflects each student’s latest logbook entry.</p>
                </div>
            </div>
            <form class="filter-row admin-filter-row" method="GET" action="{{ route('dashboard.role', ['role' => 'admin']) }}">
                <label>
                    Search name or PN ID
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Name or PN ID">
                </label>
                <label>
                    Batch
                    <select name="batch">
                        <option value="">All batches</option>
                        @foreach($batches as $batch)
                            <option value="{{ $batch }}" @selected(request('batch') === (string) $batch)>{{ $batch }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    Section
                    <select name="section">
                        <option value="">All sections</option>
                        @foreach($sections as $section)
                            <option value="{{ $section }}" @selected(request('section') === (string) $section)>{{ $section }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    Status
                    <select name="status">
                        <option value="">All statuses</option>
                        <option value="inside" @selected(request('status') === 'inside')>Inside</option>
                        <option value="outside" @selected(request('status') === 'outside')>Outside</option>
                        <option value="not_logged_in" @selected(request('status') === 'not_logged_in')>Not logged in</option>
                        <option value="not_returned" @selected(request('status') === 'not_returned')>Not yet returned</option>
                    </select>
                </label>
                <div class="admin-filter-actions">
                    <button class="btn btn-primary btn-sm" type="submit">Apply filters</button>
                    <a class="btn btn-outline btn-sm" href="{{ route('dashboard.role', ['role' => 'admin']) }}">Clear</a>
                    <button class="btn btn-light btn-sm" type="submit">Refresh</button>
                </div>
            </form>

            <div class="table-wrap">
                <table class="admin-student-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>PN ID</th>
                            <th>Batch / Section</th>
                            <th>Last Time Out</th>
                            <th>Last Time In</th>
                            <th>Status</th>
                            <th>Outside Duration</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($students as $student)
                            <tr>
                                <td><strong>{{ $student->name }}</strong></td>
                                <td>{{ $student->pn_id ?: '—' }}</td>
                                <td>{{ $student->batch_year ?: '—' }} / {{ $student->block_section ?: '—' }}</td>
                                <td>{{ $student->dashboard_time_out?->timezone(config('app.display_timezone'))->format('M j, Y g:i A') ?? '—' }}</td>
                                <td>{{ $student->latestAttendance?->time_in?->timezone(config('app.display_timezone'))->format('M j, Y g:i A') ?? '—' }}</td>
                                <td>
                                    @if($student->dashboard_status === 'inside')
                                        <span class="badge badge-green">Inside</span>
                                    @elseif($student->dashboard_status === 'outside')
                                        <span class="badge badge-blue">Outside</span>
                                    @elseif($student->dashboard_status === 'not_returned')
                                        <span class="badge badge-warn">Not returned</span>
                                    @else
                                        <span class="badge badge-muted">Not logged in</span>
                                    @endif
                                </td>
                                <td>{{ $student->dashboard_duration }}</td>
                                <td><a class="btn btn-light btn-sm" href="{{ route('students.show', $student) }}">View</a></td>
                            </tr>
                        @empty
                            <tr><td class="empty" colspan="8">No students match these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="admin-table-footer">
                <span class="muted">
                    @if($students->total())
                        Showing {{ $students->firstItem() }}–{{ $students->lastItem() }} of {{ $students->total() }} students
                    @else
                        No student records found
                    @endif
                </span>
                <div class="pagination">{{ $students->links() }}</div>
            </div>
        </section>

    </main>
</div>
@endsection
