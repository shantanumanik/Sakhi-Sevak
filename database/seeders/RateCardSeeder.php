<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\RateCard;
use App\Models\Service;
use Illuminate\Database\Seeder;

class RateCardSeeder extends Seeder
{
    public function run(): void
    {
        $electricCategory = Category::where('slug', 'like', '%electric%')->first();
        $plumbingCategory = Category::where('slug', 'like', '%plumb%')->first();
        $applianceCategory = Category::where('slug', 'like', '%appliance%')->first();
        $cleaningCategory = Category::where('slug', 'like', '%clean%')->first();

        $acService = Service::where('name', 'like', '%AC%')->first();
        $elecService = Service::where('name', 'like', '%Switch%')->orWhere('name', 'like', '%Electric%')->first();
        $plumbService = Service::where('name', 'like', '%Tap%')->orWhere('name', 'like', '%Plumb%')->first();

        $items = [
            // AC & Appliance Spare Parts
            [
                'category_id' => $applianceCategory?->id,
                'service_id' => $acService?->id,
                'item_name' => 'AC Run Capacitor 45-50 MFD',
                'item_code' => 'SP-AC-CAP-45',
                'type' => 'spare_part',
                'price' => 650.00,
                'unit' => 'per piece',
                'description' => 'Heavy duty dual-run motor start capacitor with 180-day warranty.',
            ],
            [
                'category_id' => $applianceCategory?->id,
                'service_id' => $acService?->id,
                'item_name' => 'R32 / R410A Eco Refrigerant Gas Top-Up',
                'item_code' => 'SP-AC-GAS-R32',
                'type' => 'consumable',
                'price' => 1200.00,
                'unit' => 'per recharge',
                'description' => 'Standard high-pressure pure refrigerant charge with pressure leak check.',
            ],
            [
                'category_id' => $applianceCategory?->id,
                'service_id' => $acService?->id,
                'item_name' => 'Copper Pipe & Insulation Sleeve',
                'item_code' => 'SP-AC-COPPER',
                'type' => 'spare_part',
                'price' => 280.00,
                'unit' => 'per meter',
                'description' => '0.8mm gauge high thermal conductivity copper tubing.',
            ],

            // Electrical Spare Parts & Labour
            [
                'category_id' => $electricCategory?->id,
                'service_id' => $elecService?->id,
                'item_name' => '16A Modular Switch & Power Socket (Anchor/Havells)',
                'item_code' => 'SP-ELE-SW-16A',
                'type' => 'spare_part',
                'price' => 190.00,
                'unit' => 'per unit',
                'description' => 'ISI certified fire-retardant polycarbonate modular switch socket set.',
            ],
            [
                'category_id' => $electricCategory?->id,
                'service_id' => $elecService?->id,
                'item_name' => 'Single Pole MCB 16A/25A (C-Curve)',
                'item_code' => 'SP-ELE-MCB-SP',
                'type' => 'spare_part',
                'price' => 320.00,
                'unit' => 'per piece',
                'description' => 'Short circuit and overload safety circuit breaker.',
            ],
            [
                'category_id' => $electricCategory?->id,
                'service_id' => $elecService?->id,
                'item_name' => 'Concealed Wiring Repair & Wall Channelling',
                'item_code' => 'LB-ELE-WIRING',
                'type' => 'extra_labour',
                'price' => 250.00,
                'unit' => 'per point',
                'description' => 'Additional concealed wall drilling and heavy gauge wire pulling.',
            ],

            // Plumbing Spare Parts & Labour
            [
                'category_id' => $plumbingCategory?->id,
                'service_id' => $plumbService?->id,
                'item_name' => 'Solid Brass Quarter-Turn Angle Valve',
                'item_code' => 'SP-PLM-VALVE-BRASS',
                'type' => 'spare_part',
                'price' => 320.00,
                'unit' => 'per piece',
                'description' => 'Chrome-plated forged brass ceramic disc angle stop cock.',
            ],
            [
                'category_id' => $plumbingCategory?->id,
                'service_id' => $plumbService?->id,
                'item_name' => 'Flexible SS Braided Inlet Connection Pipe (18-inch)',
                'item_code' => 'SP-PLM-BRAID-PIPE',
                'type' => 'spare_part',
                'price' => 150.00,
                'unit' => 'per piece',
                'description' => 'Food-grade stainless steel wire braided geyser/cistern connector.',
            ],
            [
                'category_id' => $plumbingCategory?->id,
                'service_id' => $plumbService?->id,
                'item_name' => 'Under-Sink PVC Waste Pipe Assembly',
                'item_code' => 'SP-PLM-WASTE-PVC',
                'type' => 'spare_part',
                'price' => 120.00,
                'unit' => 'per piece',
                'description' => 'Anti-clog corrugated flexible drainage pipe.',
            ],

            // Deep Cleaning
            [
                'category_id' => $cleaningCategory?->id,
                'service_id' => null,
                'item_name' => 'Hard Water Scale & Acid-Free Tile Stain Treatment',
                'item_code' => 'CS-CLN-SCALE-TREAT',
                'type' => 'consumable',
                'price' => 299.00,
                'unit' => 'per bathroom',
                'description' => 'Professional industrial grade scaling compound for severe mineral deposits.',
            ],
            [
                'category_id' => $cleaningCategory?->id,
                'service_id' => null,
                'item_name' => 'Balcony High-Pressure Jet Wash',
                'item_code' => 'LB-CLN-BALCONY-JET',
                'type' => 'extra_labour',
                'price' => 350.00,
                'unit' => 'per balcony',
                'description' => '140 bar motorized pressure washer deep scrub of outdoor tiled floor & railing.',
            ],
        ];

        foreach ($items as $item) {
            RateCard::updateOrCreate(
                ['item_code' => $item['item_code']],
                $item
            );
        }
    }
}
