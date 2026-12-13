<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Public site: language comes from the URL (/en/..., /tr/...; no prefix = Macedonian) so each language is indexable.
// Investor portal: language comes from the session (/lang/en), since private pages are never indexed.
class SetLocale
{
    public const LOCALES = ['mk', 'en', 'tr'];

    public const DEFAULT = 'mk';

    public function handle(Request $request, Closure $next)
    {
        $locale = $request->route('locale');
        if ($locale) {
            $request->route()->forgetParameter('locale');
        } elseif ($request->is('portal', 'portal/*')) {
            if (in_array($request->query('lang'), self::LOCALES, true)) {
                $request->session()->put('locale', $request->query('lang'));

                // Drop it from the address, or going back after /lang/.. would undo the switch.
                return redirect($request->fullUrlWithoutQuery('lang'));
            }
            $locale = $request->session()->get('locale', self::DEFAULT);
        }
        app()->setLocale(in_array($locale, self::LOCALES, true) ? $locale : self::DEFAULT);

        return $next($request);
    }
}
