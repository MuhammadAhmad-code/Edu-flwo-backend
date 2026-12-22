<?php

namespace App\Modules\Payments\Http\Controllers;

use App\Core\Contracts\PaymentGatewayInterface;
use App\Core\Support\ApiResponse;
use App\Http\Controllers\Controller;
use App\Modules\Courses\Models\Course;
use App\Modules\Courses\Models\Enrollment;
use App\Modules\Payments\Models\Order;
use App\Modules\Payments\Models\PaymentTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function __construct(private readonly PaymentGatewayInterface $gateway) {}

    public function index(Request $request): JsonResponse
    {
        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->with(['course:id,title,slug', 'transactions:id,order_id,gateway_driver,status,amount_piasters,verified_at'])
            ->latest()
            ->paginate(20);

        return ApiResponse::paginated($orders);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ]);

        $user = $request->user();
        $course = Course::query()->where('status', 'published')->findOrFail($validated['course_id']);

        $hasActive = Enrollment::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->exists();

        if ($hasActive) {
            return ApiResponse::error('أنت مشترك بالفعل في هذا الكورس.', 409, 'ALREADY_ENROLLED_ACTIVE');
        }

        $idempotencyKey = $validated['idempotency_key'] ?? Str::uuid()->toString();
        $existingOrder = Order::query()
            ->where('user_id', $user->id)
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existingOrder) {
            return ApiResponse::success([
                'order' => $existingOrder->load('course:id,title,slug'),
                'gateway_configured' => $this->gateway->isConfigured(),
            ], 'تم استرجاع الطلب القائم.');
        }

        $order = DB::transaction(function () use ($user, $course, $idempotencyKey): Order {
            $order = Order::query()->create([
                'order_number' => 'ORD-'.strtoupper(Str::random(10)),
                'user_id' => $user->id,
                'course_id' => $course->id,
                'amount_piasters' => $course->price_piasters,
                'currency' => $course->currency,
                'status' => 'pending',
                'gateway_driver' => $this->gateway->driverName(),
                'idempotency_key' => $idempotencyKey,
            ]);

            PaymentTransaction::query()->create([
                'order_id' => $order->id,
                'gateway_driver' => $this->gateway->driverName(),
                'gateway_transaction_id' => null,
                'status' => 'initiated',
                'amount_piasters' => $course->price_piasters,
            ]);

            return $order;
        });

        // Never mark pending payments as paid or simulate fake real payment success.
        $checkout = $this->gateway->initiateCheckout(
            $order->id,
            $order->order_number,
            $order->amount_piasters,
            $order->currency
        );

        return ApiResponse::created([
            'order' => $order->load('course:id,title,slug'),
            'gateway_configured' => $this->gateway->isConfigured(),
            'checkout' => $checkout,
        ], $checkout['message']);
    }

    public function webhook(Request $request, string $driver): JsonResponse
    {
        if (! $this->gateway->isConfigured() || $driver !== $this->gateway->driverName()) {
            return ApiResponse::error('Payment gateway is not configured.', 503, 'GATEWAY_UNCONFIGURED');
        }

        if (! $this->gateway->verifyWebhookSignature($request->getContent(), $request->headers->all())) {
            return ApiResponse::error('Invalid webhook signature.', 401, 'INVALID_WEBHOOK_SIGNATURE');
        }

        return ApiResponse::success(['received' => true]);
    }
}
