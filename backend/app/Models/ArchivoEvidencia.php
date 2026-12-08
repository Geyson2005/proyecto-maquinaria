<?php

namespace App\Models;

use Database\Factories\ArchivoEvidenciaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Conserva la referencia y los datos del archivo utilizado como evidencia.
class ArchivoEvidencia extends Model
{
    protected $table = 'archivos_evidencias';

    use HasFactory;

    protected $fillable = [
        'tipo_entidad',
        'entidad_id',
        'clase',
        'ruta',
        'nombre_original',
        'mime',
        'tamano',
        'subido_por',
    ];

    protected function casts(): array
    {
        return [
            'tamano' => 'integer',
        ];
    }

    public function responsableSubida(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'subido_por');
    }

    protected static function newFactory(): ArchivoEvidenciaFactory
    {
        return ArchivoEvidenciaFactory::new();
    }
}
