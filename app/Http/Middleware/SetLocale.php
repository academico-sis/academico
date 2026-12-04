<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolveLocale($request);

        App::setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }

    private function resolveLocale(Request $request): string
    {
        $locales = config('app.locales');

        $userLocale = auth()->user()?->locale;

        if (in_array($userLocale, $locales, true)) {
            return $userLocale;
        }

        $sessionLocale = $request->session()->get('locale');

        if (in_array($sessionLocale, $locales, true)) {
            return $sessionLocale;
        }

        // The first locale is used when the browser asks for none of them.
        if (in_array(config('academico.locale'), $locales, true)) {
            $locales = array_values(array_unique([config('academico.locale'), ...$locales]));
        }

        return $request->getPreferredLanguage($locales);
    }
}
