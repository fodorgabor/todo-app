<?php

namespace Database\Seeders;

use App\Models\Todo;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TodoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function () {
            
            $admin = User::where('email','admin@example.com')->firstOrFail();
            $user = User::where('email','user@example.com')->firstOrFail();

            Todo::firstOrCreate([
                'user_id' => $admin->id,
                'title' => 'Admin Task 1',
            ]);

            Todo::firstOrCreate([
                'user_id' => $user->id,
                'title' => 'User Task 1',
            ]);
         });
    }
}
