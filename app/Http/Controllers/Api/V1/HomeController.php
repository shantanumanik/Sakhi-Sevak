<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Category;
use App\Models\MembershipPlan;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class HomeController extends Controller
{
    /**
     * Retrieve Urban Company-style discovery data for the home screen.
     */
    public function discovery(): JsonResponse
    {
        $categories = Category::where('is_active', true)
            ->withCount(['services' => function ($q) {
                $q->where('is_active', true);
            }])
            ->orderBy('sort_order')
            ->get();

        $popularServices = Service::where('is_active', true)
            ->where('is_popular', true)
            ->with('category')
            ->take(8)
            ->get();

        if ($popularServices->isEmpty()) {
            $popularServices = Service::where('is_active', true)
                ->with('category')
                ->take(8)
                ->get();
        }

        $membershipPlans = MembershipPlan::where('is_active', true)
            ->orderBy('price')
            ->get();

        $reviews = Review::with(['customer', 'provider', 'booking.service'])
            ->where('rating', '>=', 4)
            ->latest()
            ->take(6)
            ->get();

        $stats = [
            'verified_providers' => User::where('role', 'provider')->where('kyc_status', 'approved')->count() ?: 150,
            'completed_bookings' => Booking::where('status', 'completed')->count() ?: 1250,
            'average_rating' => 4.9,
            'cities_covered' => 'SaatKrupa & Ahmedabad',
        ];

        return response()->json([
            'categories' => $categories,
            'popular_services' => $popularServices,
            'membership_plans' => $membershipPlans,
            'reviews' => $reviews,
            'stats' => $stats,
        ]);
    }

    /**
     * Get all active categories.
     */
    public function categories(): JsonResponse
    {
        $categories = Category::where('is_active', true)
            ->withCount(['services' => function ($q) {
                $q->where('is_active', true);
            }])
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'categories' => $categories,
        ]);
    }

    /**
     * Get all membership plans.
     */
    public function memberships(): JsonResponse
    {
        $plans = MembershipPlan::where('is_active', true)
            ->orderBy('price', 'asc')
            ->get();

        return response()->json([
            'membership_plans' => $plans,
        ]);
    }
}
