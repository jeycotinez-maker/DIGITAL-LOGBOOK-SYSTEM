<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class SystemController extends Controller
{
    public function index()
    {
        $connection = DB::connection();
        $databaseDriver = $connection->getDriverName();
        $databasePath = $databaseDriver === 'sqlite' ? $connection->getDatabaseName() : null;
        $databaseBytes = $databasePath && File::exists($databasePath) ? File::size($databasePath) : null;
        $diskTotal = disk_total_space(storage_path());
        $diskFree = disk_free_space(storage_path());
        $diskPercent = is_numeric($diskTotal) && $diskTotal > 0 && is_numeric($diskFree)
            ? (int) round((($diskTotal - $diskFree) / $diskTotal) * 100)
            : null;
        $lastSync = Attendance::query()->max('updated_at');
        $lastBackup = AuditLog::query()->where('action', 'system_backup_created')->latest()->first();
        $recentActivity = AuditLog::with('user')->latest()->limit(5)->get();

        return view('system.dashboard', [
            'databaseDriver' => $databaseDriver,
            'databaseHealthy' => $connection->getPdo() !== null,
            'databaseBytes' => $databaseBytes,
            'tableCount' => count(Schema::getTableListing()),
            'lastSync' => $lastSync,
            'lastBackup' => $lastBackup,
            'recentActivity' => $recentActivity,
            'memoryBytes' => memory_get_usage(true),
            'peakMemoryBytes' => memory_get_peak_usage(true),
            'diskPercent' => $diskPercent,
            'securityHealthy' => filled(config('app.key'))
                && !config('app.debug')
                && config('session.driver') !== 'array',
        ]);
    }

    public function database()
    {
        $connection = DB::connection();
        $tables = collect(Schema::getTableListing())->map(fn (string $table) => [
            'name' => $table,
            'rows' => DB::table($table)->count(),
        ]);
        $databaseName = str_replace('\\', '/', $connection->getDatabaseName());

        return view('system.database', [
            'driver' => $connection->getDriverName(),
            'databaseName' => basename($databaseName),
            'serverVersion' => $connection->getPdo()->getAttribute(\PDO::ATTR_SERVER_VERSION),
            'tables' => $tables,
        ]);
    }

    public function logs(Request $request)
    {
        $filters = $request->validate([
            'action' => 'nullable|string|max:80',
        ]);

        $logs = AuditLog::with('user')
            ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', $action))
            ->latest()
            ->paginate(20)
            ->withQueryString();
        $actions = AuditLog::query()->distinct()->orderBy('action')->pluck('action');

        return view('system.logs', compact('logs', 'actions'));
    }

    public function backups()
    {
        return view('system.backups', [
            'supported' => DB::connection()->getDriverName() === 'sqlite',
        ]);
    }

    public function downloadBackup(Request $request)
    {
        abort_unless(DB::connection()->getDriverName() === 'sqlite', 501, 'Database backups are currently supported for SQLite only.');

        $filename = 'smartlog-backup-'.now()->format('Ymd-His-u').'.sqlite';
        $path = storage_path('app/backups/'.$filename);
        File::ensureDirectoryExists(dirname($path));

        $quotedPath = "'".str_replace("'", "''", $path)."'";
        DB::statement('VACUUM INTO '.$quotedPath);
        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'system_backup_created',
            'target_type' => 'database',
            'details' => [
                'filename' => $filename,
                'size_bytes' => File::size($path),
            ],
            'ip_address' => $request->ip(),
        ]);

        return response()->download($path, $filename, ['Content-Type' => 'application/vnd.sqlite3'])
            ->deleteFileAfterSend();
    }

    public function security()
    {
        $debugEnabled = (bool) config('app.debug');
        $sessionDriver = (string) config('session.driver');
        $hasAppKey = filled(config('app.key'));

        $checks = [
            [
                'label' => 'Application encryption key',
                'ok' => $hasAppKey,
                'detail' => $hasAppKey ? 'Configured' : 'Missing',
            ],
            [
                'label' => 'Debug mode',
                'ok' => !$debugEnabled,
                'detail' => $debugEnabled ? 'Enabled; disable before production' : 'Disabled',
            ],
            [
                'label' => 'Session storage',
                'ok' => $sessionDriver !== 'array',
                'detail' => ucfirst($sessionDriver).' driver',
            ],
            [
                'label' => 'Administrative pages',
                'ok' => true,
                'detail' => 'Restricted to authenticated administrators',
            ],
        ];

        return view('system.security', compact('checks'));
    }
}
