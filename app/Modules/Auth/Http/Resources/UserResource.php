<?php

namespace App\Modules\Auth\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'status' => $this->status,
            'locale' => $this->locale,
            'roles' => $this->roleNames(),
            'student_profile' => $this->whenLoaded('studentProfile', function () {
                return $this->studentProfile ? [
                    'grade_id' => $this->studentProfile->grade_id,
                    'grade' => $this->studentProfile->relationLoaded('grade') && $this->studentProfile->grade ? [
                        'id' => $this->studentProfile->grade->id,
                        'name_ar' => $this->studentProfile->grade->name_ar,
                        'name_en' => $this->studentProfile->grade->name_en,
                        'slug' => $this->studentProfile->grade->slug,
                    ] : null,
                    'governorate' => $this->studentProfile->governorate,
                ] : null;
            }),
            'teacher_profile' => $this->whenLoaded('teacherProfile', function () {
                return $this->teacherProfile ? [
                    'slug' => $this->teacherProfile->slug,
                    'headline' => $this->teacherProfile->headline,
                    'status' => $this->teacherProfile->status,
                    'is_verified' => $this->teacherProfile->is_verified,
                ] : null;
            }),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
