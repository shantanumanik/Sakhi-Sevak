<?php

namespace Database\Seeders;

use App\Models\PartnerTrainingModule;
use App\Models\SurgeSetting;
use Illuminate\Database\Seeder;

class PartnerTrainingSeeder extends Seeder
{
    public function run(): void
    {
        $modules = [
            [
                'title' => 'Professional Hygiene, Uniform & Customer Etiquette',
                'slug' => 'professional-hygiene-etiquette',
                'description' => 'Master the professional standards of Sakhi Sevak partners: uniform guidelines, shoe cover usage, personal grooming, greeting customers, and building trust.',
                'thumbnail_url' => 'https://images.unsplash.com/photo-1581578731548-c64695cc6952?w=800&auto=format&fit=crop&q=60',
                'video_url' => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
                'duration_minutes' => 6,
                'order' => 1,
                'is_mandatory' => true,
                'passing_score' => 80,
                'quiz_questions' => [
                    [
                        'question' => 'What should a partner do before entering a customer’s home?',
                        'options' => [
                            'Walk straight inside with outdoor shoes',
                            'Wear disposable shoe covers and greet politely with "Namaste / Hello"',
                            'Ask the customer for water immediately',
                            'Start inspecting appliances without asking',
                        ],
                        'correct_index' => 1,
                        'explanation' => 'Always wear clean shoe covers and greet the customer politely to uphold high hygiene standards.',
                    ],
                    [
                        'question' => 'How should you introduce yourself when reaching the location?',
                        'options' => [
                            'Show your Sakhi Sevak Partner ID badge and state your name',
                            'Demand immediate payment before checking the issue',
                            'Ask the customer why they did not book earlier',
                            'Sit on the customer sofa and wait',
                        ],
                        'correct_index' => 0,
                        'explanation' => 'Presenting your digital or physical ID badge reassures the homeowner about verified safety.',
                    ],
                    [
                        'question' => 'What is the policy regarding smoking or chewing tobacco during service?',
                        'options' => [
                            'Allowed if outside on the balcony',
                            'Strictly prohibited anywhere at the customer premises or while on duty',
                            'Allowed if customer agrees',
                            'Allowed after finishing the work',
                        ],
                        'correct_index' => 1,
                        'explanation' => 'Tobacco, smoking, and alcohol are strictly prohibited during any service assignment.',
                    ],
                ],
            ],
            [
                'title' => 'Safety Protocols, Electrical Safety & Tool Inspection',
                'slug' => 'safety-protocols-tool-inspection',
                'description' => 'Essential on-site safety rules, checking main MCB trip switches, using insulated multi-meters, and ensuring zero accidental shocks or water damages.',
                'thumbnail_url' => 'https://images.unsplash.com/photo-1621905251189-08b45d6a269e?w=800&auto=format&fit=crop&q=60',
                'video_url' => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
                'duration_minutes' => 8,
                'order' => 2,
                'is_mandatory' => true,
                'passing_score' => 80,
                'quiz_questions' => [
                    [
                        'question' => 'What is the mandatory first step before repairing any electrical switch or appliance?',
                        'options' => [
                            'Turn off the main MCB / circuit breaker and test with a phase tester',
                            'Work with live wires using bare hands',
                            'Cut the wire directly with scissors',
                            'Ask customer to hold the wires',
                        ],
                        'correct_index' => 0,
                        'explanation' => 'Always isolate electrical power at the main breaker and test for voltage before touching conductors.',
                    ],
                    [
                        'question' => 'When using a ladder to reach high ceilings or fans, what precaution is vital?',
                        'options' => [
                            'Place it on slippery wet tiles',
                            'Ensure the ladder is stable, non-slip, and firmly positioned on level ground',
                            'Stand on the topmost plastic rung',
                            'Carry all heavy tools in your hands while climbing',
                        ],
                        'correct_index' => 1,
                        'explanation' => 'Firm ladder positioning prevents dangerous accidental falls.',
                    ],
                ],
            ],
            [
                'title' => 'App Workflow: Start OTP, In-App Chat & Extra Add-ons',
                'slug' => 'app-workflow-otp-addons',
                'description' => 'How to use the Sakhi Sevak Partner App: initiating live tracking, asking customer for 4-digit Start OTP, requesting official spare parts add-ons, and photo uploads.',
                'thumbnail_url' => 'https://images.unsplash.com/photo-1556742049-0a67c5574f73?w=800&auto=format&fit=crop&q=60',
                'video_url' => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
                'duration_minutes' => 5,
                'order' => 3,
                'is_mandatory' => true,
                'passing_score' => 80,
                'quiz_questions' => [
                    [
                        'question' => 'When must you enter the 4-digit Start Job OTP in the partner app?',
                        'options' => [
                            'While travelling on the road',
                            'Only after reaching customer doorstep and customer gives you the OTP',
                            'After completing the work',
                            'Never, OTP is optional',
                        ],
                        'correct_index' => 1,
                        'explanation' => 'The Start OTP proves you have arrived at the customer doorstep and begins the official job timer.',
                    ],
                    [
                        'question' => 'If a repair requires extra spare parts not in the original booking, how should you bill it?',
                        'options' => [
                            'Ask the customer for cash directly without recording it',
                            'Submit an official Add-on Request through the app so the customer approves it digitally',
                            'Refuse to do the work and walk away',
                            'Take the appliance home without telling anyone',
                        ],
                        'correct_index' => 1,
                        'explanation' => 'All additional spare parts must be added via in-app Add-on Request to ensure warranty coverage and transparency.',
                    ],
                ],
            ],
            [
                'title' => 'Customer Escalations, 5-Star Ratings & Tips',
                'slug' => 'customer-escalations-ratings',
                'description' => 'Learn how high ratings unlock Gold and Diamond Partner tiers, earn technician tips, and how to calmly handle challenging customer questions.',
                'thumbnail_url' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=800&auto=format&fit=crop&q=60',
                'video_url' => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
                'duration_minutes' => 6,
                'order' => 4,
                'is_mandatory' => false,
                'passing_score' => 75,
                'quiz_questions' => [
                    [
                        'question' => 'What is the best way to earn 5-star ratings and tips from customers?',
                        'options' => [
                            'Pressure the customer to give 5 stars',
                            'Provide clean, punctual work, test the appliance in front of them, and clean up debris',
                            'Leave spare parts boxes lying on the floor',
                            'Ask for a tip before starting',
                        ],
                        'correct_index' => 1,
                        'explanation' => 'Politeness, cleaning up the work area, and demonstrating working results naturally lead to high ratings and generous tips.',
                    ],
                ],
            ],
        ];

        foreach ($modules as $module) {
            PartnerTrainingModule::updateOrCreate(
                ['slug' => $module['slug']],
                $module
            );
        }

        SurgeSetting::updateOrCreate(
            ['reason' => 'high_demand'],
            [
                'is_active' => false,
                'multiplier' => 1.25,
                'surge_label' => '⚡ High Demand Surge',
                'start_time' => '17:00',
                'end_time' => '21:00',
            ]
        );
    }
}
