<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('
            create OR REPLACE view admin_todos_view as
                SELECT u.name, u.email, t.title, t.description, t.completed
                FROM users u
                INNER JOIN  todos t ON u.id = t.user_id;
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS admin_todos_view');
    }
};
