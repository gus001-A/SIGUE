<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Aviso de actividades: el docente decide si avisa a los alumnos al publicar
 * y cuánto tiempo antes de la entrega se les manda un recordatorio.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $t) {
            $t->boolean('notify_students')->default(true);
            $t->unsignedInteger('remind_before')->nullable();   // minutos antes de la fecha límite
            $t->timestamp('reminded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $t) {
            $t->dropColumn(['notify_students', 'remind_before', 'reminded_at']);
        });
    }
};
