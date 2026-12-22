<?php

namespace Database\Seeders;

use App\Modules\SubjectsGrades\Models\Grade;
use App\Modules\SubjectsGrades\Models\Subject;
use Illuminate\Database\Seeder;

class SubjectSeeder extends Seeder
{
    public function run(): void
    {
        $subjects = [
            ['slug' => 'arabic', 'name_ar' => 'اللغة العربية', 'name_en' => 'Arabic', 'icon' => 'book-open'],
            ['slug' => 'english', 'name_ar' => 'اللغة الإنجليزية', 'name_en' => 'English', 'icon' => 'languages'],
            ['slug' => 'mathematics', 'name_ar' => 'الرياضيات', 'name_en' => 'Mathematics', 'icon' => 'calculator'],
            ['slug' => 'science', 'name_ar' => 'العلوم', 'name_en' => 'Science', 'icon' => 'flask-conical'],
            ['slug' => 'social-studies', 'name_ar' => 'الدراسات الاجتماعية', 'name_en' => 'Social Studies', 'icon' => 'globe'],
            ['slug' => 'physics', 'name_ar' => 'الفيزياء', 'name_en' => 'Physics', 'icon' => 'atom'],
            ['slug' => 'chemistry', 'name_ar' => 'الكيمياء', 'name_en' => 'Chemistry', 'icon' => 'test-tubes'],
            ['slug' => 'biology', 'name_ar' => 'الأحياء', 'name_en' => 'Biology', 'icon' => 'dna'],
            ['slug' => 'history', 'name_ar' => 'التاريخ', 'name_en' => 'History', 'icon' => 'landmark'],
            ['slug' => 'geography', 'name_ar' => 'الجغرافيا', 'name_en' => 'Geography', 'icon' => 'map'],
            ['slug' => 'french', 'name_ar' => 'اللغة الفرنسية', 'name_en' => 'French', 'icon' => 'book'],
        ];

        foreach ($subjects as $subject) {
            Subject::query()->updateOrCreate(['slug' => $subject['slug']], $subject + ['is_active' => true]);
        }

        // Map preparatory vs secondary subjects idempotently
        $prepGrades = Grade::query()->where('stage', 'preparatory')->get();
        $secGrades = Grade::query()->where('stage', 'secondary')->get();

        $prepSlugs = ['arabic', 'english', 'mathematics', 'science', 'social-studies'];
        $secSlugs = ['arabic', 'english', 'mathematics', 'physics', 'chemistry', 'biology', 'history', 'geography', 'french'];

        $prepSubjectIds = Subject::query()->whereIn('slug', $prepSlugs)->pluck('id')->all();
        $secSubjectIds = Subject::query()->whereIn('slug', $secSlugs)->pluck('id')->all();

        foreach ($prepGrades as $grade) {
            $grade->subjects()->syncWithoutDetaching($prepSubjectIds);
        }

        foreach ($secGrades as $grade) {
            $grade->subjects()->syncWithoutDetaching($secSubjectIds);
        }
    }
}
