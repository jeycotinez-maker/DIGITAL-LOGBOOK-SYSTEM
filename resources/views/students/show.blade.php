@extends('layouts.app')
@section('title','Student Details')
@section('content')
<div class="app-shell">
    @include('components.sidebar')
    <main class="dashboard">
        <a class="back-link" href="{{ route('students.index') }}" aria-label="Back to students" title="Back to students"><span aria-hidden="true">&lt;</span></a>
        <header class="page-heading"><div><div class="eyebrow">STUDENT PROFILE</div><h1>{{ $user->name }}</h1><p>{{ $user->pn_id ?? 'No PN ID' }} · Batch {{ $user->batch_year ?? '—' }} · Block {{ $user->block_section ?? '—' }}</p></div></header>
        <section class="panel">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Date</th><th>Student</th><th>Time In</th><th>Time Out</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($records as $record)
                            <tr>
                                <td>{{ ($record->time_in ?? $record->time_out)?->timezone(config('app.display_timezone'))->format('M d, Y') ?? '—' }}</td>
                                <td>{{ $user->name }}</td>
                                <td>{{ $record->time_in?->timezone(config('app.display_timezone'))->format('h:i A') ?? '—' }}</td>
                                <td>{{ ($record->display_time_out ?? $record->time_out)?->timezone(config('app.display_timezone'))->format('h:i A') ?? '—' }}</td>
                                <td>
                                    @if($record->time_in && $record->time_out)
                                        <span class="badge badge-muted">Complete</span>
                                    @elseif($record->time_out)
                                        <span class="badge badge-muted">Outside</span>
                                    @else
                                        <span class="badge badge-green">Inside</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty">No attendance records for this student.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
@endsection
