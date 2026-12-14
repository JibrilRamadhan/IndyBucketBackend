<?php

namespace App\Http\Middleware;

use Closure;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

class SupabaseAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json(['message' => 'Unauthorized. Token not provided.'], 401);
        }

        $supabaseUrl = config('services.supabase.url');
        $supabaseKey = config('services.supabase.key');

        if (!$supabaseUrl || !$supabaseKey) {
            return response()->json(['message' => 'Authentication service unavailable.'], 503);
        }

        try {
            $requestHttp = Http::withHeaders([
                'apikey' => $supabaseKey,
                'Authorization' => 'Bearer ' . $token,
            ]);

            // Bypass SSL HANYA untuk di localhost (development). Di server asli, SSL wajib aktif!
            if (app()->environment('local')) {
                $requestHttp = $requestHttp->withoutVerifying();
            }

            $response = $requestHttp->get(rtrim($supabaseUrl, '/').'/auth/v1/user');
        } catch (Exception) {
            return response()->json(['message' => 'Authentication service unavailable.'], 503);
        }

        if (!$response->successful()) {
            if (in_array($response->status(), [401, 403], true)) {
                return response()->json(['message' => 'Unauthorized. Invalid token.'], 401);
            }

            return response()->json(['message' => 'Authentication service unavailable.'], 503);
        }

        $user = $response->json();
        $userId = data_get($user, 'id');

        if (!is_string($userId) || $userId === '') {
            return response()->json(['message' => 'Unauthorized. Invalid user.'], 401);
        }

        if (!in_array($userId, config('services.supabase.admin_user_ids', []), true)) {
            return response()->json(['message' => 'Forbidden. Admin access required.'], 403);
        }

        $request->attributes->set('supabase_user', (object) $user);

        return $next($request);
    }
}
