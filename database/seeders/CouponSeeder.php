<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $coupons = [
            [
                'code' => 'WELCOME50',
                'title' => 'Flat ₹50 Off First Booking',
                'description' => 'Save ₹50 on any doorstep service order above ₹299.',
                'discount_type' => 'fixed',
                'discount_value' => 50.00,
                'min_order_value' => 299.00,
                'max_discount' => null,
                'usage_limit' => 10000,
                'starts_at' => now()->subDay(),
                'expires_at' => now()->addMonths(6),
                'is_active' => true,
            ],
            [
                'code' => 'SAKHI100',
                'title' => 'Mega ₹100 Off AC & Cleaning',
                'description' => 'Flat ₹100 instant discount on orders above ₹599.',
                'discount_type' => 'fixed',
                'discount_value' => 100.00,
                'min_order_value' => 599.00,
                'max_discount' => null,
                'usage_limit' => 5000,
                'starts_at' => now()->subDay(),
                'expires_at' => now()->addMonths(3),
                'is_active' => true,
            ],
            [
                'code' => 'SUPER20',
                'title' => '20% Off Festive Delight',
                'description' => 'Get 20% discount up to ₹150 on all electrical and plumbing repairs.',
                'discount_type' => 'percentage',
                'discount_value' => 20.00,
                'min_order_value' => 399.00,
                'max_discount' => 150.00,
                'usage_limit' => 5000,
                'starts_at' => now()->subDay(),
                'expires_at' => now()->addMonths(12),
                'is_active' => true,
            ],
        ];

        foreach ($coupons as $coupon) {
            Coupon::updateOrCreate(
                ['code' => $coupon['code']],
                $coupon
            );
        }
    }
}
