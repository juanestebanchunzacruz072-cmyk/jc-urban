<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Marca extends Model
{
    protected $table = 'marcas';

    protected $fillable = ['id_categoria', 'nombre', 'descripcion', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    /** Categoría a la que pertenece esta marca (Relojes, Perfumes o Accesorios). */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'id_categoria');
    }

    /** Subcategorías a las que aplica esta marca (ej. New Era solo a Gorras, Gucci a Carrieles y Billeteras). */
    public function subcategorias(): BelongsToMany
    {
        return $this->belongsToMany(Subcategoria::class, 'marca_subcategoria', 'id_marca', 'id_subcategoria');
    }

    /** Productos de esta marca. */
    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'id_marca');
    }
}
