<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bancos compartidos de SIGUE (para todas las instituciones):
 *  - bank_resources: material didáctico (PDF, Office, videos, imágenes, enlaces) por materia y tema.
 *  - bank_questions: preguntas de examen por materia y tema, con justificación obligatoria.
 * Los docentes los alimentan y el superadministrador los depura.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_resources', function (Blueprint $t) {
            $t->id();
            $t->string('subject', 150)->index();
            $t->string('level', 40)->nullable();
            $t->string('topic', 150)->index();
            $t->string('title', 200);
            $t->text('description')->nullable();
            $t->string('kind', 20);                 // pdf | word | excel | powerpoint | video | imagen | enlace | archivo
            $t->string('path')->nullable();
            $t->string('file_name')->nullable();
            $t->unsignedBigInteger('size')->nullable();
            $t->string('url', 500)->nullable();
            $t->foreignId('institution_id')->nullable();
            $t->foreignId('user_id')->nullable();
            $t->string('author', 150)->nullable();
            $t->unsignedInteger('uses')->default(0);
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('bank_questions', function (Blueprint $t) {
            $t->id();
            $t->string('subject', 150)->index();
            $t->string('level', 40)->nullable();
            $t->string('topic', 150)->index();
            $t->json('question');
            $t->text('justification');
            $t->foreignId('institution_id')->nullable();
            $t->foreignId('user_id')->nullable();
            $t->string('author', 150)->nullable();
            $t->unsignedInteger('uses')->default(0);
            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_questions');
        Schema::dropIfExists('bank_resources');
    }
};
