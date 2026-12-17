<?php

namespace App\Models;

use Database\Factories\CategoriaTramiteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategoriaTramite extends Model
{
    /** @use HasFactory<CategoriaTramiteFactory> */
    use HasFactory;

    protected $table = 'categorias_tramites';

    protected $fillable = ['clave', 'nombre', 'descripcion', 'imagen', 'icono', 'estilo', 'orden'];

    /** @return HasMany<Tramite, $this> */
    public function tramites(): HasMany
    {
        return $this->hasMany(Tramite::class);
    }
}
