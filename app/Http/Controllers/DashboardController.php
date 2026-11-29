<?php

namespace App\Http\Controllers;

use App\Models\AcademicSetting;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        return redirect()->route('dashboard.role', ['role' => auth()->user()->role]);
    }

    public function show(Request $request, string $role)
    {
        $user = $request->user();
        abort_unless($user->role === $role || ($user->role === 'admin' && $role === 'staff'), 403);

        if ($role === 'student') {
            $recentAttendance = $user->attendances()->latest('time_in')->limit(4)->get();
            $events = $recentAttendance
                ->flatMap(fn ($attendance) => array_filter([
                    $attendance->time_in ? ['type' => 'IN', 'at' => $attendance->time_in] : null,
                    $attendance->time_out ? ['type' => 'OUT', 'at' => $attendance->time_out] : null,
                ]))
                ->sortByDesc('at')
                ->take(4)
                ->values();
            $openAttendance = $user->attendances()->whereNull('time_out')->latest('time_in')->first();
            $academicSetting = AcademicSetting::query()->latest('id')->first();

            return view('dashboards.student', compact('recentAttendance', 'events', 'openAttendance', 'academicSetting'));
        }

        if ($role === 'admin') {
            return $this->adminDashboard($request);
        }

        return $this->staffDashboard($request);
    }

    private function staffDashboard(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:120',
            'batch' => 'nullable|string|max:4',
            'status' => 'nullable|in:inside,outside,not_logged_in,not_returned',
            'date' => 'nullable|date',
        ]);
        $date = $filters['date'] ?? today()->toDateString();
        $overdueCutoff = now()->subHours(8);
        $studentQuery = User::where('role', 'student');

        $monitorStats = [
            'students' => (clone $studentQuery)->count(),
            'inside' => (clone $studentQuery)->whereHas('latestAttendance', fn ($query) => $query
                ->whereNull('time_out')->where('time_in', '>', $overdueCutoff))->count(),
            'outside' => (clone $studentQuery)->whereHas('latestAttendance', fn ($query) => $query
                ->whereNotNull('time_out'))->count(),
            'not_returned' => (clone $studentQuery)->whereHas('latestAttendance', fn ($query) => $query
                ->whereNull('time_out')->where('time_in', '<=', $overdueCutoff))->count(),
            'not_logged_in' => (clone $studentQuery)->whereDoesntHave('latestAttendance')->count(),
            'today' => Attendance::whereDate('date', today())->count(),
        ];

        $query = (clone $studentQuery)->with(['latestAttendance', 'latestTimeOut']);
        if (!empty($filters['q'])) {
            $query->where(fn ($search) => $search
                ->where('name', 'like', '%'.$filters['q'].'%')
                ->orWhere('pn_id', 'like', '%'.$filters['q'].'%'));
        }
        if (!empty($filters['batch'])) {
            $query->where('batch_year', $filters['batch']);
        }

        if (($filters['status'] ?? null) === 'inside') {
            $query->whereHas('latestAttendance', fn ($attendance) => $attendance
                ->whereNull('time_out')->where('time_in', '>', $overdueCutoff));
        } elseif (($filters['status'] ?? null) === 'outside') {
            $query->whereHas('latestAttendance', fn ($attendance) => $attendance->whereNotNull('time_out'));
        } elseif (($filters['status'] ?? null) === 'not_logged_in') {
            $query->whereDoesntHave('latestAttendance');
        } elseif (($filters['status'] ?? null) === 'not_returned') {
            $query->whereHas('latestAttendance', fn ($attendance) => $attendance
                ->whereNull('time_out')->where('time_in', '<=', $overdueCutoff));
        }

        $students = $query->orderBy('batch_year')->orderBy('block_section')->orderBy('name')
            ->paginate(10)->withQueryString();
        $students->getCollection()->transform(function (User $student) use ($overdueCutoff) {
            $latest = $student->latestAttendance;
            $status = !$latest
                ? 'not_logged_in'
                : ($latest->time_out
                    ? 'outside'
                    : ($latest->time_in->lte($overdueCutoff) ? 'not_returned' : 'inside'));
            $durationStart = $status === 'outside' ? $student->latestTimeOut?->time_out : $latest?->time_in;
            $duration = $durationStart
                ? intdiv(abs(now()->getTimestamp() - $durationStart->getTimestamp()), 60)
                : null;

            $student->setAttribute('dashboard_status', $status);
            $student->setAttribute('dashboard_duration', $duration === null ? '—' : $this->formatDuration($duration));

            return $student;
        });

        $batches = (clone $studentQuery)->whereNotNull('batch_year')->distinct()->orderBy('batch_year')->pluck('batch_year');
        $alerts = (clone $studentQuery)->with('latestAttendance')
            ->whereHas('latestAttendance', fn ($attendance) => $attendance
                ->whereNull('time_out')->where('time_in', '<=', $overdueCutoff))
            ->orderBy('name')
            ->limit(5)
            ->get();

        $dailyStudents = (clone $studentQuery)->with([
            'attendances' => fn ($attendance) => $attendance->whereDate('date', $date)->orderBy('time_in'),
        ])->orderBy('batch_year')->orderBy('block_section')->orderBy('name')->get();
        $grouped = $dailyStudents->groupBy(['batch_year', 'block_section']);
        $recent = Attendance::with('student')->whereDate('date', $date)->latest('time_in')->limit(10)->get();
        $isToday = $date === today()->toDateString();

        return view('dashboards.staff', compact(
            'monitorStats',
            'students',
            'batches',
            'alerts',
            'date',
            'isToday',
            'grouped',
            'recent'
        ));
    }

    private function adminDashboard(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:120',
            'batch' => 'nullable|string|max:4',
            'section' => 'nullable|string|max:40',
            'status' => 'nullable|in:inside,outside,not_logged_in,not_returned',
        ]);

        $overdueCutoff = now()->subHours(8);
        $studentsQuery = User::where('role', 'student');
        $totalStudents = (clone $studentsQuery)->count();
        $inside = (clone $studentsQuery)->whereHas('latestAttendance', fn ($query) => $query
            ->whereNull('time_out')->where('time_in', '>', $overdueCutoff))->count();
        $outside = (clone $studentsQuery)->whereHas('latestAttendance', fn ($query) => $query
            ->whereNotNull('time_out'))->count();
        $notReturned = (clone $studentsQuery)->whereHas('latestAttendance', fn ($query) => $query
            ->whereNull('time_out')->where('time_in', '<=', $overdueCutoff))->count();
        $notLoggedIn = (clone $studentsQuery)->whereDoesntHave('latestAttendance')->count();
        $totalAccounts = User::count();
        $todayLogs = Attendance::whereDate('date', today())->count();
        $completedToday = Attendance::whereDate('date', today())->whereNotNull('time_out')->count();
        $completionRate = $todayLogs > 0 ? (int) round(($completedToday / $todayLogs) * 100) : null;

        $query = (clone $studentsQuery)->with(['latestAttendance', 'latestTimeOut']);
        if (!empty($filters['q'])) {
            $query->where(fn ($studentQuery) => $studentQuery
                ->where('name', 'like', '%'.$filters['q'].'%')
                ->orWhere('pn_id', 'like', '%'.$filters['q'].'%'));
        }
        if (!empty($filters['batch'])) {
            $query->where('batch_year', $filters['batch']);
        }
        if (!empty($filters['section'])) {
            $query->where('block_section', $filters['section']);
        }
        if (($filters['status'] ?? null) === 'inside') {
            $query->whereHas('latestAttendance', fn ($attendanceQuery) => $attendanceQuery
                ->whereNull('time_out')->where('time_in', '>', $overdueCutoff));
        } elseif (($filters['status'] ?? null) === 'outside') {
            $query->whereHas('latestAttendance', fn ($attendanceQuery) => $attendanceQuery->whereNotNull('time_out'));
        } elseif (($filters['status'] ?? null) === 'not_logged_in') {
            $query->whereDoesntHave('latestAttendance');
        } elseif (($filters['status'] ?? null) === 'not_returned') {
            $query->whereHas('latestAttendance', fn ($attendanceQuery) => $attendanceQuery
                ->whereNull('time_out')->where('time_in', '<=', $overdueCutoff));
        }

        $students = $query->orderBy('batch_year')->orderBy('block_section')->orderBy('name')
            ->paginate(10)->withQueryString();
        $now = now();
        $students->getCollection()->transform(function (User $student) use ($now, $overdueCutoff) {
            $latest = $student->latestAttendance;
            $lastTimeOut = $student->latestTimeOut?->time_out;
            $status = !$latest
                ? 'not_logged_in'
                : ($latest->time_out
                    ? 'outside'
                    : ($latest->time_in->lte($overdueCutoff) ? 'not_returned' : 'inside'));
            $durationStart = $status === 'outside' ? $lastTimeOut : $latest?->time_in;
            $durationMinutes = $durationStart
                ? intdiv(abs($now->getTimestamp() - $durationStart->getTimestamp()), 60)
                : null;

            $student->setAttribute('dashboard_status', $status);
            $student->setAttribute('dashboard_time_out', $lastTimeOut);
            $student->setAttribute('dashboard_duration', $durationMinutes === null
                ? '—'
                : $this->formatDuration($durationMinutes));

            return $student;
        });

        $batches = (clone $studentsQuery)->whereNotNull('batch_year')->distinct()->orderBy('batch_year')->pluck('batch_year');
        $sections = (clone $studentsQuery)->whereNotNull('block_section')->distinct()->orderBy('block_section')->pluck('block_section');
        $activity = AuditLog::with('user')->latest()->limit(5)->get();
        $databaseHealthy = DB::connection()->getPdo() !== null;
        $weeklyAttendance = $this->weeklyAttendance();

        return view('dashboards.admin', compact(
            'students',
            'totalStudents',
            'inside',
            'outside',
            'notReturned',
            'notLoggedIn',
            'totalAccounts',
            'todayLogs',
            'completionRate',
            'batches',
            'sections',
            'activity',
            'databaseHealthy',
            'weeklyAttendance'
        ));
    }

    private function weeklyAttendance(): array
    {
        $thisWeekStart = now()->startOfWeek();
        $lastWeekStart = $thisWeekStart->copy()->subWeek();
        $thisWeekEnd = $thisWeekStart->copy()->addDays(6);
        $counts = Attendance::query()
            ->selectRaw('DATE(date) as attendance_date, COUNT(*) as total')
            ->whereDate('date', '>=', $lastWeekStart->toDateString())
            ->whereDate('date', '<=', $thisWeekEnd->toDateString())
            ->groupBy('attendance_date')
            ->pluck('total', 'attendance_date');

        $days = [];
        for ($offset = 0; $offset < 7; $offset++) {
            $thisWeekDay = $thisWeekStart->copy()->addDays($offset);
            $lastWeekDay = $lastWeekStart->copy()->addDays($offset);
            $days[] = [
                'label' => $thisWeekDay->format('D'),
                'this_week' => (int) ($counts[$thisWeekDay->toDateString()] ?? 0),
                'last_week' => (int) ($counts[$lastWeekDay->toDateString()] ?? 0),
            ];
        }

        return $days;
    }

    private function formatDuration(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        if ($hours > 0 && $remainingMinutes > 0) {
            return $hours.'h '.$remainingMinutes.'m';
        }

        return $hours > 0 ? $hours.'h' : $remainingMinutes.'m';
    }
}
