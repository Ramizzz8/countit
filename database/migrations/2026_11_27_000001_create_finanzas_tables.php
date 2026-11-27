<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('es_demo')->default(false)->index();
            $t->dateTime('caduca_en')->nullable();
            $t->dateTime('bienvenida_en')->nullable();
        });

        Schema::create('cuentas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('nombre', 60);
            $t->enum('tipo', ['corriente', 'ahorro', 'tarjeta']);
            $t->string('banco', 60)->nullable();
            $t->char('ultimos4', 4)->nullable();
            $t->bigInteger('saldo_inicial_centimos')->default(0);
            $t->timestamps();
        });

        Schema::create('importaciones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cuenta_id')->constrained('cuentas')->cascadeOnDelete();
            $t->string('archivo', 255);
            $t->unsignedInteger('nuevos')->default(0);
            $t->unsignedInteger('repetidos')->default(0);
            $t->unsignedInteger('errores')->default(0);
            $t->json('errores_detalle')->nullable();
            $t->timestamps();
        });

        Schema::create('movimientos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cuenta_id')->constrained('cuentas')->cascadeOnDelete();
            $t->foreignId('importacion_id')->nullable()->constrained('importaciones')->nullOnDelete();
            $t->date('fecha');
            $t->unsignedInteger('orden')->default(0);
            $t->string('concepto', 255);
            $t->string('concepto_normalizado', 255);
            $t->bigInteger('importe_centimos');
            $t->bigInteger('saldo_centimos')->nullable();
            $t->string('categoria', 30)->default('sin_categoria');
            $t->enum('categoria_por', ['regla', 'persona', 'ninguna'])->default('ninguna');
            $t->string('nota', 255)->nullable();
            $t->char('huella', 64);
            $t->timestamps();
            $t->unique(['cuenta_id', 'huella']);
            $t->index(['cuenta_id', 'fecha']);
            $t->index('categoria');
        });

        Schema::create('plantillas_importacion', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->char('firma', 64);
            $t->json('columnas');
            $t->string('separador', 1)->nullable();
            $t->unsignedInteger('filas_saltar')->default(0);
            $t->timestamps();
            $t->unique(['user_id', 'firma']);
        });

        Schema::create('reglas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('texto', 60);
            $t->string('categoria', 30);
            $t->integer('prioridad')->default(0);
            $t->timestamps();
            $t->index(['user_id', 'prioridad']);
        });

        Schema::create('instrumentos', function (Blueprint $t) {
            $t->id();
            $t->string('simbolo', 20)->unique();
            $t->string('simbolo_fuente', 40);
            $t->string('isin', 12)->nullable();
            $t->string('nombre', 120);
            $t->enum('tipo', ['etf', 'accion']);
            $t->char('divisa', 3);
            $t->timestamps();
        });

        Schema::create('precios_instrumento', function (Blueprint $t) {
            $t->id();
            $t->foreignId('instrumento_id')->constrained('instrumentos')->cascadeOnDelete();
            $t->date('fecha');
            $t->decimal('apertura', 14, 4);
            $t->decimal('maximo', 14, 4);
            $t->decimal('minimo', 14, 4);
            $t->decimal('cierre', 14, 4);
            $t->unique(['instrumento_id', 'fecha']);
        });

        Schema::create('posiciones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('instrumento_id')->constrained('instrumentos');
            $t->decimal('participaciones', 16, 6);
            $t->decimal('precio_medio', 14, 4);
            $t->date('fecha_compra');
            $t->timestamps();
        });

        Schema::create('tipos_cambio', function (Blueprint $t) {
            $t->id();
            $t->char('divisa', 3);
            $t->date('fecha');
            $t->decimal('por_euro', 14, 6);
            $t->unique(['divisa', 'fecha']);
        });

        Schema::create('indices_ipc', function (Blueprint $t) {
            $t->id();
            $t->string('grupo', 10);
            $t->date('periodo');
            $t->decimal('indice', 10, 3);
            $t->decimal('variacion_anual', 6, 2)->nullable();
            $t->unique(['grupo', 'periodo']);
        });

        Schema::create('sincronizaciones', function (Blueprint $t) {
            $t->id();
            $t->string('fuente', 20)->index();
            $t->enum('estado', ['ok', 'error']);
            $t->text('mensaje')->nullable();
            $t->unsignedInteger('filas')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['sincronizaciones', 'indices_ipc', 'tipos_cambio', 'posiciones', 'precios_instrumento', 'instrumentos', 'reglas', 'plantillas_importacion', 'movimientos', 'importaciones', 'cuentas'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['es_demo', 'caduca_en', 'bienvenida_en']));
    }
};
