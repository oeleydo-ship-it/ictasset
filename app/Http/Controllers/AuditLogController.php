<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\WorkspaceContext;
use App\Traits\ExportHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    use ExportHelper;

    public function index(Request $request)
    {
        $logs = $this->buildFilteredQuery($request)
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $actions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        $workspaceId = WorkspaceContext::id();
        $users = $workspaceId
            ? User::forWorkspace($workspaceId)->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('audit-logs.index', compact('logs', 'actions', 'users'));
    }

    /**
     * Export filtered audit logs for the current workspace as CSV.
     */
    public function export(Request $request)
    {
        $logs = $this->buildFilteredQuery($request)->latest()->take(5000)->get();

        $headers = ['Date', 'User', 'Action', 'Model', 'Model ID', 'Description', 'IP Address'];
        $rows = $logs->map(fn (AuditLog $log): array => [
            $log->created_at?->format('Y-m-d H:i:s') ?? '',
            $log->user?->name ?? 'System',
            $log->action,
            class_basename($log->model_type ?? ''),
            $log->model_id ?? '',
            $log->description ?? '',
            $log->ip_address ?? '',
        ])->toArray();

        return $this->downloadCsv($headers, $rows, 'audit-logs-'.now()->format('Y-m-d'));
    }

    private function buildFilteredQuery(Request $request): Builder
    {
        $query = AuditLog::with('user');

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search): void {
                $q->where('action', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('model_type', 'like', "%{$search}%");
            });
        }

        if ($request->filled('action')) {
            $query->where('action', $request->string('action')->toString());
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->string('date_from')->toString());
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->string('date_to')->toString());
        }

        return $query;
    }
}
