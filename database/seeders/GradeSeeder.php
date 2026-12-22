<?php

namespace Database\Seeders;

use App\Modules\SubjectsGrades\Models\Grade;
use Illuminate\Database\Seeder;

class GradeSeeder extends Seeder
{
    public function run(): void
    {
        $grades = [
            ['slug' => 'first-preparatory', 'name_ar' => 'الأول الإعدادي', 'name_en' => 'First Preparatory', 'stage' => 'preparatory', 'sort_order' => 1],
            ['slug' => 'second-preparatory', 'name_ar' => 'الثاني الإعدادي', 'name_en' => 'Second Preparatory', 'stage' => 'preparatory', 'sort_order' => 2],
            ['slug' => 'third-preparatory', 'name_ar' => 'الثالث الإعدادي', 'name_en' => 'Third Preparatory', 'stage' => 'preparatory', 'sort_order' => 3],
            ['slug' => 'first-secondary', 'name_ar' => 'الأول الثانوي', 'name_en' => 'First Secondary', 'stage' => 'secondary', 'sort_order' => 4],
            ['slug' => 'second-secondary', 'name_ar' => 'الثاني الثانوي', 'name_en' => 'Second Secondary', 'stage' => 'secondary', 'sort_order' => 5],
            ['slug' => 'third-secondary', 'name_ar' => 'الثالث الثانوي', 'name_en' => 'Third Secondary', 'stage' => 'secondary', 'sort_order' => 6],
        ];

        foreach ($grades as $grade) {
            Grade::query()->updateOrCreate(['slug' => $grade['slug']], $grade + ['is_active' => true]);
        }
    }
}
