<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Throwable;

class HealthController extends Controller
{
    public function live(): JsonResponse
    {
        return response()->json(['status' => 'ok']);
    }

    public function ready(): JsonResponse
    {
        $checks = [];

        try {
            DB::connection('pgsql')->select('SELECT 1');
            $checks['postgresql'] = 'ok';
        } catch (Throwable) {
            $checks['postgresql'] = 'failed';
        }

        try {
            $pong = Redis::connection()->ping();
            $checks['redis'] = in_array($pong, [true, 'PONG', '+PONG'], true) ? 'ok' : 'failed';
        } catch (Throwable) {
            $checks['redis'] = 'failed';
        }

        $ready = ! in_array('failed', $checks, true);

        if (! $ready) {
            Log::warning('Application readiness check failed.', ['checks' => $checks]);
        }

        return response()->json([
            'status' => $ready ? 'ok' : 'unavailable',
            'checks' => $checks,
        ], $ready ? 200 : 503);
    }
}
