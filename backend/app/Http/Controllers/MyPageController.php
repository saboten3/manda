<?php

namespace App\Http\Controllers;

use App\Http\Resources\DocumentRequestResource;
use App\Http\Resources\InquiryResource;
use App\Http\Resources\ProjectResource;
use App\Models\DocumentRequest;
use App\Models\Inquiry;
use App\Models\MaProject;
use Illuminate\Http\Request;

class MyPageController extends Controller
{
    public function show(Request $request)
    {
        $userId = $request->user()->id;

        $favoriteProjects = MaProject::query()
            ->public()
            ->with(['industry', 'area', 'company'])
            ->whereHas('favorites', fn ($query) => $query->where('user_id', $userId))
            ->latest()
            ->limit(6)
            ->get();

        $inquiries = Inquiry::query()
            ->with(['project.industry', 'project.area'])
            ->where('user_id', $userId)
            ->latest()
            ->limit(10)
            ->get();

        $documentRequests = DocumentRequest::query()
            ->with(['project.industry', 'project.area', 'document'])
            ->where('user_id', $userId)
            ->latest()
            ->limit(10)
            ->get();

        return response()->json([
            'user' => $request->user()->load('role'),
            'favorites' => ['data' => ProjectResource::collection($favoriteProjects)],
            'inquiries' => ['data' => InquiryResource::collection($inquiries)],
            'document_requests' => ['data' => DocumentRequestResource::collection($documentRequests)],
        ]);
    }

    public function inquiries(Request $request)
    {
        $inquiries = Inquiry::query()
            ->with(['project.industry', 'project.area'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate((int) $request->query('per_page', 12));

        return InquiryResource::collection($inquiries);
    }
}
