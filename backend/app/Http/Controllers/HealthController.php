<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $timezone = (string) config('app.timezone', 'Asia/Manila');

        try {
            DB::select('SELECT 1');

            return response()->json([
                'status' => 'ok',
                'database' => 'connected',
                'timezone' => $timezone,
                'server_time' => now($timezone)->toISOString(),
            ]);
        } catch (Throwable) {
            return response()->json([
                'status' => 'degraded',
                'database' => 'unreachable',
                'timezone' => $timezone,
                'server_time' => now($timezone)->toISOString(),
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }
    }
}
