<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpsertNegotiationRequest;
use App\Http\Resources\NegotiationResource;
use App\Models\Negotiation;
use App\Support\ActivityLogger;
use App\Support\NotificationDispatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class NegotiationController extends Controller
{
    private const RELATIONS = ['project.industry', 'project.area', 'buyer', 'sellerCompany', 'staff', 'inquiry'];

    private const DATE_FIELDS = ['last_contacted_at', 'updated_at', 'created_at'];

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Negotiation::class);

        $dateField = in_array($request->query('date_field'), self::DATE_FIELDS, true)
            ? $request->query('date_field')
            : 'last_contacted_at';

        $negotiations = Negotiation::query()
            ->with(self::RELATIONS)
            ->when($request->query('status'), fn ($query, string $status) => $query->where('status', $status))
            ->when($request->query('staff_user_id'), fn ($query, $id) => $query->where('staff_user_id', (int) $id))
            ->when($request->query('project_id'), fn ($query, $id) => $query->where('project_id', (int) $id))
            ->when($request->query('from'), fn ($query, $from) => $query->where($dateField, '>=', Carbon::parse($from)->startOfDay()))
            ->when($request->query('to'), fn ($query, $to) => $query->where($dateField, '<=', Carbon::parse($to)->endOfDay()))
            ->when($request->query('keyword'), function ($query, string $keyword) {
                $query->where(function ($query) use ($keyword) {
                    $query->whereHas('project', fn ($q) => $q->where('title', 'like', "%{$keyword}%"))
                        ->orWhereHas('sellerCompany', fn ($q) => $q->where('name', 'like', "%{$keyword}%"))
                        ->orWhere('note', 'like', "%{$keyword}%");
                });
            })
            ->latest('updated_at')
            ->paginate((int) $request->query('per_page', 20))
            ->withQueryString();

        return NegotiationResource::collection($negotiations)
            ->additional([
                'meta_extra' => [
                    'date_field' => $dateField,
                ],
            ]);
    }

    public function show(Request $request, Negotiation $negotiation)
    {
        Gate::authorize('view', $negotiation);

        return new NegotiationResource($negotiation->load(self::RELATIONS));
    }

    public function store(UpsertNegotiationRequest $request)
    {
        Gate::authorize('create', Negotiation::class);

        $negotiation = Negotiation::query()->create($request->validated());
        ActivityLogger::log($request, 'negotiation.created', $negotiation, [
            'status' => $negotiation->status,
        ]);

        return (new NegotiationResource($negotiation->load(self::RELATIONS)))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpsertNegotiationRequest $request, Negotiation $negotiation)
    {
        Gate::authorize('update', $negotiation);

        $previousStatus = $negotiation->status;
        $negotiation->update($request->validated());
        ActivityLogger::log($request, 'negotiation.updated', $negotiation, [
            'previous_status' => $previousStatus,
            'status' => $negotiation->status,
        ]);

        if ($previousStatus !== $negotiation->status) {
            NotificationDispatcher::negotiationStatusChanged(
                $negotiation->load('buyer'),
                $previousStatus,
            );
        }

        return new NegotiationResource($negotiation->load(self::RELATIONS));
    }

    public function destroy(Request $request, Negotiation $negotiation)
    {
        Gate::authorize('delete', $negotiation);

        ActivityLogger::log($request, 'negotiation.deleted', $negotiation);
        $negotiation->delete();

        return response()->noContent();
    }
}
