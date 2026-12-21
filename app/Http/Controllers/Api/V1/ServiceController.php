<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Category;
use App\Models\MembershipPlan;
use App\Models\RateCard;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    /**
     * List services with filtering, search, and pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $categorySlug = $request->get('category');
        $search = trim((string) $request->get('search', ''));
        $sort = $request->get('sort');

        $query = Service::where('is_active', true)->with('category');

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

        if ($sort === 'price_low') {
            $query->orderBy('price', 'asc');
        } elseif ($sort === 'price_high') {
            $query->orderBy('price', 'desc');
        } elseif ($sort === 'duration') {
            $query->orderBy('duration_minutes', 'asc');
        } else {
            $query->orderBy('is_popular', 'desc')->latest();
        }

        $perPage = (int) $request->get('per_page', 12);
        $services = $query->paginate($perPage);

        // Fallback to global search if category filter yielded 0 results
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

            $globalServices = $globalQuery->paginate($perPage);
            if ($globalServices->isNotEmpty()) {
                $services = $globalServices;
            }
        }

        return response()->json($services);
    }

    /**
     * Get single service details.
     */
    public function show(int $id): JsonResponse
    {
        $service = Service::with('category')->findOrFail($id);

        if (! $service->is_active) {
            return response()->json(['message' => 'Service is currently unavailable'], 404);
        }

        $relatedServices = Service::where('category_id', $service->category_id)
            ->where('id', '!=', $service->id)
            ->where('is_active', true)
            ->take(4)
            ->get();

        $reviews = Review::whereHas('booking', function ($q) use ($service) {
            $q->where('service_id', $service->id);
        })->with('customer')->latest()->take(5)->get();

        $membershipPlans = MembershipPlan::where('is_active', true)
            ->orderBy('discount_percentage', 'desc')
            ->get();

        return response()->json([
            'service' => $service,
            'related_services' => $relatedServices,
            'reviews' => $reviews,
            'membership_plans' => $membershipPlans,
        ]);
    }

    /**
     * Get real-time capacity-based time slots for a given date and pincode.
     */
    public function slots(Request $request): JsonResponse
    {
        $dateStr = $request->get('date', now()->format('Y-m-d'));
        $pincode = $request->get('pincode');
        $serviceId = $request->get('service_id');

        try {
            $targetDate = Carbon::parse($dateStr);
        } catch (\Throwable $e) {
            $targetDate = now();
        }

        $isToday = $targetDate->isToday();
        $isPast = $targetDate->isPast() && ! $isToday;

        $standardSlots = [
            ['id' => '08:00 - 10:00', 'label' => '08:00 AM - 10:00 AM', 'start_hour' => 8, 'period' => 'Morning'],
            ['id' => '10:00 - 12:00', 'label' => '10:00 AM - 12:00 PM', 'start_hour' => 10, 'period' => 'Morning'],
            ['id' => '12:00 - 14:00', 'label' => '12:00 PM - 02:00 PM', 'start_hour' => 12, 'period' => 'Afternoon'],
            ['id' => '14:00 - 16:00', 'label' => '02:00 PM - 04:00 PM', 'start_hour' => 14, 'period' => 'Afternoon'],
            ['id' => '16:00 - 18:00', 'label' => '04:00 PM - 06:00 PM', 'start_hour' => 16, 'period' => 'Evening'],
            ['id' => '18:00 - 20:00', 'label' => '06:00 PM - 08:00 PM', 'start_hour' => 18, 'period' => 'Evening'],
        ];

        $activeTechniciansCount = User::where('role', 'provider')
            ->where('is_active', true)
            ->where('kyc_status', 'approved')
            ->count();

        $baseCapacity = max(3, $activeTechniciansCount);
        $slots = [];
        $currentHour = (int) now()->format('H');

        foreach ($standardSlots as $slotDef) {
            $slotId = $slotDef['id'];
            $startHour = $slotDef['start_hour'];

            if ($isPast) {
                $slots[] = [
                    'slot' => $slotId,
                    'label' => $slotDef['label'],
                    'period' => $slotDef['period'],
                    'available' => false,
                    'remaining_capacity' => 0,
                    'reason' => 'Date has passed',
                ];

                continue;
            }

            if ($isToday && $currentHour >= $startHour) {
                $slots[] = [
                    'slot' => $slotId,
                    'label' => $slotDef['label'],
                    'period' => $slotDef['period'],
                    'available' => false,
                    'remaining_capacity' => 0,
                    'reason' => 'Slot time has passed',
                ];

                continue;
            }

            $slotStart = $targetDate->copy()->setTime($startHour, 0, 0);
            $slotEnd = $targetDate->copy()->setTime($startHour + 2, 0, 0);

            $bookedQuery = Booking::where(function ($q) use ($slotId, $targetDate, $slotStart, $slotEnd) {
                $q->where(function ($sq) use ($slotId, $targetDate) {
                    $sq->whereDate('scheduled_at', $targetDate->format('Y-m-d'))
                        ->where('time_slot', $slotId);
                })->orWhereBetween('scheduled_at', [$slotStart, $slotEnd]);
            })->whereNotIn('status', ['cancelled', 'refunded']);

            if (! empty($pincode)) {
                $bookedQuery->where('pincode', $pincode);
            }

            $bookedCount = $bookedQuery->count();
            $remaining = max(0, $baseCapacity - $bookedCount);
            $isAvailable = $remaining > 0;

            $slots[] = [
                'slot' => $slotId,
                'label' => $slotDef['label'],
                'period' => $slotDef['period'],
                'available' => $isAvailable,
                'remaining_capacity' => $remaining,
                'is_fast_filling' => $remaining > 0 && $remaining <= 2,
            ];
        }

        return response()->json([
            'date' => $targetDate->format('Y-m-d'),
            'pincode' => $pincode,
            'slots' => $slots,
        ]);
    }

    /**
     * Get standardized rate card items filtered by service or category.
     */
    public function rateCards(Request $request): JsonResponse
    {
        $serviceId = $request->get('service_id');
        $categoryId = $request->get('category_id');

        if ($request->filled('category')) {
            $cat = Category::where('slug', $request->get('category'))
                ->orWhere('name', $request->get('category'))
                ->first();
            if ($cat) {
                $categoryId = $cat->id;
            }
        }

        $query = RateCard::with(['category', 'service'])->where('is_active', true);

        if ($serviceId) {
            $service = Service::find($serviceId);
            $query->where(function ($q) use ($serviceId, $service) {
                $q->where('service_id', $serviceId);
                if ($service && $service->category_id) {
                    $q->orWhere('category_id', $service->category_id);
                }
            });
        } elseif ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        $items = $query->orderBy('type')->orderBy('price')->get();

        return response()->json([
            'rate_cards' => $items,
        ]);
    }
}
