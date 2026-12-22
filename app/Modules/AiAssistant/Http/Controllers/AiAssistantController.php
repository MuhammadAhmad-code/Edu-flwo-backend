<?php

namespace App\Modules\AiAssistant\Http\Controllers;

use App\Core\Contracts\AiProviderInterface;
use App\Core\Support\ApiResponse;
use App\Core\Support\PlatformSettingService;
use App\Http\Controllers\Controller;
use App\Modules\AiAssistant\Models\AiConversation;
use App\Modules\AiAssistant\Models\AiMessage;
use App\Modules\AiAssistant\Models\AiUsageLog;
use App\Modules\AiAssistant\Services\PiiRedactor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiAssistantController extends Controller
{
    public function __construct(
        private readonly AiProviderInterface $aiProvider,
        private readonly PlatformSettingService $settings,
        private readonly PiiRedactor $redactor,
    ) {}

    public function quota(Request $request): JsonResponse
    {
        $todayLog = AiUsageLog::query()
            ->where('user_id', $request->user()->id)
            ->where('date_bucket', now()->toDateString())
            ->first();

        $dailyRequestLimit = $this->settings->get('ai_daily_request_limit');
        $dailyTokenLimit = $this->settings->get('ai_daily_token_limit');

        return ApiResponse::success([
            'provider_configured' => $this->aiProvider->isConfigured(),
            'provider_status' => $this->settings->get('ai_provider_status', 'pending_configuration'),
            'daily_request_limit' => $dailyRequestLimit,
            'daily_token_limit' => $dailyTokenLimit,
            'used_requests_today' => $todayLog?->requests_count ?? 0,
            'used_tokens_today' => $todayLog?->total_tokens ?? 0,
        ]);
    }

    public function conversations(Request $request): JsonResponse
    {
        $items = AiConversation::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(20);

        return ApiResponse::paginated($items);
    }

    public function storeConversation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'lesson_id' => ['nullable', 'integer', 'exists:lessons,id'],
            'title' => ['nullable', 'string', 'max:200'],
        ]);

        $conversation = AiConversation::query()->create([
            'user_id' => $request->user()->id,
            'course_id' => $validated['course_id'] ?? null,
            'lesson_id' => $validated['lesson_id'] ?? null,
            'title' => $validated['title'] ?? 'محادثة تعليمية جديدة',
        ]);

        return ApiResponse::created($conversation, 'تم إنشاء المحادثة.');
    }

    public function sendMessage(Request $request, AiConversation $conversation): JsonResponse
    {
        if ($conversation->user_id !== $request->user()->id) {
            return ApiResponse::error('Forbidden.', 403, 'FORBIDDEN');
        }

        $validated = $request->validate([
            'content' => ['required', 'string', 'min:2', 'max:2000'],
        ]);

        $dailyLimit = $this->settings->get('ai_daily_request_limit');
        $todayUsage = AiUsageLog::query()
            ->where('user_id', $request->user()->id)
            ->where('date_bucket', now()->toDateString())
            ->first();

        if (is_int($dailyLimit) && ($todayUsage?->requests_count ?? 0) >= $dailyLimit) {
            return ApiResponse::error('تم الوصول للحد اليومي لاستخدام المساعد التعليمي.', 429, 'AI_QUOTA_EXCEEDED');
        }

        if (! $this->aiProvider->isConfigured()) {
            return ApiResponse::error(
                'المساعد التعليمي الذكي قيد التهيئة وبانتظار اعتماد المزود وسياسة الاستخدام.',
                503,
                'AI_PROVIDER_UNCONFIGURED'
            );
        }

        $sanitizedContent = $this->redactor->redact($validated['content']);

        $userMsg = AiMessage::query()->create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => $sanitizedContent,
            'created_at' => now(),
        ]);

        $reply = $this->aiProvider->generateReply([
            ['role' => 'user', 'content' => $sanitizedContent],
        ], '');

        $assistantMsg = AiMessage::query()->create([
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => $reply['content'],
            'input_tokens' => $reply['input_tokens'],
            'output_tokens' => $reply['output_tokens'],
            'model_name' => $reply['model'],
            'provider_name' => $this->aiProvider->driverName(),
            'estimated_cost_micros' => $reply['estimated_cost_micros'],
            'created_at' => now(),
        ]);

        return ApiResponse::created(['user_message' => $userMsg, 'assistant_message' => $assistantMsg]);
    }
}
