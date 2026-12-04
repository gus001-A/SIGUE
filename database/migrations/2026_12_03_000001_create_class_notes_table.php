<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Anotaciones del docente en una clase: observaciones por alumno (o generales para todo el grupo)
 * con tipo de registro, conducta, participación y puntos extra. Se borran de forma lógica.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_notes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('institution_id')->constrained()->cascadeOnDelete();
            $t->foreignId('group_subject_id')->constrained('group_subjects')->cascadeOnDelete();
            // null = anotación general para todo el grupo
            $t->foreignId('student_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('period_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->date('date');
            $t->string('type', 20)->default('academico');      // academico | conducta | participacion | reconocimiento | incidencia
            $t->string('body', 250)->nullable();
            $t->string('conduct', 20)->nullable();              // excelente | buena | regular | necesita_mejorar
            $t->decimal('participation', 4, 1)->nullable();     // 0 a 10
            $t->smallInteger('extra_points')->nullable();       // puntos extra (puede ser negativo para corregir)
            $t->boolean('visible_to_family')->default(true);
            $t->timestamps();
            $t->softDeletes();
            $t->index(['group_subject_id', 'student_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_notes');
    }
};
