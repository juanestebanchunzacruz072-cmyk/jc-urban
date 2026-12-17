<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImagenProducto extends Model
{
    protected $table = 'imagen_producto';

    protected $fillable = ['id_producto', 'url_imagen', 'principal'];

    protected $appends = ['url'];

    protected function casts(): array
    {
        return ['principal' => 'boolean'];
    }

    /**
     * URL pública accesible para el navegador.
     */
    public function getUrlAttribute(): string
    {
        if (empty($this->url_imagen)) {
            return 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=600&q=80';
        }

        if (str_starts_with($this->url_imagen, 'http://') || str_starts_with($this->url_imagen, 'https://')) {
            return $this->url_imagen;
        }

        return asset('storage/'.ltrim($this->url_imagen, '/'));
    }

    /** Producto al que pertenece la imagen. */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'id_producto');
    }
}
