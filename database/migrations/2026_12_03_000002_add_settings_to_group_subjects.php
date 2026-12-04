<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Ajustes de cada clase que decide su docente (por ejemplo, si da o no puntos extra). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('group_subjects', function (Blueprint $t) {
            $t->json('settings')->nullable()->after('color');
        });
    }

    public function down(): void
    {
        Schema::table('group_subjects', function (Blueprint $t) {
            $t->dropColumn('settings');
        });
    }
};
