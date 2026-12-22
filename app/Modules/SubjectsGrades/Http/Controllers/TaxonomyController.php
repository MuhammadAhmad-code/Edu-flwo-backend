<?php

namespace App\Modules\SubjectsGrades\Http\Controllers;

use App\Core\Support\ApiResponse;
use App\Http\Controllers\Controller;
use App\Modules\SubjectsGrades\Models\Grade;
use App\Modules\SubjectsGrades\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaxonomyController extends Controller
{
    public function grades(): JsonResponse
    {
        $grades = Grade::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name_ar', 'name_en', 'slug', 'stage', 'sort_order']);

        return ApiResponse::success($grades);
    }

    public function subjects(Request $request): JsonResponse
    {
        $query = Subject::query()->where('is_active', true)->orderBy('name_ar');

        if ($request->filled('grade_id')) {
            $gradeId = (int) $request->input('grade_id');
            $query->whereHas('grades', fn ($q) => $q->where('grades.id', $gradeId));
        }

        return ApiResponse::success($query->get(['id', 'name_ar', 'name_en', 'slug', 'icon']));
    }
}
