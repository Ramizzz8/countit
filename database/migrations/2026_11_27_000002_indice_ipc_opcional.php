<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** El INE publica un avance del IPC general con la variación anual y sin el índice: el índice puede faltar. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('indices_ipc', fn (Blueprint $t) => $t->decimal('indice', 10, 3)->nullable()->change());
    }

    public function down(): void
    {
        Schema::table('indices_ipc', fn (Blueprint $t) => $t->decimal('indice', 10, 3)->nullable(false)->change());
    }
};
