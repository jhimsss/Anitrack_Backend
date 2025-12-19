<?php

namespace App\Http\Middleware;

use Illuminate\Support\Facades\DB;

class LogUserLogin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (auth()->check()) {
            DB::transaction(function () use ($request) {
                LoginHistory::create([
                    'user_id' => auth()->id(),
                    'user_agent' => $request->userAgent(),
                    'login_at' => now()
                ]);
            });
        }

        return $response;
    }
}
