<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class HasIdemKey
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');
        if (!$key) {
            return response()->json([
                'message' => 'Idempotency key not found',
            ], 400);
        }
        $cacheKey = 'idempotency_response_' . $key;
        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }
        $lock = Cache::lock('idempotency_processing_' . $key,10);
        if (!$lock->get()) {
            return response()->json([
                'message' => 'Idempotency key already in use, please try again later',
            ], 409);
        }
        try
        {
            $response =$next($request);
            if($response->getStatusCode() < 500){
                Cache::put($cacheKey, $response, now()->addDay());
            }
            return $response;

        } finally {
            $lock->release();
        }
    }
}
