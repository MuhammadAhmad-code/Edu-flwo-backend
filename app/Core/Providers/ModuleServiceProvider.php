<?php

namespace App\Core\Providers;

use App\Core\Contracts\AiProviderInterface;
use App\Core\Contracts\PaymentGatewayInterface;
use App\Core\Contracts\VideoProviderInterface;
use App\Modules\AiAssistant\Services\UnconfiguredAiProvider;
use App\Modules\Courses\Models\Course;
use App\Modules\Courses\Policies\CoursePolicy;
use App\Modules\LessonsMedia\Services\MockVideoProvider;
use App\Modules\Payments\Services\UnconfiguredPaymentGateway;
use App\Modules\TeacherApplications\Models\TeacherApplication;
use App\Modules\TeacherApplications\Policies\TeacherApplicationPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(VideoProviderInterface::class, MockVideoProvider::class);
        $this->app->bind(PaymentGatewayInterface::class, UnconfiguredPaymentGateway::class);
        $this->app->bind(AiProviderInterface::class, UnconfiguredAiProvider::class);
    }

    public function boot(): void
    {
        Gate::policy(TeacherApplication::class, TeacherApplicationPolicy::class);
        Gate::policy(Course::class, CoursePolicy::class);

        RateLimiter::for('auth', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('activation-codes', function (Request $request): Limit {
            return Limit::perMinute(8)->by(($request->user()?->id ?? 'guest').'|'.$request->ip());
        });

        RateLimiter::for('ai-assistant', function (Request $request): Limit {
            return Limit::perMinute(20)->by(($request->user()?->id ?? 'guest').'|'.$request->ip());
        });
    }
}
