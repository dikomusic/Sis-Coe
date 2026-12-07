<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("UPDATE parentescos SET aplica_limite_edad = true WHERE UPPER(TRIM(nombre)) LIKE 'HIJ%'");
    }

    public function down(): void
    {
        DB::statement("UPDATE parentescos SET aplica_limite_edad = false WHERE UPPER(TRIM(nombre)) LIKE 'HIJ%'");
    }
};
