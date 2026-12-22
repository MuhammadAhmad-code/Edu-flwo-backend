<?php

namespace App\Modules\TeacherApplications\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TeacherApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isAdmin = $request->user()?->hasRole('admin') ?? false;

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'full_name' => $this->full_name,
            'phone' => $this->phone,
            'email' => $this->email,
            'bio' => $this->bio,
            'has_cv' => $this->cv_file_path !== null,
            'cv_endpoint' => $this->cv_file_path !== null
                ? ($isAdmin
                    ? "/api/v1/admin/teacher-applications/{$this->id}/cv"
                    : "/api/v1/teacher-applications/{$this->id}/cv")
                : null,
            'sample_video_url' => $this->sample_video_url,
            'status' => $this->status,
            'rejection_reason' => $this->rejection_reason,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'grades' => $this->whenLoaded('grades', fn () => $this->grades->map(fn ($g) => [
                'id' => $g->id,
                'name_ar' => $g->name_ar,
                'name_en' => $g->name_en,
            ])),
            'subjects' => $this->whenLoaded('subjects', fn () => $this->subjects->map(fn ($s) => [
                'id' => $s->id,
                'name_ar' => $s->name_ar,
                'name_en' => $s->name_en,
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
