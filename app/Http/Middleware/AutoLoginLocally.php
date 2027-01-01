<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Development convenience: signs in the account named by LOCAL_AUTO_LOGIN so
 * the sign-in page never appears. Works only when APP_ENV is local and the
 * request comes from this machine; anywhere else the setting does nothing.
 */
class AutoLoginLocally
{
    public function handle(Request $request, Closure $next): Response
    {
        $email = config('platform.identity.local_auto_login');

        if (! is_string($email) || $email === ''
            || ! app()->environment('local')
            || ! IpUtils::checkIp((string) $request->ip(), ['127.0.0.0/8', '::1'])) {
            return $next($request);
        }

        if (Auth::guest()) {
            $user = User::query()->where('email', $email)->first();

            if ($user !== null) {
                Auth::login($user);
            }
        }

        if (Auth::check() && $request->isMethod('GET') && $request->path() === '/') {
            return to_route('dashboard');
        }

        return $next($request);
    }
}
