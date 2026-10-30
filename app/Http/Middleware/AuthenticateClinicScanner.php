<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateClinicScanner
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.clinic_scanner.token', '');
        $provided = (string) $request->header('X-Clinic-Scanner-Key', '');

        if ($expected === '') {
            return response()->json(['message' => 'Clinic scanner API is not configured.'], 503);
        }

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json(['message' => 'Invalid clinic scanner key.'], 401);
        }

        return $next($request);
    }
}
