<div class="table-wrap">
    <table>
        <thead><tr><th>Date</th><th>Student</th><th>PN ID</th><th>Time In</th><th>Time Out</th><th>Status</th></tr></thead>
        <tbody>
            @forelse($records as $record)
                <tr>
                    <td>{{ $record->date?->format('M d, Y') ?? '—' }}</td>
                    <td>{{ $record->student?->name ?? '—' }}</td>
                    <td>{{ $record->student?->pn_id ?? '—' }}</td>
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
                <tr><td colspan="6" class="empty">No attendance records found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
