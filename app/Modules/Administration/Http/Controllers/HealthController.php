<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Core\Support\ApiResponse;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    public function index(): JsonResponse
    {
        $dbStatus = 'disconnected';
        $driver = config('database.default');

        try {
            DB::connection()->getPdo();
            $dbStatus = 'connected';
        } catch (Throwable) {
            $dbStatus = 'unavailable';
        }

        return ApiResponse::success([
            'status' => 'ok',
            'app' => config('app.name'),
            'database' => $dbStatus,
            'driver' => $driver,
        ], 'EduFlow API is healthy.');
    }

    public function csrfCheck(Request $request): JsonResponse
    {
        return ApiResponse::success([
            'csrf_verified' => true,
            'has_session' => $request->hasSession(),
        ], 'CSRF and session handshake verified.');
    }
}
