<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Equipment\UploadEquipmentFileRequest;
use App\Http\Resources\EquipmentFileResource;
use App\Models\Equipment;
use App\Models\EquipmentFile;
use App\Services\Equipment\EquipmentFileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EquipmentFileController extends Controller
{
    public function __construct(private readonly EquipmentFileService $files) {}

    public function index(Equipment $equipment): AnonymousResourceCollection
    {
        Gate::authorize('viewFiles', $equipment);

        return EquipmentFileResource::collection($equipment->files()->orderByDesc('id')->get());
    }

    public function store(UploadEquipmentFileRequest $request, Equipment $equipment): JsonResponse
    {
        $record = $this->files->store($equipment, $request->file('file'), $request->user());

        return (new EquipmentFileResource($record))->response()->setStatusCode(201);
    }

    public function download(Equipment $equipment, EquipmentFile $file): StreamedResponse
    {
        Gate::authorize('viewFiles', $equipment);

        abort_unless($file->equipment_id === $equipment->id, 404);

        $disk = Storage::disk((string) config('maquinaria.files.disk'));

        abort_unless($disk->exists($file->path), 404);

        return $disk->download($file->path, $file->original_name);
    }
}