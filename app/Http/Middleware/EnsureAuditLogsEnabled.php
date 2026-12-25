<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAuditLogsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('dms.audit_logs.enabled'), 404);

        return $next($request);
    }
}
