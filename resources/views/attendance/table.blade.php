<div class="table-wrap">
    <table>
        <thead><tr><th>Date</th><th>Student</th><th>PN ID</th><th>Time In</th><th>Time Out</th><th>Status</th></tr></thead>
        <tbody>
            @forelse($records as $record)
                <tr>
                    <td>{{ ($record->time_in ?? $record->time_out)?->timezone(config('app.display_timezone'))->format('M d, Y') ?? '—' }}</td>
                    <td>{{ $record->student?->name ?? '—' }}</td>
                    <td>{{ $record->student?->pn_id ?? '—' }}</td>
                    <td>{{ $record->time_in?->timezone(config('app.display_timezone'))->format('h:i A') ?? '—' }}</td>
                    <td>{{ $record->time_out?->timezone(config('app.display_timezone'))->format('h:i A') ?? '—' }}</td>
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
                <tr><td colspan="6" class="empty">No attendance records found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
