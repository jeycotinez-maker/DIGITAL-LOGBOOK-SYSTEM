<?php
namespace App\Http\Controllers;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class AttendanceController extends Controller {
    public function mine(Request $request) {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $records = $user->attendances()->when($request->filled('date'), fn($q)=>$q->whereDate('date',$request->date))->orderByDesc('created_at')->orderByDesc('id')->paginate(15);
        return view('attendance.mine', compact('records'));
    }
    public function timeIn(Request $request) {
        $actor = $request->user();
        abort_unless($actor instanceof User, 401);
        $actorId = $actor->getAuthIdentifier();
        $ipAddress = $request->ip();
        $data = $request->validate([
            'pn_id'=>$this->pnIdRules($request),
            'block_section'=>$this->blockRules($request),
            'password'=>$this->attendancePasswordRules($request),
            'remarks'=>'nullable|string|max:250',
        ], $this->attendanceValidationMessages());
        $target = $this->targetUser($request,$actor,$data);
        $recordedAt = now();
        $localDate = $recordedAt->copy()->timezone(config('app.display_timezone'))->toDateString();
        $recorded = DB::transaction(function () use ($target,$data,$actorId,$ipAddress,$recordedAt,$localDate) {
            User::whereKey($target->getKey())->lockForUpdate()->firstOrFail();
            $open = Attendance::where('student_id',$target->getKey())->whereNull('time_out')->lockForUpdate()->first();
            if ($open) return false;
            $row = Attendance::create(['student_id'=>$target->getKey(),'date'=>$localDate,'time_in'=>$recordedAt,'status'=>'inside','time_in_by'=>$actorId,'remarks'=>$data['remarks'] ?? null]);
            AuditLog::create(['user_id'=>$actorId,'action'=>'time_in','target_type'=>'attendance','target_id'=>$row->getKey(),'details'=>['student'=>$target->pn_id],'ip_address'=>$ipAddress]);
            return true;
        });
        if (!$recorded) return back()->withErrors(['attendance'=>'This student already has an open logbook session. Record Log Out first.']);
        return $request->routeIs('admin.students.logbook.*')
            ? redirect()->route('attendance.index')->with('success','Time In recorded successfully.')
            : back()->with('success','Time In recorded successfully.');
    }
    public function timeOut(Request $request) {
        $actor = $request->user();
        abort_unless($actor instanceof User, 401);
        $actorId = $actor->getAuthIdentifier();
        $data = $request->validate([
            'pn_id'=>$this->pnIdRules($request),
            'block_section'=>$this->blockRules($request),
            'password'=>$this->attendancePasswordRules($request),
        ], $this->attendanceValidationMessages());
        $target = $this->targetUser($request,$actor,$data);
        $ipAddress = $request->ip();
        $recordedAt = now();
        $localDate = $recordedAt->copy()->timezone(config('app.display_timezone'))->toDateString();
        $recorded = DB::transaction(function () use ($target,$actorId,$ipAddress,$recordedAt,$localDate) {
            User::whereKey($target->getKey())->lockForUpdate()->firstOrFail();
            $row = Attendance::where('student_id',$target->getKey())->whereNull('time_out')->latest('time_in')->lockForUpdate()->first();
            if ($row) {
                $row->update(['time_out'=>$recordedAt,'status'=>'outside','time_out_by'=>$actorId]);
            } else {
                $latest = Attendance::where('student_id',$target->getKey())->orderByDesc('created_at')->orderByDesc('id')->lockForUpdate()->first();
                if ($latest && $latest->time_in === null && $latest->time_out !== null) return false;
                $row = Attendance::create([
                    'student_id'=>$target->getKey(),
                    'date'=>$localDate,
                    'time_in'=>null,
                    'time_out'=>$recordedAt,
                    'status'=>'outside',
                    'time_out_by'=>$actorId,
                ]);
            }
            AuditLog::create(['user_id'=>$actorId,'action'=>'time_out','target_type'=>'attendance','target_id'=>$row->getKey(),'details'=>['student'=>$target->pn_id],'ip_address'=>$ipAddress]);
            return true;
        });
        if (!$recorded) return back()->withErrors(['attendance'=>'A Log Out-only entry already exists. Complete a Log In and Log Out cycle before recording another Log Out.']);
        return $request->routeIs('admin.students.logbook.*')
            ? redirect()->route('attendance.index')->with('success','Time Out recorded successfully.')
            : back()->with('success','Time Out recorded successfully.');
    }
    public function index(Request $request) {
        $filters = $request->validate([
            'date'=>'nullable|date_format:Y-m-d',
            'block_section'=>['nullable',Rule::in(['1','2'])],
        ]);
        $displayTimezone = config('app.display_timezone');
        $selectedDate = $filters['date'] ?? now($displayTimezone)->toDateString();
        $blockSection = $filters['block_section'] ?? '';
        $blockFilterParams = $blockSection === '' ? [] : ['block_section'=>$blockSection];
        $localStart = Carbon::createFromFormat('Y-m-d',$selectedDate,$displayTimezone)->startOfDay();
        $utcStart = $localStart->copy()->utc();
        $utcEnd = $localStart->copy()->addDay()->utc();
        $yesterdayDate = now($displayTimezone)->subDay()->toDateString();
        $studentQuery = User::where('role','student');
        if ($blockSection !== '') $studentQuery->where('block_section',$blockSection);
        $students = $studentQuery
            ->with(['attendances'=>fn($q)=>$q
                ->where(fn($entries)=>$entries
                    ->where(fn($times)=>$times->where('time_in','>=',$utcStart)->where('time_in','<',$utcEnd))
                    ->orWhere(fn($times)=>$times->whereNull('time_in')->where('time_out','>=',$utcStart)->where('time_out','<',$utcEnd)))
                ->orderByRaw('COALESCE(time_out, time_in) DESC')->orderByDesc('id')])
            ->orderByRaw('LOWER(name)')->get();
        $blocks = ['1'=>'Block 1','2'=>'Block 2'];
        return response()->view('attendance.index',compact('students','selectedDate','yesterdayDate','blocks','blockSection','blockFilterParams'))
            ->header('Cache-Control','no-store, private, max-age=0');
    }
    private function pnIdRules(Request $request): array {
        if ($request->routeIs('admin.students.logbook.*')) {
            return ['required','string','max:20',Rule::exists('users','pn_id')->where('role','student')];
        }
        return ['nullable','string','max:20'];
    }
    private function blockRules(Request $request): array {
        return $request->routeIs('admin.students.logbook.*')
            ? ['required','string','max:40']
            : ['nullable','string','max:40'];
    }
    private function attendancePasswordRules(Request $request): array {
        return $request->routeIs('admin.students.logbook.*')
            ? ['required','string']
            : ['nullable','string'];
    }
    private function attendanceValidationMessages(): array {
        return [
            'pn_id.required'=>'Enter the student ID (PN ID) before recording attendance.',
            'pn_id.exists'=>'No registered student was found with this ID. Check the PN ID and try again.',
            'block_section.required'=>'Enter the student block before recording attendance.',
            'password.required'=>'Enter the password used by this student account.',
        ];
    }
    private function targetUser(Request $request, User $actor, array $data): User {
        if (!$actor->isStaff() || !$request->filled('pn_id')) return $actor;
        $target = User::where('pn_id',$data['pn_id'])->where('role','student')->firstOrFail();
        if ($request->routeIs('admin.students.logbook.*')
            && trim((string)$target->block_section) !== trim($data['block_section'])) {
            throw ValidationException::withMessages([
                'block_section'=>'The Student Block does not match the registered block for this PN ID. Check both fields and try again.',
            ]);
        }
        if ($request->routeIs('admin.students.logbook.*')
            && !Hash::check($data['password'], $target->password)) {
            throw ValidationException::withMessages([
                'password'=>'The password does not match this student ID. Check it and try again.',
            ]);
        }
        return $target;
    }
}
