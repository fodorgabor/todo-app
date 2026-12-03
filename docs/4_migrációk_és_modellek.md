Migráció: adatbázis-szerkezet létrehozása

Új migráció létrehozása:
    `php artisan make:migration add_role_to_user_table --table=users`

Migrációs file tartalma:
    ```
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
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', ['admin', 'user'])
                    ->default('user')
                    ->after('password');
            });
        }

        /**
        * Reverse the migrations.
        */
        public function down(): void
        {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('role');
            });
        }
    };
    ```

Modell létrehozása:
`php artisan make:model Todo -m`

Migration létrehozása:
`php artisan make:migration create_admin_todos_view`

Migrációk ellenörzése:
`php artisan migrate:status`