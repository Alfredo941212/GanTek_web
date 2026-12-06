<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrecioLeche extends Model
{
    protected $table = 'precios_leche';

    protected $fillable = [
        'user_id',
        'precio_litro',
        'fecha_inicio',
        'fecha_fin',
    ];

    protected $casts = [
        'precio_litro' => 'decimal:2',
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}