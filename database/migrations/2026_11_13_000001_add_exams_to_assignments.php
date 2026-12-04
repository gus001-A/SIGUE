<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Exámenes (tipo Google Forms) dentro del Classroom:
 *  - assignments.questions: preguntas con su clave de respuestas y puntos.
 *  - assignments.quiz_settings: tiempo límite, orden aleatorio y cuándo ver resultados.
 *  - submissions.answers / answer_scores: respuestas del alumno y puntos por pregunta.
 *  - submissions.started_at: inicio del examen (para el tiempo límite).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $t) {
            $t->json('questions')->nullable()->after('rubric');
            $t->json('quiz_settings')->nullable()->after('questions');
        });
        Schema::table('submissions', function (Blueprint $t) {
            $t->json('answers')->nullable()->after('content');
            $t->json('answer_scores')->nullable()->after('answers');
            $t->timestamp('started_at')->nullable()->after('answer_scores');
        });
    }

    public function down(): void
    {
        Schema::table('submissions', fn (Blueprint $t) => $t->dropColumn(['answers', 'answer_scores', 'started_at']));
        Schema::table('assignments', fn (Blueprint $t) => $t->dropColumn(['questions', 'quiz_settings']));
    }
};
