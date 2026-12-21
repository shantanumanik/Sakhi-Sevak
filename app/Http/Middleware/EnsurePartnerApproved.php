<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePartnerApproved
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Unauthenticated.'], 401)
                : redirect()->route('login');
        }

        if ($user->isProvider()) {
            if ($request->routeIs('provider.pending', 'provider.kyc*', 'logout')) {
                return $next($request);
            }

            if (! $user->isPartnerApproved()) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Your partner account is pending admin approval.',
                        'approval_status' => $user->kyc_status ?? 'pending',
                        'is_approved' => false,
                        'enrolled_in_training' => (bool) $user->enrolled_in_training,
                        'training_course_name' => $user->training_course_name,
                        'rejection_reason' => $user->kyc_rejection_reason,
                    ], 403);
                }

                return redirect()->route('provider.pending');
            }
        }

        return $next($request);
    }
}
