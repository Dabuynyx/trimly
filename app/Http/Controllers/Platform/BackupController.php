<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PlatformBackup;
use App\Services\BackupService;
use App\Traits\Auditable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BackupController extends Controller
{
    use Auditable;

    public function __construct(
        protected BackupService $backupService
    ) {}

    public function index(Request $request): View
    {
        $health = $this->backupService->getHealthAndStatus();

        $backups = PlatformBackup::query()
            ->with('createdBy')
            ->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        $recentAudits = AuditLog::query()
            ->where('event', 'like', 'backup_%')
            ->with('user')
            ->latest()
            ->limit(10)
            ->get();

        return view('platform.backups.index', [
            'health' => $health,
            'backups' => $backups,
            'recentAudits' => $recentAudits,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $backup = $this->backupService->createBackup(
                'database_dump',
                $request->user(),
                'Manual on-demand backup created from ROOT console'
            );

            return back()->with('success', "Backup '{$backup->filename}' successfully generated ({$backup->formattedSize()}).");
        } catch (Throwable $e) {
            return back()->withErrors(['backup_error' => 'Backup creation failed: '.$e->getMessage()]);
        }
    }

    public function download(PlatformBackup $backup, Request $request): StreamedResponse
    {
        return $this->backupService->downloadBackup($backup, $request->user());
    }

    public function restore(Request $request, PlatformBackup $backup): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'confirmation_phrase' => ['required', 'string'],
        ]);

        try {
            $result = $this->backupService->restoreBackup(
                $backup,
                $validated['current_password'],
                $validated['confirmation_phrase'],
                $request->user()
            );

            return back()->with('success', $result['message']);
        } catch (Throwable $e) {
            return back()->withErrors(['restore_error' => $e->getMessage()]);
        }
    }

    public function destroy(PlatformBackup $backup, Request $request): RedirectResponse
    {
        try {
            $filename = $backup->filename;
            $this->backupService->deleteBackup($backup, $request->user());

            return back()->with('success', "Backup '{$filename}' was permanently deleted.");
        } catch (Throwable $e) {
            return back()->withErrors(['delete_error' => 'Failed to delete backup: '.$e->getMessage()]);
        }
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'frequency' => ['required', 'in:disabled,daily,weekly'],
            'schedule_time' => ['required', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d$/'],
            'retention_days' => ['required', 'integer', 'min:1', 'max:365'],
            'max_count' => ['required', 'integer', 'min:1', 'max:100'],
            'auto_prune' => ['nullable'],
        ]);

        set_root_setting('backup_schedule_frequency', $validated['frequency']);
        set_root_setting('backup_schedule_time', $validated['schedule_time']);
        set_root_setting('backup_retention_days', (int) $validated['retention_days']);
        set_root_setting('backup_max_count', (int) $validated['max_count']);
        set_root_setting('backup_auto_prune', $request->boolean('auto_prune'));

        $this->logAudit('backup_settings_updated', null, [
            'frequency' => $validated['frequency'],
            'schedule_time' => $validated['schedule_time'],
            'retention_days' => $validated['retention_days'],
            'max_count' => $validated['max_count'],
            'auto_prune' => $request->boolean('auto_prune'),
        ], 'settings_and_configuration', 'warning');

        return back()->with('success', 'Backup schedule and retention settings updated successfully.');
    }
}
