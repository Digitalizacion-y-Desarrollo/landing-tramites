<?php

namespace App\Models;

use Database\Factories\TramiteFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tramite extends Model
{
    /** @use HasFactory<TramiteFactory> */
    use HasFactory;

    protected $table = 'tramites';

    protected $fillable = [
        'categoria_tramite_id', 'identificador', 'homoclave', 'dependencia', 'nombre',
        'motivo_inclusion', 'requisitos_observaciones', 'hoja', 'fila', 'datos_contacto', 'activo', 'orden',
    ];

    protected function casts(): array
    {
        return ['fila' => 'integer', 'datos_contacto' => 'array', 'activo' => 'boolean'];
    }

    /** @return BelongsTo<CategoriaTramite, $this> */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaTramite::class, 'categoria_tramite_id');
    }

    /** @param Builder<Tramite> $query */
    #[Scope]
    protected function disponibles(Builder $query): void
    {
        $query->where('activo', true);
    }
}
