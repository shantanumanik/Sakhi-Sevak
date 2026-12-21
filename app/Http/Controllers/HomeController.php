<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Category;
use App\Models\MembershipPlan;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Urban Company-style Landing Page (Public)
     */
    public function index(Request $request)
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

        return view('home', compact('categories', 'popularServices', 'membershipPlans', 'reviews', 'stats'));
    }

    /**
     * Public Services Catalog & Search
     */
    public function services(Request $request)
    {
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();

        $query = Service::where('is_active', true)->with('category');

        $categorySlug = $request->get('category');
        $search = trim((string) $request->get('search', ''));

        if (! empty($categorySlug)) {
            $query->whereHas('category', function ($q) use ($categorySlug) {
                $q->where('slug', $categorySlug)->orWhere('id', $categorySlug);
            });
        }

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('category', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->sort === 'price_low') {
            $query->orderBy('price', 'asc');
        } elseif ($request->sort === 'price_high') {
            $query->orderBy('price', 'desc');
        } elseif ($request->sort === 'duration') {
            $query->orderBy('duration_minutes', 'asc');
        } else {
            $query->orderBy('is_popular', 'desc')->latest();
        }

        $services = $query->paginate(12)->withQueryString();

        // If category filter + search yielded 0 results, expand to global search so user isn't stuck
        if (! empty($categorySlug) && ! empty($search) && $services->isEmpty()) {
            $globalQuery = Service::where('is_active', true)
                ->with('category')
                ->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('category', function ($cq) use ($search) {
                            $cq->where('name', 'like', "%{$search}%");
                        });
                })
                ->orderBy('is_popular', 'desc')
                ->latest();

            $globalServices = $globalQuery->paginate(12)->withQueryString();
            if ($globalServices->isNotEmpty()) {
                $services = $globalServices;
                $categorySlug = null;
            }
        }

        return view('public_services', compact('services', 'categories', 'categorySlug', 'search'));
    }

    /**
     * Public Service Details Page
     */
    public function serviceDetails(Service $service)
    {
        if (! $service->is_active) {
            abort(404, 'Service is currently unavailable.');
        }

        $service->load('category');

        $relatedServices = Service::where('category_id', $service->category_id)
            ->where('id', '!=', $service->id)
            ->where('is_active', true)
            ->take(4)
            ->get();

        $reviews = Review::whereHas('booking', function ($q) use ($service) {
            $q->where('service_id', $service->id);
        })->with('customer')->latest()->take(5)->get();

        $membershipPlans = MembershipPlan::where('is_active', true)->orderBy('discount_percentage', 'desc')->get();

        return view('public_service_show', compact('service', 'relatedServices', 'reviews', 'membershipPlans'));
    }

    /**
     * Public Membership Plans Page
     */
    public function memberships()
    {
        $plans = MembershipPlan::where('is_active', true)->orderBy('price', 'asc')->get();

        return view('public_memberships', compact('plans'));
    }

    /**
     * App Splash Screen (Mockup Screen 1)
     */
    public function splash()
    {
        return view('splash');
    }

    /**
     * App Onboarding Screen (Mockup Screen 2)
     */
    public function onboarding()
    {
        return view('onboarding');
    }

    /**
     * App Settings Screen (Mockup Screen 11)
     */
    public function settings()
    {
        return view('settings');
    }

    /**
     * Help & Support Screen (FAQ & Contact Helpline)
     */
    public function helpSupport(): View
    {
        return view('help_support');
    }

    /**
     * About SakhiSevak Screen
     */
    public function about(): View
    {
        return view('about');
    }
}
