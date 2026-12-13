<?php

use App\Http\Middleware\SetLocale;

// Public-site URL in a language: Macedonian has no prefix, others get /en, /tr.
function lurl(string $path = '/', ?string $locale = null): string
{
    $locale ??= app()->getLocale();
    $path = '/'.ltrim($path, '/');
    if ($locale === SetLocale::DEFAULT) {
        return url($path);
    }

    return url('/'.$locale.($path === '/' ? '' : $path));
}

// The page being viewed, in another language (for the language switcher and hreflang tags).
function lurl_switch(string $locale): string
{
    $path = preg_replace('#^/(en|tr)(?=/|$)#', '', '/'.ltrim(request()->path(), '/')) ?: '/';
    $qs = request()->getQueryString();

    return lurl($path, $locale).($qs ? '?'.$qs : '');
}

// Money in the portal: 50.000 €
function eur(int|float $amount): string
{
    return number_format($amount, 0, ',', '.').' €';
}
