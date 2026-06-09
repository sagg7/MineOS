<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

final class SetPreferredLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supportedLocales = ['es', 'en'];
        $locale = null;

        $userLocale = $request->user()?->preferredLocale();
        if (is_string($userLocale) && in_array($userLocale, $supportedLocales, true)) {
            $locale = $userLocale;
        }

        if ($request->hasSession()) {
            $sessionLocale = $request->session()->get('locale');
            if (($locale === null) && is_string($sessionLocale) && in_array($sessionLocale, $supportedLocales, true)) {
                $locale = $sessionLocale;
            }
        }

        $locale ??= config('app.locale', 'es');

        App::setLocale($locale);

        return $next($request);
    }
}
