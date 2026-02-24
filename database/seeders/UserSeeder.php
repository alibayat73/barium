<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'sender@barium.test'],
            [
                'name' => 'Sample Sender',
                'password' => Hash::make('password'),
                'role' => UserRole::Sender,
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'driver@barium.test'],
            [
                'name' => 'Sample Driver',
                'password' => Hash::make('password'),
                'role' => UserRole::Driver,
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'platform@barium.test'],
            [
                'name' => 'Platform System',
                'password' => Hash::make('password'),
                'role' => UserRole::Platform,
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'tax@barium.test'],
            [
                'name' => 'Tax System',
                'password' => Hash::make('password'),
                'role' => UserRole::Tax,
            ],
        );
    }
}
