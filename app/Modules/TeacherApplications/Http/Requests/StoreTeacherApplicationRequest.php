<?php

namespace App\Modules\TeacherApplications\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

class StoreTeacherApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'min:3', 'max:160'],
            'phone' => ['required', 'string', 'regex:/^\+?20[0-9]{10}$|^01[0125][0-9]{8}$/'],
            'email' => ['required', 'email', 'max:160'],
            'bio' => ['required', 'string', 'min:20', 'max:3000'],
            'grade_ids' => ['required', 'array', 'min:1'],
            'grade_ids.*' => ['integer', 'distinct', 'exists:grades,id'],
            'subject_ids' => ['required', 'array', 'min:1'],
            'subject_ids.*' => ['integer', 'distinct', 'exists:subjects,id'],
            'cv_file' => ['nullable', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:5120'],
            'sample_video_url' => ['nullable', 'url:https', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $file = $this->file('cv_file');
            if (! $file instanceof UploadedFile) {
                return;
            }

            // Inspect real file content (magic bytes + finfo MIME), never trusting extension alone.
            $realPath = $file->getRealPath();
            if ($realPath === false || ! is_readable($realPath)) {
                $validator->errors()->add('cv_file', 'تعذر قراءة ملف السيرة الذاتية.');

                return;
            }

            $handle = fopen($realPath, 'rb');
            $header = $handle !== false ? fread($handle, 5) : false;
            if ($handle !== false) {
                fclose($handle);
            }

            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $detectedMime = $finfo->file($realPath);

            if ($header !== '%PDF-' || $detectedMime !== 'application/pdf') {
                $validator->errors()->add('cv_file', 'يجب أن يكون ملف السيرة الذاتية بصيغة PDF حقيقية.');
            }
        });
    }
}
