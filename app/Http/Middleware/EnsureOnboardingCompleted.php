<?php

namespace App\Http\Middleware;

use App\Models\GeneralSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOnboardingCompleted
{
    public function handle(Request $request, Closure $next): Response
    {
        $excludedRoutes = ['admin.onboarding', 'store-setup.edit'];

        if (GeneralSetting::get('on_boarding') === null && ! in_array($request->route()?->getName(), $excludedRoutes)) {
            return redirect()->route('admin.onboarding');
        }

        return $next($request);
    }
}
