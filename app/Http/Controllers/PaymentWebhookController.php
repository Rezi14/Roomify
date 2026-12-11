<?php

namespace App\Http\Controllers;

use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService
    ) {}

    public function midtrans(Request $request): JsonResponse
    {
        $handled = $this->paymentService->handleMidtransWebhook($request->all());

        if (! $handled) {
            return response()->json(['message' => 'Invalid signature or payload'], 403);
        }

        return response()->json(['message' => 'OK']);
    }
}
