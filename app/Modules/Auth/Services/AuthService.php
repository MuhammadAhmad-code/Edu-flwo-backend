<?php

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class AuthService
{
    public function registerStudent(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'status' => 'active',
                'locale' => $data['locale'] ?? 'ar',
            ]);

            // Public registration only ever grants the student role.
            $user->assignRole('student');

            StudentProfile::query()->create([
                'user_id' => $user->id,
                'grade_id' => $data['grade_id'],
                'governorate' => $data['governorate'] ?? null,
            ]);

            return $user->load(['roles', 'studentProfile.grade']);
        });
    }

    public function verifyCredentials(string $identifier, string $password): User
    {
        $user = User::query()
            ->where('email', $identifier)
            ->orWhere('phone', $identifier)
            ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw new AuthenticationException('بيانات الدخول غير صحيحة.');
        }

        if ($user->status !== 'active') {
            throw new AuthenticationException('الحساب غير نشط حالياً.');
        }

        $user->forceFill(['last_login_at' => now()])->save();

        return $user->load(['roles', 'studentProfile.grade', 'teacherProfile']);
    }
}
