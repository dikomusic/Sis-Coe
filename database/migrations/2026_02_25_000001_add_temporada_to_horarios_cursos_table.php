<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('horarios_cursos', function (Blueprint $table) {
            if (!Schema::hasColumn('horarios_cursos', 'temporada')) {
                $table->string('temporada', 20)->default('REGULAR')->after('activo');
            }
            if (!Schema::hasColumn('horarios_cursos', 'co_instructor_id')) {
                $table->foreignId('co_instructor_id')->nullable()->after('instructor_id')->constrained('instructores')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('horarios_cursos', function (Blueprint $table) {
            if (Schema::hasColumn('horarios_cursos', 'co_instructor_id')) {
                $table->dropForeign(['co_instructor_id']);
                $table->dropColumn('co_instructor_id');
            }
            if (Schema::hasColumn('horarios_cursos', 'temporada')) {
                $table->dropColumn('temporada');
            }
        });
    }
};
