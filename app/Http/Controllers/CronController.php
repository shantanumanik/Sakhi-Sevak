<?php

namespace App\Http\Controllers;

use App\Services\Cron\CronService;
use Illuminate\Http\Request;

class CronController extends Controller
{
    protected CronService $cronService;

    public function __construct(CronService $cronService)
    {
        $this->cronService = $cronService;
    }

    /**
     * Web endpoint for external scheduled cron triggers (e.g. Hostinger Cron Job / curl)
     */
    public function run(Request $request)
    {
        $expectedToken = (string) config('services.cron_token', 'sakhisevak_cron_token_2026');
        $providedToken = (string) $request->query('token');

        if (empty($providedToken) || ! hash_equals($expectedToken, $providedToken)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Invalid or missing cron security token.',
            ], 403);
        }

        $results = $this->cronService->runAll();

        return response()->json([
            'success' => true,
            'message' => 'Sakhi Sevak background cron executed successfully.',
            'timestamp' => now()->toIso8601String(),
            'tasks' => $results,
        ], 200);
    }
}
