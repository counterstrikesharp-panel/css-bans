<?php

namespace App\Http\Middleware;

use App\Helpers\SetupHelper;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSetupMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!SetupHelper::isInstalled() && $request->path() !== 'setup') {
            return redirect()->route('requirement');
        }
        return $next($request);
    }
}
