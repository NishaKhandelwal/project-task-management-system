<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserRoleSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'test@example.com')
            ->firstOrFail();

        $admin->update([
            'role' => 'admin',
        ]);
    }
}
