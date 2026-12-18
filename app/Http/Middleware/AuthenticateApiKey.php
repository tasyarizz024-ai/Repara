<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainKey = $request->header('X-Api-Key');

        if ($plainKey !== null && $plainKey !== '') {
            $hash = hash('sha256', $plainKey);
            $record = ApiKey::query()
                ->where('key_hash', $hash)
                ->whereNull('revoked_at')
                ->with('user')
                ->first();

            if (! $record || ! $record->user || $record->user->status !== 'active') {
                return response()->json(['message' => 'Kunci API tidak sah atau sudah dicabut.'], 401);
            }

            $record->forceFill(['last_used_at' => now()])->save();
            Auth::setUser($record->user);
            $request->setUserResolver(fn () => $record->user);

            return $next($request);
        }

        if (Auth::guard('web')->check()) {
            return $next($request);
        }

        return response()->json(['message' => 'Autentikasi diperlukan.'], 401);
    }
}
