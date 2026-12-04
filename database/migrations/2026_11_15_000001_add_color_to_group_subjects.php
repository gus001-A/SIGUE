<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Color personalizado de cada clase (lo elige el docente; lo ven también los alumnos). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('group_subjects', fn (Blueprint $t) => $t->string('color', 9)->nullable());
    }

    public function down(): void
    {
        Schema::table('group_subjects', fn (Blueprint $t) => $t->dropColumn('color'));
    }
};
