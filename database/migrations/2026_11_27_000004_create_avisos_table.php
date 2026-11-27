<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('avisos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->enum('tipo', ['suscripcion', 'subida', 'gasto_raro', 'euribor']);
            $t->string('clave', 120);
            $t->string('titulo', 160);
            $t->string('detalle', 255);
            $t->json('datos')->nullable();
            $t->dateTime('descartado_en')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'clave']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avisos');
    }
};
