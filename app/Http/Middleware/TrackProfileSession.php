<?php

namespace App\Http\Middleware;

use App\Models\Profile\UserSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TrackProfileSession
{
    public function handle(Request $request, Closure $next)
    {
        $guard = Auth::guard('web');
        $user = $guard->user();

        if (!$user) {
            return $next($request);
        }

        $id = $request->session()->getId();
        $agent = $request->userAgent();
        $session = UserSession::firstOrCreate(
            ['session_id' => $id],
            array_merge(UserSession::parseUserAgent($agent ?? ''), [
                'user_id' => $user->getAuthIdentifier(),
                'ip_address' => $request->ip(),
                'user_agent' => $agent,
                'last_activity' => now(),
                'is_active' => true,
            ]),
        );

        if (!$session->is_active || (int) $session->user_id !== (int) $user->getAuthIdentifier()) {
            $guard->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => 'La sesión fue revocada.'], 401)
                : redirect()->route('login');
        }

        UserSession::whereKey($session->getKey())
            ->where('last_activity', '<', now()->subMinute())
            ->update(['last_activity' => now()]);

        return $next($request);
    }
}
