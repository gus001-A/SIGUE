<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El docente decide si acepta trabajos fuera de tiempo. Si no, al pasar la fecha límite
 * el alumno ya no puede subir ni cambiar nada de la tarea.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $t) {
            $t->boolean('accept_late')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $t) {
            $t->dropColumn('accept_late');
        });
    }
};
