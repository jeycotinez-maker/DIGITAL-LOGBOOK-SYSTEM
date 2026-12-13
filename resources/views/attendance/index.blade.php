@extends('layouts.app')
@section('title','Logbook History')
@section('content')
<div class="app-shell">
    @include('components.sidebar')
    <main class="dashboard">
        <header class="page-heading"><div><div class="eyebrow">ATTENDANCE HISTORY</div><h1>Logbook History</h1><p>Attendance for {{ \Illuminate\Support\Carbon::parse($selectedDate)->format('M d, Y') }}.</p></div></header>
        <section class="panel">
            <form class="filter-row" method="GET" action="{{ route('attendance.index') }}">
                <label>Date
                    <input type="date" name="date" value="{{ $selectedDate }}" required>
                </label>
                <label>Block
                    <select name="block_section">
                        <option value="">All</option>
                        @foreach($blocks as $value => $label)
                            <option value="{{ $value }}" @selected($blockSection === (string)$value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="btn btn-primary" type="submit">Apply filters</button>
                <a class="btn btn-outline" href="{{ route('attendance.index', $blockFilterParams) }}">Today</a>
                <a class="btn btn-outline" href="{{ route('attendance.index', ['date' => $yesterdayDate] + $blockFilterParams) }}">Yesterday</a>
            </form>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Date</th><th>Student</th><th>Time In</th><th>Time Out</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($students as $student)
                            @php($record = $student->daily_attendance)
                            <tr>
                                <td>{{ \Illuminate\Support\Carbon::parse($selectedDate)->format('M d, Y') }}</td>
                                <td>{{ $student->name }}</td>
                                <td>{{ $record?->time_in?->timezone(config('app.display_timezone'))->format('h:i A') ?? '—' }}</td>
                                <td>{{ ($record?->display_time_out ?? $record?->time_out)?->timezone(config('app.display_timezone'))->format('h:i A') ?? '—' }}</td>
                                <td>
                                    @if(!$record)
                                        <span class="badge badge-muted">Not logged in</span>
                                    @elseif($record->time_out && !$record->time_in)
                                        <span class="badge badge-muted">Outside</span>
                                    @elseif($record->time_in && !$record->time_out)
                                        <span class="badge badge-green">Inside</span>
                                    @else
                                        <span class="badge badge-muted">Complete</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty">No students are registered.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
@endsection
