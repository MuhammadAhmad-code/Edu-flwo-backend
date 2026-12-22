<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Core\Support\ApiResponse;
use App\Http\Controllers\Controller;
use App\Modules\Auth\Http\Requests\LoginRequest;
use App\Modules\Auth\Http\Requests\MobileTokenRequest;
use App\Modules\Auth\Http\Requests\RegisterRequest;
use App\Modules\Auth\Http\Requests\UpdatePasswordRequest;
use App\Modules\Auth\Http\Requests\UpdateProfileRequest;
use App\Modules\Auth\Http\Resources\UserResource;
use App\Modules\Auth\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->authService->registerStudent($request->validated());

        if ($request->hasSession()) {
            Auth::guard('web')->login($user);
            $request->session()->regenerate();
        }

        return ApiResponse::created(new UserResource($user), 'تم إنشاء الحساب بنجاح.');
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $this->authService->verifyCredentials($data['identifier'], $data['password']);

        Auth::guard('web')->login($user, (bool) ($data['remember'] ?? false));

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return ApiResponse::success(new UserResource($user), 'تم تسجيل الدخول بنجاح.');
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return ApiResponse::success(null, 'تم تسجيل الخروج بنجاح.');
    }

    public function mobileToken(MobileTokenRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $this->authService->verifyCredentials($data['identifier'], $data['password']);

        $abilities = array_map(
            static fn (string $role): string => "role:{$role}",
            $user->roleNames()
        );

        $token = $user->createToken($data['device_name'], $abilities)->plainTextToken;

        return ApiResponse::success([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ], 'تم إصدار رمز الدخول بنجاح.');
    }

    public function revokeMobileToken(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return ApiResponse::success(null, 'تم إلغاء رمز الدخول بنجاح.');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['roles', 'studentProfile.grade', 'teacherProfile']);

        return ApiResponse::success(new UserResource($user));
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $user->fill(collect($validated)->only(['name', 'email', 'phone', 'locale'])->toArray())->save();

        if ($user->studentProfile && (array_key_exists('grade_id', $validated) || array_key_exists('governorate', $validated))) {
            $user->studentProfile->fill(
                collect($validated)->only(['grade_id', 'governorate'])->toArray()
            )->save();
        }

        return ApiResponse::success(
            new UserResource($user->fresh(['roles', 'studentProfile.grade', 'teacherProfile'])),
            'تم تحديث البيانات بنجاح.'
        );
    }

    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $request->user()->update([
            'password' => $request->validated()['password'],
        ]);

        return ApiResponse::success(null, 'تم تحديث كلمة المرور بنجاح.');
    }
}
