<?php

namespace App\Modules\ProductionManagement\Presentation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckProductionStagePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();
        abort_unless($user !== null && $user->hasPermission($permission), 403);

        return $next($request);
    }
}
