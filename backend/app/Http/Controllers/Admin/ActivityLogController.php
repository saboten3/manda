<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityLogResource;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('staff');

        $logs = $this->buildQuery($request)
            ->latest()
            ->paginate((int) $request->query('per_page', 30));

        return ActivityLogResource::collection($logs)
            ->additional([
                'meta_extra' => [
                    'distinct_actions' => ActivityLog::query()->distinct()->orderBy('action')->pluck('action'),
                ],
            ]);
    }

    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('staff');

        $filename = 'activity_logs_'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($request) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'id', 'created_at', 'user_id', 'user_name', 'action',
                'subject_type', 'subject_id', 'ip_address', 'properties',
            ]);

            $this->buildQuery($request)
                ->orderBy('id')
                ->chunk(500, function ($logs) use ($handle) {
                    foreach ($logs as $log) {
                        fputcsv($handle, [
                            $log->id,
                            $log->created_at?->toIso8601String(),
                            $log->user_id,
                            $log->user?->name,
                            $log->action,
                            $log->subject_type,
                            $log->subject_id,
                            $log->ip_address,
                            $log->properties ? json_encode($log->properties, JSON_UNESCAPED_UNICODE) : null,
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function buildQuery(Request $request)
    {
        return ActivityLog::query()
            ->with('user:id,name,email')
            ->when($request->query('action'), fn ($q, string $action) => $q->where('action', $action))
            ->when($request->query('user_id'), fn ($q, $uid) => $q->where('user_id', (int) $uid))
            ->when($request->query('subject_type'), fn ($q, string $type) => $q->where('subject_type', $type))
            ->when($request->query('from'), fn ($q, $from) => $q->where('created_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($request->query('to'), fn ($q, $to) => $q->where('created_at', '<=', Carbon::parse($to)->endOfDay()));
    }
}
