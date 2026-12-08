<?php

namespace App\Models;

use App\Enums\EstadoPago;
use App\Enums\MetodoPago;
use Database\Factories\PagoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pago extends Model
{
    use HasFactory;

    protected $table = 'pagos';

    // Los servicios fijan el código, el alquiler, la anulación y la autoría.
    // La base de datos protege los datos del pago una vez registrado.
    protected $fillable = [
        'monto',
        'metodo',
        'fecha_pago',
        'referencia',
        'notas',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'metodo' => MetodoPago::class,
            'estado' => EstadoPago::class,
            'fecha_pago' => 'date',
            'anulado_en' => 'datetime',
        ];
    }

    public function alquiler(): BelongsTo
    {
        return $this->belongsTo(Alquiler::class, 'alquiler_id');
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'creado_por');
    }

    public function anulador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'anulado_por');
    }

    // Pagos vigentes (los anulados no cuentan para el total pagado ni el saldo).
    public function scopeVigente(Builder $consulta): Builder
    {
        return $consulta->where('estado', EstadoPago::Vigente->value);
    }

    protected static function newFactory(): PagoFactory
    {
        return PagoFactory::new();
    }
}
