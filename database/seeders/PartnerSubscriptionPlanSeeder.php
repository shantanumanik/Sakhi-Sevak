<?php

namespace Database\Seeders;

use App\Models\PartnerSubscriptionPlan;
use Illuminate\Database\Seeder;

class PartnerSubscriptionPlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Silver Partner',
                'slug' => 'silver-partner',
                'badge' => 'SILVER',
                'description' => 'Ideal for active technicians looking to save on daily commissions and get quicker job alerts.',
                'price' => 799.00,
                'duration_days' => 30,
                'commission_percentage' => 10.00,
                'priority_multiplier' => 1.25,
                'lead_priority' => true,
                'perks' => [
                    '10% Platform Commission (Save 33% on every job)',
                    '1.25x Quicker Lead Dispatch Window',
                    'Silver Partner Verified Badge on Profile',
                    'Priority WhatsApp Partner Support',
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Gold Pro Partner',
                'slug' => 'gold-pro-partner',
                'badge' => 'GOLD PRO',
                'description' => 'Our most popular tier for full-time professionals who want maximum earnings and high booking volumes.',
                'price' => 1999.00,
                'duration_days' => 30,
                'commission_percentage' => 5.00,
                'priority_multiplier' => 1.50,
                'lead_priority' => true,
                'perks' => [
                    '5% Super-Low Commission (Save 66% on every job)',
                    '1.5x Instant Lead Dispatch Priority',
                    'Gold Pro Verified Badge on Customer App',
                    'Dedicated Partner Relationship Manager',
                    'Complimentary ₹2 Lakh On-Job Accidental Cover',
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Platinum Zero-Commission',
                'slug' => 'platinum-zero-commission',
                'badge' => 'PLATINUM ELITE',
                'description' => 'Elite zero-commission subscription. Keep 100% of all labour earnings with VIP priority dispatch.',
                'price' => 3999.00,
                'duration_days' => 30,
                'commission_percentage' => 0.00,
                'priority_multiplier' => 2.00,
                'lead_priority' => true,
                'perks' => [
                    '0% ZERO Platform Commission - Keep 100% of Labour',
                    '2.0x 1st Priority Lead Dispatch (Top of Queue)',
                    'Platinum Elite VIP Shield Badge on Customer App',
                    'Unlimited Booking Volume with Zero Caps',
                    '24/7 Dedicated Partner SOS Helpline',
                ],
                'is_active' => true,
            ],
        ];

        foreach ($plans as $planData) {
            PartnerSubscriptionPlan::updateOrCreate(
                ['slug' => $planData['slug']],
                $planData
            );
        }
    }
}
