<?php

namespace App\Models;

use App\Modules\Courses\Models\Course;
use App\Modules\Courses\Models\Enrollment;
use App\Modules\Students\Models\StudentProfile;
use App\Modules\Teachers\Models\TeacherProfile;
use App\Modules\TeacherApplications\Models\TeacherApplication;
use App\Modules\UsersRoles\Models\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'status',
        'locale',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user')
            ->withPivot(['assigned_by', 'assigned_at']);
    }

    public function roleNames(): array
    {
        if ($this->relationLoaded('roles')) {
            return $this->roles->pluck('name')->values()->all();
        }

        return $this->roles()->pluck('name')->values()->all();
    }

    public function hasRole(string $role): bool
    {
        return in_array($role, $this->roleNames(), true);
    }

    public function hasAnyRole(array $roles): bool
    {
        $userRoles = $this->roleNames();

        foreach ($roles as $role) {
            if (in_array($role, $userRoles, true)) {
                return true;
            }
        }

        return false;
    }

    public function assignRole(string $roleName, ?int $assignedBy = null): void
    {
        $role = Role::query()->where('name', $roleName)->firstOrFail();

        $this->roles()->syncWithoutDetaching([
            $role->id => [
                'assigned_by' => $assignedBy,
                'assigned_at' => now(),
            ],
        ]);
        $this->unsetRelation('roles');
    }

    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class, 'user_id');
    }

    public function teacherProfile(): HasOne
    {
        return $this->hasOne(TeacherProfile::class, 'user_id');
    }

    public function teacherApplications(): HasMany
    {
        return $this->hasMany(TeacherApplication::class, 'user_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'user_id');
    }

    public function favoriteCourses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'favorites', 'user_id', 'course_id')
            ->withPivot('created_at');
    }
}
