<?php

namespace Database\Seeders;

use App\Modules\UsersRoles\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'student', 'display_name_ar' => 'طالب', 'display_name_en' => 'Student'],
            ['name' => 'teacher', 'display_name_ar' => 'معلم', 'display_name_en' => 'Teacher'],
            ['name' => 'admin', 'display_name_ar' => 'مسؤول النظام', 'display_name_en' => 'Administrator'],
        ];

        foreach ($roles as $role) {
            Role::query()->updateOrCreate(['name' => $role['name']], $role);
        }
    }
}
