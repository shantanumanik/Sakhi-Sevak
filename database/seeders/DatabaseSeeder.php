<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Category;
use App\Models\MembershipPlan;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Membership Plans
        $silver = MembershipPlan::create([
            'name' => 'Sakhi Sevak Silver',
            'slug' => 'sakhi-sevak-silver',
            'badge' => 'Silver',
            'description' => 'Great value for regular home maintenance with 10% discount on all bookings.',
            'price' => 199.00,
            'duration_days' => 30,
            'discount_percentage' => 10.00,
            'perks' => [
                '10% off on all service bookings',
                'Standard priority booking queue',
                'Dedicated customer support assistance',
            ],
            'is_active' => true,
        ]);

        $gold = MembershipPlan::create([
            'name' => 'Sakhi Sevak Gold',
            'slug' => 'sakhi-sevak-gold',
            'badge' => 'Gold',
            'description' => 'Most popular! 15% discount with zero cancellation fees for 3 months.',
            'price' => 499.00,
            'duration_days' => 90,
            'discount_percentage' => 15.00,
            'perks' => [
                '15% off on all service bookings',
                'Zero cancellation fee on first 3 cancellations',
                'Priority dispatch for emergency jobs',
                'Free monthly electrical checkup coupon',
            ],
            'is_active' => true,
        ]);

        $platinum = MembershipPlan::create([
            'name' => 'Sakhi Sevak Platinum',
            'slug' => 'sakhi-sevak-platinum',
            'badge' => 'Platinum',
            'description' => 'VIP annual home care bundle with 20% discount and immediate technician dispatch.',
            'price' => 999.00,
            'duration_days' => 180,
            'discount_percentage' => 20.00,
            'perks' => [
                '20% off on all service bookings',
                'Guaranteed technician arrival within 45 minutes',
                'Unlimited zero-fee cancellations',
                'VIP personal concierge hotline',
            ],
            'is_active' => true,
        ]);

        // 2. Users
        $admin = User::create([
            'name' => 'Sakhi Sevak Admin',
            'email' => 'admin@sakhisevak.com',
            'phone' => '9999900000',
            'role' => 'admin',
            'is_active' => true,
            'kyc_status' => 'approved',
            'address' => '701 SaatKrupa Corporate Tower, SG Highway',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380054',
            'wallet_balance' => 10000.00,
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $customer1 = User::create([
            'name' => 'Amit Sharma',
            'email' => 'customer@sakhisevak.com',
            'phone' => '9876543210',
            'role' => 'customer',
            'is_active' => true,
            'kyc_status' => 'approved',
            'address' => 'B-402, Shivalik Residency, Vastrapur',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'wallet_balance' => 1500.00,
            'membership_plan_id' => $gold->id,
            'membership_expires_at' => now()->addDays(75),
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $customer2 = User::create([
            'name' => 'Pooja Patel',
            'email' => 'pooja.patel@sakhisevak.com',
            'phone' => '9876543213',
            'role' => 'customer',
            'is_active' => true,
            'kyc_status' => 'approved',
            'address' => 'A-104, Godrej Garden City, Gota',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '382481',
            'wallet_balance' => 450.00,
            'membership_plan_id' => $silver->id,
            'membership_expires_at' => now()->addDays(20),
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $customer3 = User::create([
            'name' => 'Vikram Joshi',
            'email' => 'vikram.joshi@sakhisevak.com',
            'phone' => '9876543214',
            'role' => 'customer',
            'is_active' => true,
            'kyc_status' => 'approved',
            'address' => '14, Silver Oak Bunglows, Bodakdev',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380054',
            'wallet_balance' => 2200.00,
            'membership_plan_id' => $platinum->id,
            'membership_expires_at' => now()->addDays(140),
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $provider1 = User::create([
            'name' => 'Rajesh Verma (Certified Electrician)',
            'email' => 'provider@sakhisevak.com',
            'phone' => '9876543211',
            'role' => 'provider',
            'is_active' => true,
            'is_online' => true,
            'is_approved' => true,
            'kyc_status' => 'approved',
            'skills' => ['electrical', 'appliance-repair'],
            'hourly_rate' => 350.00,
            'address' => '12, Ganesh Krupa Society, Satellite',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'latitude' => 23.0305,
            'longitude' => 72.5178,
            'current_lat' => 23.0305,
            'current_lng' => 72.5178,
            'last_active_at' => now(),
            'wallet_balance' => 4200.00,
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $provider2 = User::create([
            'name' => 'Ramesh Kumar (Master Plumber)',
            'email' => 'ramesh.kumar@sakhisevak.com',
            'phone' => '9876543212',
            'role' => 'provider',
            'is_active' => true,
            'is_online' => true,
            'is_approved' => true,
            'kyc_status' => 'approved',
            'skills' => ['plumbing', 'cleaning', 'carpentry'],
            'hourly_rate' => 300.00,
            'address' => '45, Radhe Shyam Nagar, Memnagar',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380052',
            'latitude' => 23.0525,
            'longitude' => 72.5328,
            'current_lat' => 23.0525,
            'current_lng' => 72.5328,
            'last_active_at' => now(),
            'wallet_balance' => 2800.00,
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        // 3. Categories & Services with Real Photos
        $categoriesData = [
            [
                'name' => 'Electrical & Wiring',
                'slug' => 'electrical',
                'description' => 'Certified electricians for fan repair, switchboard replacement, short circuits, and complete house wiring.',
                'icon' => 'bolt',
                'image' => 'https://images.unsplash.com/photo-1621905251189-08b45d6a269e?auto=format&fit=crop&w=600&q=80',
                'sort_order' => 1,
                'services' => [
                    [
                        'name' => 'Ceiling Fan Repair & Installation',
                        'slug' => 'fan-repair-installation',
                        'price' => 199.00,
                        'discount_price' => 149.00,
                        'duration_minutes' => 45,
                        'is_popular' => true,
                        'image' => 'https://images.unsplash.com/photo-1590490360182-c33d57733427?auto=format&fit=crop&w=600&q=80',
                        'description' => 'Complete diagnosis of humming noise, bearing lubrication, capacitor replacement, regulator testing or installation of new decorative ceiling fans.',
                    ],
                    [
                        'name' => 'Switchboard Installation & Repair',
                        'slug' => 'switchboard-repair',
                        'price' => 249.00,
                        'discount_price' => 199.00,
                        'duration_minutes' => 40,
                        'is_popular' => false,
                        'image' => 'https://images.unsplash.com/photo-1558494949-ef010cbdcc31?auto=format&fit=crop&w=600&q=80',
                        'description' => 'Modular switchboard wiring, replacement of burnt switches/sockets, MCB breaker inspection and earthing leakage check.',
                    ],
                    [
                        'name' => 'Complete House Wiring Inspection',
                        'slug' => 'house-wiring-check',
                        'price' => 699.00,
                        'discount_price' => 549.00,
                        'duration_minutes' => 120,
                        'is_popular' => true,
                        'image' => 'https://images.unsplash.com/photo-1621905251189-08b45d6a269e?auto=format&fit=crop&w=600&q=80',
                        'description' => 'Complete whole-home wiring audit with multimeter load analysis, main panel breaker testing, earthing spike check, and safety certification.',
                    ],
                ],
            ],
            [
                'name' => 'Plumbing & Pipework',
                'slug' => 'plumbing',
                'description' => 'Expert plumbers for leaky taps, blocked drains, flush tank issues, and motor pumps.',
                'icon' => 'wrench',
                'image' => 'https://images.unsplash.com/photo-1585704032915-c3400ca199e7?auto=format&fit=crop&w=600&q=80',
                'sort_order' => 2,
                'services' => [
                    [
                        'name' => 'Tap & Water Leakage Repair',
                        'slug' => 'tap-leak-repair',
                        'price' => 199.00,
                        'discount_price' => 149.00,
                        'duration_minutes' => 30,
                        'is_popular' => true,
                        'image' => 'https://images.unsplash.com/photo-1584622650111-993a426fbf0a?auto=format&fit=crop&w=600&q=80',
                        'description' => 'Fix dripping kitchen mixer faucets, spindle replacement, shower head leaks, concealed wall pipe seepage, and Teflon seal reinforcement.',
                    ],
                    [
                        'name' => 'Drain & Basin Unblocking',
                        'slug' => 'drain-basin-unblock',
                        'price' => 349.00,
                        'discount_price' => 299.00,
                        'duration_minutes' => 60,
                        'is_popular' => true,
                        'image' => 'https://images.unsplash.com/photo-1507652313519-d4e9174996dd?auto=format&fit=crop&w=600&q=80',
                        'description' => 'High pressure rotary cable declogging of kitchen sink traps, floor bathroom gully traps, and main wastewater drainage lines.',
                    ],
                    [
                        'name' => 'Toilet Flush Tank Repair & Fitting',
                        'slug' => 'toilet-flush-repair',
                        'price' => 399.00,
                        'discount_price' => 329.00,
                        'duration_minutes' => 50,
                        'is_popular' => false,
                        'image' => 'https://images.unsplash.com/photo-1585704032915-c3400ca199e7?auto=format&fit=crop&w=600&q=80',
                        'description' => 'Overhaul of dual-flush buttons, inlet siphon float valves, ballcock replacement, and cistern leak proofing for western & Indian commodes.',
                    ],
                ],
            ],
            [
                'name' => 'Home Cleaning & Hygiene',
                'slug' => 'cleaning',
                'description' => 'Deep cleaning for bathrooms, kitchens, sofas, and full apartment sanitization.',
                'icon' => 'sparkles',
                'image' => 'https://images.unsplash.com/photo-1581578731548-c64695cc6952?auto=format&fit=crop&w=600&q=80',
                'sort_order' => 3,
                'services' => [
                    [
                        'name' => 'Intense Bathroom Deep Cleaning',
                        'slug' => 'bathroom-deep-cleaning',
                        'price' => 499.00,
                        'discount_price' => 399.00,
                        'duration_minutes' => 90,
                        'is_popular' => true,
                        'image' => 'https://images.unsplash.com/photo-1584622650111-993a426fbf0a?auto=format&fit=crop&w=600&q=80',
                        'description' => 'Removal of stubborn hard water scale, tile grout machine scrubbing, mirror de-clouding, chrome descaling, and medical-grade sanitization.',
                    ],
                    [
                        'name' => 'Modular Kitchen Deep Cleaning',
                        'slug' => 'kitchen-deep-cleaning',
                        'price' => 899.00,
                        'discount_price' => 749.00,
                        'duration_minutes' => 150,
                        'is_popular' => true,
                        'image' => 'https://images.unsplash.com/photo-1556911220-e15b29be8c8f?auto=format&fit=crop&w=600&q=80',
                        'description' => 'High-power degreasing of chimney filters, stainless steel hob, modular cabinets exterior, backsplash wall tiles, and sink disinfection.',
                    ],
                    [
                        'name' => 'Sofa & Fabric Deep Shampooing',
                        'slug' => 'sofa-shampoo-cleaning',
                        'price' => 599.00,
                        'discount_price' => 499.00,
                        'duration_minutes' => 90,
                        'is_popular' => false,
                        'image' => 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?auto=format&fit=crop&w=600&q=80',
                        'description' => 'Industrial deep vacuum extraction, organic fabric shampoo injection, stain spot treatment, and high-velocity moisture drying.',
                    ],
                ],
            ],
            [
                'name' => 'Appliance Repair & AC Service',
                'slug' => 'appliance-repair',
                'description' => 'Certified technicians for Split/Window AC, washing machines, microwaves, and refrigerators.',
                'icon' => 'cpu',
                'image' => 'https://images.unsplash.com/photo-1621905252507-b35492cc74b4?auto=format&fit=crop&w=600&q=80',
                'sort_order' => 4,
                'services' => [
                    [
                        'name' => 'Split AC Foam Jet Deep Service',
                        'slug' => 'ac-foam-jet-service',
                        'price' => 599.00,
                        'discount_price' => 449.00,
                        'duration_minutes' => 60,
                        'is_popular' => true,
                        'image' => 'https://images.unsplash.com/photo-1621905252507-b35492cc74b4?auto=format&fit=crop&w=600&q=80',
                        'description' => 'Urban-grade high pressure 2X foam jet coil cleaning, blower wash, outdoor condenser unit pressure wash, drain pipe flush, and gas pressure audit.',
                    ],
                    [
                        'name' => 'AC Gas Refilling & Leak Test',
                        'slug' => 'ac-gas-refill-leak-test',
                        'price' => 1499.00,
                        'discount_price' => 1299.00,
                        'duration_minutes' => 90,
                        'is_popular' => false,
                        'image' => 'https://images.unsplash.com/photo-1581092918056-0c4c3acd3789?auto=format&fit=crop&w=600&q=80',
                        'description' => 'Nitrogen 350 PSI pressure test, copper pipe brazing leak fix, vacuum pump dehydration, and genuine R32/R410A refrigerant charge with digital gauge.',
                    ],
                    [
                        'name' => 'Washing Machine Repair & Checkup',
                        'slug' => 'washing-machine-repair',
                        'price' => 399.00,
                        'discount_price' => 299.00,
                        'duration_minutes' => 60,
                        'is_popular' => true,
                        'image' => 'https://images.unsplash.com/photo-1626806787461-102c1bfaaea1?auto=format&fit=crop&w=600&q=80',
                        'description' => 'Diagnostic scan for front/top load machines, drum bearing fix, motor belt alignment, water drain pump blockage, and PCB sensor repair.',
                    ],
                ],
            ],
            [
                'name' => 'Carpentry & Woodwork',
                'slug' => 'carpentry',
                'description' => 'Precision woodwork, door lock repairs, hinge replacements, and custom furniture fixes.',
                'icon' => 'hammer',
                'image' => 'https://images.unsplash.com/photo-1538688525198-9b88f6f53126?auto=format&fit=crop&w=600&q=80',
                'sort_order' => 5,
                'services' => [
                    [
                        'name' => 'Door Lock & Handle Installation',
                        'slug' => 'door-lock-repair',
                        'price' => 299.00,
                        'discount_price' => 249.00,
                        'duration_minutes' => 45,
                        'is_popular' => true,
                        'image' => 'https://images.unsplash.com/photo-1582139329536-e7284fece509?auto=format&fit=crop&w=600&q=80',
                        'description' => 'Precision mortise lock fitting, cylindrical lock repair, latch realignment, electronic smart lock fitting, and key cylinder replacement.',
                    ],
                    [
                        'name' => 'Cabinet & Wardrobe Hinge Repair',
                        'slug' => 'hinge-repair',
                        'price' => 249.00,
                        'discount_price' => 199.00,
                        'duration_minutes' => 40,
                        'is_popular' => false,
                        'image' => 'https://images.unsplash.com/photo-1538688525198-9b88f6f53126?auto=format&fit=crop&w=600&q=80',
                        'description' => 'Soft-close hydraulic hinge installation, sagging wardrobe door leveling, magnet catch alignment, and stripped screw wood dowel reinforcement.',
                    ],
                ],
            ],
            [
                'name' => 'Painting & Wall Treatment',
                'slug' => 'painting',
                'description' => 'Waterproofing, wall putty touchups, room repainting, and dampness treatment.',
                'icon' => 'paint',
                'image' => 'https://images.unsplash.com/photo-1589939705384-5185137a7f0f?auto=format&fit=crop&w=600&q=80',
                'sort_order' => 6,
                'services' => [
                    [
                        'name' => 'Single Room Touch-up & Waterproofing',
                        'slug' => 'room-painting-waterproofing',
                        'price' => 1299.00,
                        'discount_price' => 999.00,
                        'duration_minutes' => 180,
                        'is_popular' => true,
                        'image' => 'https://images.unsplash.com/photo-1589939705384-5185137a7f0f?auto=format&fit=crop&w=600&q=80',
                        'description' => 'Anti-efflorescence scraping, damp-block primer injection, acrylic wall putty smoothing, and double-coat luxury emulsion paint with masking tape protection.',
                    ],
                ],
            ],
            [
                'name' => 'Pest Control Services',
                'slug' => 'pest-control',
                'description' => 'Eco-friendly and odourless pest control for cockroaches, termites, bed bugs, and mosquitoes.',
                'icon' => 'bug',
                'image' => 'https://images.unsplash.com/photo-1587393855524-087f83d95bc9?auto=format&fit=crop&w=600&q=80',
                'sort_order' => 7,
                'services' => [
                    [
                        'name' => 'Cockroach & Ant Herbal Control',
                        'slug' => 'cockroach-pest-control',
                        'price' => 799.00,
                        'discount_price' => 599.00,
                        'duration_minutes' => 60,
                        'is_popular' => true,
                        'image' => 'https://images.unsplash.com/photo-1587393855524-087f83d95bc9?auto=format&fit=crop&w=600&q=80',
                        'description' => 'Herbal gel baiting in kitchen cabinets, spray barrier around drain traps, and long-lasting odourless treatment.',
                    ],
                    [
                        'name' => 'Bed Bug Comprehensive Treatment',
                        'slug' => 'bed-bug-control',
                        'price' => 1199.00,
                        'discount_price' => 999.00,
                        'duration_minutes' => 90,
                        'is_popular' => false,
                        'image' => 'https://images.unsplash.com/photo-1587393855524-087f83d95bc9?auto=format&fit=crop&w=600&q=80',
                        'description' => 'Two-visit chemical spray process covering mattresses, bedframes, crevices, and baseboards.',
                    ],
                ],
            ],
            [
                'name' => 'Beauty & Wellness',
                'slug' => 'beauty-wellness',
                'description' => 'Salon at home, relaxing massages, facials, waxing, and bridal grooming by certified beauticians.',
                'icon' => 'flower',
                'image' => 'https://images.unsplash.com/photo-1560750588-73207b1ef5b8?auto=format&fit=crop&w=600&q=80',
                'sort_order' => 8,
                'services' => [
                    [
                        'name' => 'Glow Facial & De-tan Therapy',
                        'slug' => 'glow-facial-detan',
                        'price' => 899.00,
                        'discount_price' => 699.00,
                        'duration_minutes' => 75,
                        'is_popular' => true,
                        'image' => 'https://images.unsplash.com/photo-1560750588-73207b1ef5b8?auto=format&fit=crop&w=600&q=80',
                        'description' => 'Herbal exfoliating scrub, deep pore cleansing, soothing steam, lymphatic massage, and brightening mask.',
                    ],
                    [
                        'name' => 'Full Body Stress Relief Massage',
                        'slug' => 'full-body-massage',
                        'price' => 1499.00,
                        'discount_price' => 1199.00,
                        'duration_minutes' => 60,
                        'is_popular' => true,
                        'image' => 'https://images.unsplash.com/photo-1544161515-4ab6ce6db874?auto=format&fit=crop&w=600&q=80',
                        'description' => 'Relaxing Swedish aroma oil massage by certified wellness professionals with disposable sheets.',
                    ],
                ],
            ],
        ];

        foreach ($categoriesData as $catData) {
            $services = $catData['services'];
            unset($catData['services']);

            $category = Category::create($catData);
            foreach ($services as $srv) {
                $srv['category_id'] = $category->id;
                Service::create($srv);
            }
        }

        // 4. Seed Completed Bookings and Verified Reviews
        $fanService = Service::where('slug', 'fan-repair-installation')->first();
        $acService = Service::where('slug', 'ac-foam-jet-service')->first();
        $bathService = Service::where('slug', 'bathroom-deep-cleaning')->first();
        $plumbService = Service::where('slug', 'tap-leak-repair')->first();

        // Booking 1 - Fan Repair
        $b1 = Booking::create([
            'booking_number' => 'AJK-'.strtoupper(substr(uniqid(), -6)),
            'customer_id' => $customer1->id,
            'provider_id' => $provider1->id,
            'service_id' => $fanService->id,
            'status' => 'completed',
            'scheduled_at' => now()->subDays(3),
            'address' => $customer1->address,
            'city' => $customer1->city,
            'state' => $customer1->state,
            'pincode' => $customer1->pincode,
            'notes' => 'Ceiling fan was making loud humming noise.',
            'service_amount' => $fanService->price,
            'discount_amount' => round($fanService->price * 0.15, 2),
            'tax_amount' => 0.00,
            'total_amount' => round($fanService->price * 0.85, 2),
            'payment_mode' => 'wallet',
            'payment_status' => 'paid',
            'start_otp' => '4821',
            'otp_verified_at' => now()->subDays(3)->addHours(1),
            'started_at' => now()->subDays(3)->addHours(1),
            'completed_at' => now()->subDays(3)->addHours(2),
        ]);

        Review::create([
            'booking_id' => $b1->id,
            'customer_id' => $customer1->id,
            'provider_id' => $provider1->id,
            'rating' => 5,
            'comment' => 'Rajesh was fantastic! Arrived in uniform within 25 minutes, verified the 4-digit OTP, replaced the capacitor and fan is running silent now.',
        ]);

        Payment::create([
            'transaction_id' => 'TXN_'.strtoupper(substr(uniqid(), -8)),
            'user_id' => $customer1->id,
            'booking_id' => $b1->id,
            'type' => 'booking_payment',
            'method' => 'wallet',
            'amount' => $b1->total_amount,
            'net_amount' => $b1->total_amount,
            'status' => 'successful',
            'metadata' => ['service' => $fanService->name, 'payment_mode' => 'wallet'],
        ]);

        // Booking 2 - AC Jet Service
        $b2 = Booking::create([
            'booking_number' => 'AJK-'.strtoupper(substr(uniqid(), -6)),
            'customer_id' => $customer3->id,
            'provider_id' => $provider1->id,
            'service_id' => $acService->id,
            'status' => 'completed',
            'scheduled_at' => now()->subDays(2),
            'address' => $customer3->address,
            'city' => $customer3->city,
            'state' => $customer3->state,
            'pincode' => $customer3->pincode,
            'notes' => 'Deep AC cleaning before summer.',
            'service_amount' => $acService->price,
            'discount_amount' => round($acService->price * 0.20, 2), // Platinum 20%
            'tax_amount' => 0.00,
            'total_amount' => round($acService->price * 0.80, 2),
            'payment_mode' => 'razorpay',
            'payment_status' => 'paid',
            'start_otp' => '9134',
            'otp_verified_at' => now()->subDays(2)->addHours(1),
            'started_at' => now()->subDays(2)->addHours(1),
            'completed_at' => now()->subDays(2)->addHours(2),
        ]);

        Review::create([
            'booking_id' => $b2->id,
            'customer_id' => $customer3->id,
            'provider_id' => $provider1->id,
            'rating' => 5,
            'comment' => 'The foam jet pressure cleaning completely revitalized my Daikin AC. Cooling temperature dropped to 18C in 5 minutes! Super impressed with Sakhi Sevak Plus membership savings.',
        ]);

        // Booking 3 - Bathroom Deep Cleaning
        $b3 = Booking::create([
            'booking_number' => 'AJK-'.strtoupper(substr(uniqid(), -6)),
            'customer_id' => $customer2->id,
            'provider_id' => $provider2->id,
            'service_id' => $bathService->id,
            'status' => 'completed',
            'scheduled_at' => now()->subDays(1),
            'address' => $customer2->address,
            'city' => $customer2->city,
            'state' => $customer2->state,
            'pincode' => $customer2->pincode,
            'notes' => 'Hard water stains removal required.',
            'service_amount' => $bathService->price,
            'discount_amount' => round($bathService->price * 0.10, 2),
            'tax_amount' => 0.00,
            'total_amount' => round($bathService->price * 0.90, 2),
            'payment_mode' => 'cash',
            'payment_status' => 'paid',
            'start_otp' => '7312',
            'otp_verified_at' => now()->subDays(1)->addHours(1),
            'started_at' => now()->subDays(1)->addHours(1),
            'completed_at' => now()->subDays(1)->addHours(3),
        ]);

        Review::create([
            'booking_id' => $b3->id,
            'customer_id' => $customer2->id,
            'provider_id' => $provider2->id,
            'rating' => 5,
            'comment' => 'Ramesh did an outstanding job scrubbing every single bathroom tile and removing severe hard water stains from our shower glass. Look brand new!',
        ]);

        // Seed initial wallet transactions
        WalletTransaction::create([
            'user_id' => $customer1->id,
            'amount' => 1500.00,
            'type' => 'credit',
            'balance_after' => 1500.00,
            'description' => 'Initial Wallet Top-up via Razorpay',
            'reference_type' => 'razorpay_topup',
            'reference_id' => 'pay_demo_topup_1',
        ]);

        Notification::create([
            'user_id' => $customer1->id,
            'type' => 'system',
            'title' => 'Welcome to Sakhi Sevak!',
            'message' => 'Your account is active. Explore certified technicians and enjoy verified service at your doorstep in SaatKrupa.',
            'action_url' => '/services',
            'icon' => 'sparkles',
            'read_at' => now(),
        ]);

        $this->call(RateCardSeeder::class);
        $this->call(CouponSeeder::class);
    }
}
