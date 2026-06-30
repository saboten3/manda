<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateInquiryStatusRequest;
use App\Http\Resources\InquiryResource;
use App\Models\Inquiry;
use App\Support\ActivityLogger;
use App\Support\NotificationDispatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InquiryController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Inquiry::class);

        $inquiries = Inquiry::query()
            ->with(['project.industry', 'project.area'])
            ->latest()
            ->paginate((int) $request->query('per_page', 20));

        return InquiryResource::collection($inquiries);
    }

    public function show(Request $request, Inquiry $inquiry)
    {
        Gate::authorize('view', $inquiry);

        return new InquiryResource($inquiry->load(['project.industry', 'project.area']));
    }

    public function updateStatus(UpdateInquiryStatusRequest $request, Inquiry $inquiry)
    {
        Gate::authorize('update', $inquiry);

        $previousStatus = $inquiry->status;
        $inquiry->update($request->validated());
        ActivityLogger::log($request, 'inquiry.status_updated', $inquiry, ['status' => $inquiry->status]);

        if ($previousStatus !== $inquiry->status) {
            NotificationDispatcher::inquiryStatusChanged($inquiry->load('user'), $previousStatus);
        }

        return new InquiryResource($inquiry->load(['project.industry', 'project.area']));
    }

    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', Inquiry::class);

        $filename = 'inquiries_'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'id', 'project_id', 'project_title', 'name', 'email', 'phone',
                'status', 'message', 'created_at',
            ]);

            Inquiry::query()
                ->with('project:id,title')
                ->orderBy('id')
                ->chunk(500, function ($inquiries) use ($handle) {
                    foreach ($inquiries as $inquiry) {
                        fputcsv($handle, [
                            $inquiry->id,
                            $inquiry->project_id,
                            $inquiry->project?->title,
                            $inquiry->name,
                            $inquiry->email,
                            $inquiry->phone,
                            $inquiry->status,
                            $inquiry->message,
                            $inquiry->created_at?->toIso8601String(),
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
