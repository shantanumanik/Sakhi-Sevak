<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\SupportTicket;
use App\Services\Notification\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupportTicketController extends Controller
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * List user's support tickets.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = SupportTicket::with(['booking.service'])
            ->orderBy('created_at', 'desc');

        if (! $user->isAdmin()) {
            $query->where('user_id', $user->id);
        }

        $tickets = $query->paginate(15);

        return response()->json([
            'tickets' => $tickets,
        ]);
    }

    /**
     * Create a new support ticket with automated resolution logic.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'booking_id' => ['nullable', 'exists:bookings,id'],
            'category' => ['required', 'string', 'in:technician_delay,overcharged,damage_claim,poor_service,general'],
            'subject' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:1000'],
        ]);

        $ticketNumber = 'TKT-'.strtoupper(substr(uniqid(), -6));
        $priority = 'normal';
        $autoResolution = null;

        $booking = ! empty($data['booking_id'])
            ? Booking::with(['service', 'provider'])->find($data['booking_id'])
            : null;

        // Automated dispute resolution intelligence
        if ($booking) {
            if ($data['category'] === 'technician_delay') {
                $priority = 'high';
                $eta = $booking->eta_minutes ?? 15;
                $autoResolution = "Live Dispatch Status: Technician is currently assigned with status '{$booking->status}'. Estimated arrival is approximately {$eta} minutes. A priority ping has been sent to the partner.";

                if ($booking->provider) {
                    $this->notificationService->sendPushNotification(
                        $booking->provider,
                        'Urgent: Customer Waiting',
                        "Customer has queried your arrival time for booking #{$booking->booking_number}. Please update your tracking status.",
                        ['booking_id' => $booking->id, 'type' => 'customer_delay_query']
                    );
                }
            } elseif ($data['category'] === 'damage_claim') {
                $priority = 'urgent';
                $autoResolution = 'Your booking is protected by Sakhi Sevak 30-Day Guarantee & Accidental Protection. Our safety officer has been assigned to review your claim within 2 hours.';
            } elseif ($data['category'] === 'overcharged') {
                $priority = 'high';
                $autoResolution = 'Our automated billing audit will compare your official rate card invoice against any payments recorded. An audit report will be dispatched within 4 hours.';
            }
        }

        $ticket = SupportTicket::create([
            'ticket_number' => $ticketNumber,
            'user_id' => $user->id,
            'booking_id' => $booking?->id,
            'category' => $data['category'],
            'subject' => $data['subject'],
            'description' => $data['description'],
            'status' => 'open',
            'priority' => $priority,
            'resolution_notes' => $autoResolution,
        ]);

        return response()->json([
            'message' => 'Support ticket created successfully.',
            'ticket' => $ticket->load(['booking.service']),
            'auto_resolution' => $autoResolution,
        ], 201);
    }

    /**
     * Show ticket details.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $ticket = SupportTicket::with(['booking.service', 'user:id,name,role,phone'])
            ->findOrFail($id);

        if ($ticket->user_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'ticket' => $ticket,
        ]);
    }
}
