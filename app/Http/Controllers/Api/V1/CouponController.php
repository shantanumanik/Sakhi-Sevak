<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    /**
     * List all currently active promo coupons.
     */
    public function index(): JsonResponse
    {
        $coupons = Coupon::where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            })
            ->orderBy('discount_value', 'desc')
            ->get();

        return response()->json([
            'coupons' => $coupons,
        ]);
    }

    /**
     * Validate and apply a coupon against a cart subtotal.
     */
    public function validateCoupon(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string'],
            'cart_subtotal' => ['required', 'numeric', 'min:0'],
        ]);

        $code = strtoupper(trim($data['code']));
        $coupon = Coupon::where('code', $code)->first();

        if (! $coupon) {
            return response()->json([
                'message' => 'Invalid promo code. Please check and try again.',
            ], 404);
        }

        $reason = null;
        if (! $coupon->isValidFor((float) $data['cart_subtotal'], $reason)) {
            return response()->json([
                'message' => $reason ?? 'This coupon cannot be applied to your order.',
            ], 422);
        }

        $discount = $coupon->calculateDiscount((float) $data['cart_subtotal']);
        $newTotal = max(0, round((float) $data['cart_subtotal'] - $discount, 2));

        return response()->json([
            'message' => "Promo code '{$coupon->code}' applied successfully!",
            'coupon' => $coupon,
            'discount_amount' => $discount,
            'subtotal' => (float) $data['cart_subtotal'],
            'total_after_discount' => $newTotal,
        ]);
    }
}
