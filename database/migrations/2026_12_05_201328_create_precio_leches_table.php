<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('precios_leche', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->decimal('precio_litro', 10, 2);

            $table->date('fecha_inicio');

            $table->date('fecha_fin')->nullable();

            $table->timestamps();

            $table->index([
                'user_id',
                'fecha_inicio',
                'fecha_fin',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('precios_leche');
    }
};