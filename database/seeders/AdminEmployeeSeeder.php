<?php

namespace Database\Seeders;

use App\Models\Employee;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminEmployeeSeeder extends Seeder
{
    public function run(): void
    {
        Employee::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@roae.local')],
            [
                'name' => env('ADMIN_NAME', 'مدير النظام'),
                'password' => Hash::make(env('ADMIN_PASSWORD', 'password')),
                'is_active' => true,
            ]
        );
    }
}
