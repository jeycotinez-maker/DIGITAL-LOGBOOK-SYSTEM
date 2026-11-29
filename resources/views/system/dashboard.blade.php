@extends('layouts.app')
@section('title','Main Server Dashboard')
@section('content')
<div class="app-shell server-shell">
    @include('components.sidebar')
    <main class="dashboard">
        <header class="page-heading">
            <div><h1>Main Server Dashboard</h1><p>Central control. Live application and database diagnostics.</p></div>
            <span class="status-pill status-online"><i></i> Server Online</span>
        </header>

        <nav class="server-nav" aria-label="Server administration">
            <a class="{{ request()->routeIs('system.dashboard') ? 'active' : '' }}" href="{{ route('system.dashboard') }}">Overview</a>
            <a href="{{ route('system.database') }}">Database</a>
            <a href="{{ route('system.backups') }}">Backups</a>
            <a href="{{ route('system.security') }}">Security</a>
            <a href="{{ route('system.logs') }}">System Logs</a>
            <a href="{{ route('reports.index') }}">Reports</a>
        </nav>

        <section class="stats-grid server-summary" aria-label="Server status summary">
            <a class="server-status-card" href="{{ route('system.database') }}">
                <span class="server-card-icon">▦</span>
                <span><small>Database</small><strong>{{ $databaseHealthy ? 'Connected' : 'Unavailable' }}</strong><small>{{ strtoupper($databaseDriver) }} · {{ $tableCount }} tables</small></span>
            </a>
            <div class="server-status-card">
                <span class="server-card-icon icon-blue">◷</span>
                <span><small>Last Logbook Update</small><strong>{{ $lastSync ? \Illuminate\Support\Carbon::parse($lastSync)->diffForHumans() : 'No activity yet' }}</strong><small>{{ $lastSync ? \Illuminate\Support\Carbon::parse($lastSync)->format('M j, g:i A') : 'Waiting for first logbook record' }}</small></span>
            </div>
            <a class="server-status-card" href="{{ route('system.backups') }}">
                <span class="server-card-icon icon-purple">⇩</span>
                <span><small>Last Database Backup</small><strong>{{ $lastBackup?->created_at?->diffForHumans() ?? 'No backup recorded' }}</strong><small>{{ $lastBackup?->created_at?->format('M j, g:i A') ?? 'Create a backup to record one' }}</small></span>
            </a>
            <a class="server-status-card" href="{{ route('system.security') }}">
                <span class="server-card-icon icon-teal">◇</span>
                <span><small>Security Checks</small><strong>{{ $securityHealthy ? 'Configured' : 'Review required' }}</strong><small>{{ $securityHealthy ? 'Key, debug, and session settings checked' : 'Review the security configuration' }}</small></span>
            </a>
        </section>

        <div class="server-content-grid">
            <section class="panel performance-panel">
                <div class="panel-head"><div><h2>Server Performance</h2><p class="muted">Measured values from this PHP request and the storage volume.</p></div></div>
                <div class="performance-metrics">
                    <div class="performance-metric">
                        <div class="metric-ring ring-blue"><strong>{{ number_format($memoryBytes / 1048576, 1) }}<small>MB</small></strong></div>
                        <b>App Memory</b><span>Current PHP request</span>
                    </div>
                    <div class="performance-metric">
                        <div class="metric-ring ring-green"><strong>{{ number_format($peakMemoryBytes / 1048576, 1) }}<small>MB</small></strong></div>
                        <b>Peak App Memory</b><span>Current PHP request</span>
                    </div>
                    <div class="performance-metric">
                        <div class="metric-ring {{ $diskPercent !== null && $diskPercent > 90 ? 'ring-orange' : 'ring-teal' }}">
                            <strong>{{ $diskPercent === null ? '—' : $diskPercent.'%' }}</strong>
                        </div>
                        <b>Storage Disk Used</b><span>Volume containing application storage</span>
                    </div>
                </div>
                <div class="server-storage-note">
                    <span>Database size</span>
                    <strong>{{ $databaseBytes === null ? 'Not available for this database driver' : number_format($databaseBytes / 1048576, 2).' MB' }}</strong>
                </div>
            </section>

            <section class="panel server-activity-panel">
                <div class="panel-head"><h2>Recent Activities</h2><a href="{{ route('system.logs') }}">View all →</a></div>
                @forelse($recentActivity as $activity)
                    <div class="server-activity-row">
                        <span class="activity-mark"></span>
                        <div><strong>{{ str_replace('_', ' ', ucfirst($activity->action)) }}</strong><small>{{ $activity->user?->name ?? 'Account unavailable' }}</small></div>
                        <time datetime="{{ $activity->created_at?->toIso8601String() }}">{{ $activity->created_at?->format('g:i A') }}</time>
                    </div>
                @empty
                    <p class="empty">No system activity has been recorded yet.</p>
                @endforelse
            </section>
        </div>

        <section class="panel server-functions">
            <div class="panel-head"><div><h2>System Functions</h2><p class="muted">Open an administration tool.</p></div></div>
            <div class="server-function-grid">
                <a class="server-function" href="{{ route('system.backups') }}"><span>⇩</span><strong>Run Backup</strong><small>Create and download a SQLite snapshot</small></a>
                <a class="server-function" href="{{ route('system.logs') }}"><span>≡</span><strong>View Logs</strong><small>Review audit activity</small></a>
                <a class="server-function" href="{{ route('settings.academic') }}"><span>⚙</span><strong>System Settings</strong><small>Configure academic periods</small></a>
                <a class="server-function" href="{{ route('system.security') }}"><span>◇</span><strong>Security Monitor</strong><small>Review security configuration</small></a>
            </div>
        </section>
    </main>
</div>
@endsection
