<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\SurgeSetting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminFleetController extends Controller
{
    /**
     * Get live fleet overview: online partners, their locations, active tracking telematics, and active jobs.
     */
    public function liveFleetMap(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized. Admin portal only.'], 403);
        }

        $partners = User::where('role', 'provider')
            ->select([
                'id',
                'name',
                'phone',
                'avatar',
                'is_online',
                'current_lat',
                'current_lng',
                'last_active_at',
                'kyc_status',
                'partner_subscription_plan_id',
            ])
            ->with(['primaryCategory'])
            ->get()
            ->map(function ($p) {
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'phone' => $p->phone,
                    'avatar' => $p->avatar,
                    'is_online' => (bool) $p->is_online,
                    'current_lat' => $p->current_lat ? (float) $p->current_lat : 23.0225,
                    'current_lng' => $p->current_lng ? (float) $p->current_lng : 72.5714,
                    'last_active_at' => $p->last_active_at,
                    'kyc_status' => $p->kyc_status,
                    'category' => $p->primaryCategory?->name,
                ];
            });

        $activeJobs = Booking::with(['provider:id,name,phone,avatar,current_lat,current_lng', 'customer:id,name,phone', 'service:id,name'])
            ->whereIn('status', ['accepted', 'on_the_way', 'in_progress'])
            ->get()
            ->map(function ($job) {
                return [
                    'id' => $job->id,
                    'booking_number' => $job->booking_number,
                    'status' => $job->status,
                    'service_name' => $job->service?->name,
                    'customer_name' => $job->customer?->name,
                    'customer_lat' => $job->latitude ? (float) $job->latitude : null,
                    'customer_lng' => $job->longitude ? (float) $job->longitude : null,
                    'technician_name' => $job->provider?->name,
                    'technician_lat' => $job->technician_lat ? (float) $job->technician_lat : ($job->provider?->current_lat ? (float) $job->provider->current_lat : null),
                    'technician_lng' => $job->technician_lng ? (float) $job->technician_lng : ($job->provider?->current_lng ? (float) $job->provider->current_lng : null),
                    'distance_km' => (float) ($job->distance_km ?? 0),
                    'eta_minutes' => (int) ($job->eta_minutes ?? 0),
                ];
            });

        return response()->json([
            'partners_total' => $partners->count(),
            'partners_online' => $partners->where('is_online', true)->count(),
            'active_jobs_count' => $activeJobs->count(),
            'partners' => $partners,
            'active_jobs' => $activeJobs,
            'surge' => SurgeSetting::current(),
        ]);
    }

    /**
     * Toggle or update surge pricing configuration.
     */
    public function updateSurge(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized. Admin portal only.'], 403);
        }

        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
            'multiplier' => ['required', 'numeric', 'min:1.0', 'max:3.0'],
            'reason' => ['nullable', 'string', 'max:50'],
            'surge_label' => ['nullable', 'string', 'max:100'],
        ]);

        $surge = SurgeSetting::updateOrCreate(
            ['reason' => $data['reason'] ?? 'high_demand'],
            [
                'is_active' => $data['is_active'],
                'multiplier' => $data['multiplier'],
                'surge_label' => $data['surge_label'] ?? '⚡ High Demand Surge',
            ]
        );

        return response()->json([
            'message' => 'Surge settings updated successfully.',
            'surge' => $surge,
        ]);
    }
}
