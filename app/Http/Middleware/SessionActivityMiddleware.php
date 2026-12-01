<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Log;
use App\Models\SessionSetting;

class SessionActivityMiddleware
{
    /**
     * Handle an incoming request and update session activity
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        // Only track activity for authenticated users
        if (Auth::check() && !$request->is('logout')) {
            // Get timeout from database settings
            $timeoutMinutes = SessionSetting::getCurrentTimeout();
            $lastActivity = Session::get('last_activity');

            if ($lastActivity && (time() - $lastActivity) > ($timeoutMinutes * 60)) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => 'Session expired'], 401);
                }

                return redirect()->route('login')->with('error', 'Your session has expired due to inactivity. Please log in again.');
            }

            // Update the last activity timestamp
            Session::put('last_activity', time());
            $regenerationInterval = max(300, ($timeoutMinutes * 60) / 4); 
            
            // Regenerate session ID periodically for security
            $lastRegeneration = Session::get('last_regeneration', 0);
            if (time() - $lastRegeneration > $regenerationInterval) {
                $request->session()->regenerate();
                Session::put('last_regeneration', time());
            }
        }

        return $next($request);
    }
}
