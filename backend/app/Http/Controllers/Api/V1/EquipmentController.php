<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EquipmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Equipment\ChangeEquipmentStatusRequest;
use App\Http\Requests\Equipment\ListEquipmentHistoryRequest;
use App\Http\Requests\Equipment\ListEquipmentRequest;
use App\Http\Requests\Equipment\SaveEquipmentRequest;
use App\Http\Resources\EquipmentResource;
use App\Http\Resources\EquipmentStatusHistoryResource;
use App\Models\Equipment;
use App\Services\Availability\AvailabilityService;
use App\Services\Equipment\EquipmentHistoryService;
use App\Services\Equipment\EquipmentService;
use App\Services\Equipment\EquipmentStateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class EquipmentController extends Controller
{
    public function __construct(
        private readonly EquipmentService $equipment,
        private readonly EquipmentStateService $states,
        private readonly EquipmentHistoryService $history,
        private readonly AvailabilityService $availability,
    ) {}

    public function index(ListEquipmentRequest $request): AnonymousResourceCollection
    {
        $search = $request->searchTerm();

        $paginator = Equipment::query()
            ->with('category:id,name,is_active')
            ->when($search !== null, fn ($query) => $query->where(fn ($inner) => $inner
                ->where('name', 'ilike', $search)
                ->orWhere('code', 'ilike', $search)
                ->orWhere('brand', 'ilike', $search)
                ->orWhere('model', 'ilike', $search)))
            ->when($request->filled('category_id'), fn ($query) => $query->where('category_id', $request->integer('category_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->orderByRaw('lower(code)')
            ->orderBy('id')
            ->paginate($request->perPage())
            ->withQueryString();

        $this->applyEffectiveStatus($paginator->getCollection());

        return EquipmentResource::collection($paginator);
    }

    public function show(Equipment $equipment): EquipmentResource
    {
        Gate::authorize('view', $equipment);

        $equipment->load('category:id,name,is_active');
        $this->applyEffectiveStatus(collect([$equipment]));

        return new EquipmentResource($equipment);
    }

    public function store(SaveEquipmentRequest $request): JsonResponse
    {
        $equipment = $this->equipment->create($request->validated(), $request->user());
        $equipment->load('category:id,name,is_active');
        $this->applyEffectiveStatus(collect([$equipment]));

        return (new EquipmentResource($equipment))->response()->setStatusCode(201);
    }

    public function update(SaveEquipmentRequest $request, Equipment $equipment): EquipmentResource
    {
        $equipment = $this->equipment->update($equipment, $request->validated(), $request->user());
        $equipment->load('category:id,name,is_active');
        $this->applyEffectiveStatus(collect([$equipment]));

        return new EquipmentResource($equipment);
    }

    public function status(ChangeEquipmentStatusRequest $request, Equipment $equipment): EquipmentResource
    {
        $changed = $this->states->transition(
            $equipment,
            EquipmentStatus::from($request->string('status')->toString()),
            $request->input('reason'),
            $request->user(),
            manual: true,
        );

        $changed->load('category:id,name,is_active');
        $this->applyEffectiveStatus(collect([$changed]));

        return new EquipmentResource($changed);
    }

    public function history(ListEquipmentHistoryRequest $request, Equipment $equipment): AnonymousResourceCollection
    {
        $events = $this->history->paginate($equipment, [
            'type' => $request->input('type'),
            'from' => $request->input('from'),
            'to' => $request->input('to'),
        ], $request->perPage());

        return EquipmentStatusHistoryResource::collection($events->withQueryString());
    }

    
    private function applyEffectiveStatus(Collection $equipment): void
    {
        $map = $this->availability->effectiveStatuses($equipment);

        foreach ($equipment as $item) {
            $item->setAttribute('effective_status', $map[$item->id] ?? $item->status->value);
        }
    }
}