<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'prorroga_relevo_hasta')) {
                $table->timestamp('prorroga_relevo_hasta')->nullable()->after('acceso_hasta')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'prorroga_relevo_hasta')) {
                $table->dropColumn('prorroga_relevo_hasta');
            }
        });
    }
};
