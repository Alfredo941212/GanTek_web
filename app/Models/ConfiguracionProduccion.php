<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConfiguracionProduccion extends Model
{
    protected $fillable = [
        'user_id',
        'meta_diaria_litros',
        'precio_litro',
    ];

    protected $casts = [
        'meta_diaria_litros' => 'decimal:2',
        'precio_litro' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}