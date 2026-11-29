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
                    <div><h2>System Analytics</h2><p class="muted">Attendance sessions by day.</p></div>
                    <div class="chart-legend"><span><i class="legend-dot legend-current"></i>This Week</span><span><i class="legend-dot legend-previous"></i>Last Week</span></div>
                </div>
                @php
                    $chartValues = array_merge(array_column($weeklyAttendance, 'this_week'), array_column($weeklyAttendance, 'last_week'));
                    $chartMax = max(1, ...$chartValues);
                    $chartX = fn (int $index): int => 42 + ($index * 78);
                    $chartY = fn (int $value): float => 170 - (($value / $chartMax) * 125);
                    $thisWeekPoints = collect($weeklyAttendance)->values()->map(fn ($day, $index) => $chartX($index).','.round($chartY($day['this_week']), 1))->implode(' ');
                    $lastWeekPoints = collect($weeklyAttendance)->values()->map(fn ($day, $index) => $chartX($index).','.round($chartY($day['last_week']), 1))->implode(' ');
                @endphp
                <div class="chart-wrap">
                    <svg class="attendance-chart" viewBox="0 0 530 205" role="img" aria-labelledby="attendance-chart-title attendance-chart-description">
                        <title id="attendance-chart-title">Weekly attendance comparison</title>
                        <desc id="attendance-chart-description">Daily attendance sessions compared with the previous week.</desc>
                        <line x1="30" y1="45" x2="510" y2="45" class="chart-grid-line"/>
                        <line x1="30" y1="85" x2="510" y2="85" class="chart-grid-line"/>
                        <line x1="30" y1="125" x2="510" y2="125" class="chart-grid-line"/>
                        <line x1="30" y1="170" x2="510" y2="170" class="chart-grid-line"/>
                        <polyline points="{{ $lastWeekPoints }}" class="chart-line chart-line-previous"/>
                        <polyline points="{{ $thisWeekPoints }}" class="chart-line chart-line-current"/>
                        @foreach($weeklyAttendance as $index => $day)
                            <circle cx="{{ $chartX($index) }}" cy="{{ round($chartY($day['last_week']), 1) }}" r="3" class="chart-point chart-point-previous"/>
                            <circle cx="{{ $chartX($index) }}" cy="{{ round($chartY($day['this_week']), 1) }}" r="4" class="chart-point chart-point-current"/>
                            <text x="{{ $chartX($index) }}" y="194" text-anchor="middle" class="chart-day">{{ $day['label'] }}</text>
                        @endforeach
                    </svg>
                </div>
            </section>
            <section class="panel">
                <div class="panel-head"><h2>Quick Actions</h2></div>
                <div class="admin-quick-actions">
                    <a class="action-card" href="{{ route('students.index') }}"><span>♙</span><strong>Manage Students</strong><small>Student accounts and records</small></a>
                    <a class="action-card" href="{{ route('reports.index') }}"><span>▤</span><strong>Generate Reports</strong><small>Review and export attendance</small></a>
                    <a class="action-card" href="{{ route('system.logs') }}"><span>◷</span><strong>View Logs</strong><small>Browse recorded activity</small></a>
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
                                <td>{{ $student->dashboard_time_out?->format('M j, Y g:i A') ?? '—' }}</td>
                                <td>{{ $student->latestAttendance?->time_in?->format('M j, Y g:i A') ?? '—' }}</td>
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

        <section class="admin-system-grid">
            <div class="panel admin-activity">
                <div class="panel-head"><h2>System Activity</h2><a href="{{ route('system.logs') }}">View all</a></div>
                @forelse($activity as $log)
                    <div class="activity-row">
                        <span class="activity-mark {{ str_starts_with($log->action, 'time_') ? 'activity-mark-blue' : '' }}"></span>
                        <div>
                            <strong>
                                @switch($log->action)
                                    @case('time_in') Student signed in @break
                                    @case('time_out') Student signed out @break
                                    @case('user_logged_in') User logged in @break
                                    @case('user_logged_out') User logged out @break
                                    @case('student_registered') Student account created @break
                                    @case('staff_registered') Staff account created @break
                                    @case('admin_registered') Admin account created @break
                                    @default {{ str_replace('_', ' ', ucfirst($log->action)) }}
                                @endswitch
                            </strong>
                            <span>{{ data_get($log->details, 'student', $log->user?->name ?? 'System') }}</span>
                        </div>
                        <time>{{ $log->created_at?->format('g:i A') }}</time>
                    </div>
                @empty
                    <p class="empty">No system activity has been recorded yet.</p>
                @endforelse
            </div>
            <div class="panel admin-health">
                <div class="panel-head"><h2>Database Health</h2><a href="{{ route('system.database') }}">Details</a></div>
                <span class="health-indicator {{ $databaseHealthy ? 'health-ok' : 'health-error' }}">
                    {{ $databaseHealthy ? 'Connected' : 'Unavailable' }}
                </span>
                <p class="muted">Connection: {{ config('database.default') }}</p>
                <hr>
                <div class="panel-head"><h2>Server Status</h2></div>
                <span class="health-indicator health-ok">Online</span>
                <p class="muted">This dashboard is responding to requests.</p>
            </div>
        </section>
    </main>
</div>
@endsection
