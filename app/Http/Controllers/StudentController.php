<?php
namespace App\Http\Controllers;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\AttendanceHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class StudentController extends Controller {
    public function index(Request $request) {
        $students = User::where('role','student')->when($request->filled('q'),fn($q)=>$q->where(fn($s)=>$s->where('name','like','%'.$request->q.'%')->orWhere('pn_id',$request->q)))
            ->when($request->filled('batch'),fn($q)=>$q->where('batch_year',$request->batch))
            ->orderBy('batch_year')->orderBy('name')->paginate(20)->withQueryString();
        return view('students.index',compact('students'));
    }
    public function show(User $user) {
        abort_unless($user->role === 'student',404);
        $records = $user->attendances()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
        $records = AttendanceHistory::pairOrphanedLogOuts($records);
        return view('students.show',compact('user','records'));
    }
    public function manageAccounts() {
        $studentsByBatchAndSection = User::where('role','student')
            ->orderBy('batch_year')
            ->orderBy('block_section')
            ->orderBy('name')
            ->get()
            ->groupBy(fn($student)=>$student->batch_year ?: 'Unassigned batch')
            ->map(fn($students)=>$students->groupBy(fn($student)=>$student->block_section ?: 'Unassigned section'));

        return view('admin.students.manage',compact('studentsByBatchAndSection'));
    }
    public function deactivate(Request $request, User $user) {
        abort_unless($user->role === 'student',404);
        $admin = $request->user();
        DB::transaction(function () use ($user,$admin,$request) {
            $student = User::whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $details = [
                'name'=>$student->name,
                'pn_id'=>$student->pn_id,
                'batch_year'=>$student->batch_year,
                'block_section'=>$student->block_section,
            ];
            $student->delete();
            AuditLog::create([
                'user_id'=>$admin->getKey(),
                'action'=>'student_deactivated',
                'target_type'=>'user',
                'target_id'=>$student->getKey(),
                'details'=>$details,
                'ip_address'=>$request->ip(),
            ]);
        });

        return redirect()->route('admin.students.manage')
            ->with('success',$user->name.' account deactivated. Attendance history has been retained.');
    }
}
