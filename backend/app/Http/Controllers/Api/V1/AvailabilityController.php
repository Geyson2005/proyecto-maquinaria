<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Availability\AvailabilityQueryRequest;
use App\Http\Requests\Availability\EquipmentAvailabilityRequest;
use App\Http\Requests\Availability\EquipmentCalendarRequest;
use App\Http\Resources\AvailabilityResource;
use App\Models\Equipment;
use App\Services\Availability\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AvailabilityController extends Controller
{
    public function __construct(private readonly AvailabilityService $availability) {}

    public function index(AvailabilityQueryRequest $request): AnonymousResourceCollection
    {
        $results = $this->availability->query(
            $request->string('start')->toString(),
            $request->string('end')->toString(),
            [
                'category_id' => $request->input('category_id'),
                'equipment_id' => $request->input('equipment_id'),
                'search' => $request->searchTerm(),
                'availability' => $request->input('availability') ?? 'all',
            ],
            $request->perPage(),
        );

        return AvailabilityResource::collection($results->withQueryString());
    }

    public function equipment(EquipmentAvailabilityRequest $request, Equipment $equipment): JsonResponse
    {
        $equipment->loadMissing('category:id,name');

        return response()->json([
            'data' => $this->availability->forEquipment(
                $equipment,
                $request->string('start')->toString(),
                $request->string('end')->toString(),
            ),
        ]);
    }

    public function calendar(EquipmentCalendarRequest $request, Equipment $equipment): JsonResponse
    {
        return response()->json([
            'data' => $this->availability->calendar($equipment, $request->string('month')->toString()),
        ]);
    }
}