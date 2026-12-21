<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\ReferralReward;
use App\Models\WalletTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * Get wallet balance and transaction ledger.
     */
    public function wallet(Request $request): JsonResponse
    {
        $user = $request->user();

        $transactions = WalletTransaction::where('user_id', $user->id)
            ->latest()
            ->paginate(15);

        return response()->json([
            'wallet_balance' => (float) $user->wallet_balance,
            'transactions' => $transactions,
        ]);
    }

    /**
     * Get user in-app notifications.
     */
    public function notifications(Request $request): JsonResponse
    {
        $user = $request->user();

        $notifications = Notification::where('user_id', $user->id)
            ->latest()
            ->paginate(20);

        $unreadCount = Notification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'unread_count' => $unreadCount,
            'notifications' => $notifications,
        ]);
    }

    /**
     * Mark a notification as read.
     */
    public function markNotificationRead(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $notification = Notification::where('user_id', $user->id)->findOrFail($id);
        $notification->markAsRead();

        return response()->json([
            'message' => 'Notification marked as read',
        ]);
    }

    /**
     * Mark all notifications as read for current user.
     */
    public function markAllNotificationsRead(Request $request): JsonResponse
    {
        $user = $request->user();
        Notification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'message' => 'All notifications marked as read',
        ]);
    }

    /**
     * Get customer referral dashboard stats, share link, code, and invited friends list.
     */
    public function referral(Request $request): JsonResponse
    {
        $user = $request->user();
        $code = $user->ensureReferralCode();

        $rewards = ReferralReward::with('referee:id,name,created_at')
            ->where('referrer_id', $user->id)
            ->latest()
            ->get();

        $totalEarned = (float) $rewards->where('status', 'credited')->sum('referrer_amount');
        $pendingEarnings = (float) $rewards->where('status', 'pending')->sum('referrer_amount');
        $referralCount = $rewards->count();

        $baseUrl = config('app.url', 'http://localhost');
        $shareUrl = rtrim($baseUrl, '/')."/register?ref={$code}";

        return response()->json([
            'referral_code' => $code,
            'share_url' => $shareUrl,
            'reward_per_referral' => 100.00,
            'total_earned' => $totalEarned,
            'pending_earnings' => $pendingEarnings,
            'successful_referrals_count' => $rewards->where('status', 'credited')->count(),
            'total_referrals_count' => $referralCount,
            'rewards' => $rewards,
        ]);
    }
}
