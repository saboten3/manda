<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInquiryRequest;
use App\Http\Resources\InquiryResource;
use App\Models\Inquiry;
use App\Models\MaProject;
use App\Support\NotificationDispatcher;

class InquiryController extends Controller
{
    public function store(StoreInquiryRequest $request)
    {
        $payload = $request->validated();
        $project = MaProject::query()->public()->findOrFail($payload['project_id']);

        $inquiry = Inquiry::query()->create([
            ...$payload,
            'project_id' => $project->id,
            'user_id' => $request->user('sanctum')?->id,
            'status' => 'new',
        ]);

        NotificationDispatcher::inquiryCreated($inquiry->load('project'));

        return (new InquiryResource($inquiry))->response()->setStatusCode(201);
    }
}
