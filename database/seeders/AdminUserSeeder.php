<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $admin = User::query()->firstOrNew(['email' => 'admin@cloudlablatam.com']);
        $admin->forceFill([
            'name' => 'Admin',
            'password' => $admin->exists ? $admin->password : Hash::make('password'),
            'is_admin' => true,
            'two_factor_sms_enabled' => true,
        ])->save();
    }
}
