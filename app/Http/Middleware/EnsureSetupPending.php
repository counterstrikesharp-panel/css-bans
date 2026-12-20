<?php

namespace App\Http\Middleware;

use App\Helpers\SetupHelper;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Closes the installer (/requirement, /setup) once the panel is installed.
 */
class EnsureSetupPending
{
    public function handle(Request $request, Closure $next): Response
    {
        if (SetupHelper::isInstalled()) {
            if ($request->isMethod('GET')) {
                return redirect('/');
            }
            abort(403, 'Setup has already been completed.');
        }

        return $next($request);
    }
}
