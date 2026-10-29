<?php

namespace App\Services\Equipment;

use App\Models\Equipment;
use App\Models\EquipmentFile;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class EquipmentFileService
{
    public function __construct(private readonly AuditService $audit) {}

    public function store(Equipment $equipment, UploadedFile $file, User $actor): EquipmentFile
    {
        $disk = (string) config('maquinaria.files.disk');
        $mime = (string) $file->getMimeType();

        $path = $file->store("equipment/{$equipment->id}", $disk);

        if ($path === false) {
            throw new RuntimeException('No se pudo guardar el archivo.');
        }

        try {
            return DB::transaction(function () use ($equipment, $file, $actor, $path, $mime): EquipmentFile {
                $record = EquipmentFile::create([
                    'equipment_id' => $equipment->id,
                    'kind' => str_starts_with($mime, 'image/') ? 'photo' : 'document',
                    'path' => $path,
                    'original_name' => Str::limit($file->getClientOriginalName(), 255, ''),
                    'mime' => $mime,
                    'size' => (int) $file->getSize(),
                    'uploaded_by' => $actor->id,
                ]);

                $this->audit->log(
                    'equipment_file.uploaded',
                    $record,
                    null,
                    ['equipment_id' => $equipment->id, 'original_name' => $record->original_name, 'kind' => $record->kind],
                    $actor,
                );

                return $record;
            });
        } catch (Throwable $e) {
            Storage::disk($disk)->delete($path);

            throw $e;
        }
    }
}