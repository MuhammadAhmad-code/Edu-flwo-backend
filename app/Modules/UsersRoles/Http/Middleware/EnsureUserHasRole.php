<?php

namespace App\Modules\UsersRoles\Http\Middleware;

use App\Core\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return ApiResponse::error('Unauthenticated.', 401, 'UNAUTHENTICATED');
        }

        if ($user->status !== 'active') {
            return ApiResponse::error('Account is not active.', 403, 'ACCOUNT_INACTIVE');
        }

        if ($roles !== [] && ! $user->hasAnyRole($roles)) {
            return ApiResponse::error('Forbidden: insufficient role permissions.', 403, 'FORBIDDEN_ROLE');
        }

        return $next($request);
    }
}
