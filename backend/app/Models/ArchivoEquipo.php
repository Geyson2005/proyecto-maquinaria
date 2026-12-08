<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Relaciona un archivo almacenado con el equipo y el usuario que lo subió.
class ArchivoEquipo extends Model
{
    protected $table = 'archivos_equipos';

    protected $fillable = [
        'equipo_id',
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

    public function equipos(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'equipo_id');
    }

    public function responsableSubida(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'subido_por');
    }
}
