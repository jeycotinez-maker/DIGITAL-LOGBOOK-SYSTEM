<?php
namespace App\Http\Controllers;
use App\Models\Attendance;
use App\Support\AttendanceHistory;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
class ReportController extends Controller {
    public function index(Request $request) {
        $from = $request->input('from', now(config('app.display_timezone'))->startOfMonth()->toDateString());
        $to = $request->input('to', now(config('app.display_timezone'))->toDateString());
        $days = Attendance::query()
            ->whereBetween('date',[$from,$to])
            ->select('student_id','date')
            ->groupBy('student_id','date')
            ->orderByDesc('date')
            ->orderBy('student_id')
            ->paginate(20)
            ->withQueryString();
        $dayKeys = $days->getCollection();
        $attendanceRows = $dayKeys->isEmpty()
            ? collect()
            : Attendance::with('student')
                ->whereBetween('date',[$from,$to])
                ->where(function ($query) use ($dayKeys) {
                    foreach ($dayKeys as $day) {
                        $query->orWhere(fn($dayQuery)=>$dayQuery
                            ->where('student_id',$day->student_id)
                            ->whereDate('date',$day->date));
                    }
                })
                ->get();
        $summaries = AttendanceHistory::daily($attendanceRows,true)
            ->keyBy(fn($summary)=>$summary->student_id.'|'.$summary->date->format('Y-m-d'));
        $days->setCollection($dayKeys->map(fn($day)=>$summaries->get(
            $day->student_id.'|'.$day->date->format('Y-m-d')
        ))->filter()->values());
        $records = $days;
        return view('reports.index',compact('records','from','to'));
    }
    public function export(Request $request): StreamedResponse {
        $from = $request->input('from',now(config('app.display_timezone'))->startOfMonth()->toDateString());
        $to = $request->input('to',now(config('app.display_timezone'))->toDateString());
        $rows = Attendance::with('student')->whereBetween('date',[$from,$to])->orderBy('date')->get();
        return response()->streamDownload(function () use ($rows) {
            $out=fopen('php://output','w'); fputcsv($out,['Date','PN ID','Scholar','Batch','Block','Time In','Time Out','Status']);
            $days = AttendanceHistory::daily($rows,true);
            foreach($days as $day) {
                $formatTimes = fn($times)=>$times->map(fn($time)=>$time->timezone(config('app.display_timezone'))->format('H:i:s'))->implode('; ');
                fputcsv($out,[
                    $day->date?->format('Y-m-d'),
                    $day->student->pn_id,
                    $day->student->name,
                    $day->student->batch_year,
                    $day->student->block_section,
                    $formatTimes($day->time_ins),
                    $formatTimes($day->time_outs),
                    $day->status,
                ]);
            }
            fclose($out);
        },'smartlog-attendance-'.$from.'-to-'.$to.'.csv',['Content-Type'=>'text/csv']);
    }
}
