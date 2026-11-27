<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('euribor', function (Blueprint $t) {
            $t->id();
            $t->date('periodo')->unique();
            $t->decimal('valor', 6, 3);
        });

        Schema::create('hipotecas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->bigInteger('capital_pendiente_centimos');
            $t->bigInteger('valor_vivienda_centimos')->nullable();
            $t->unsignedSmallInteger('anos_restantes');
            $t->decimal('diferencial', 5, 3);
            $t->unsignedTinyInteger('mes_revision');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hipotecas');
        Schema::dropIfExists('euribor');
    }
};
