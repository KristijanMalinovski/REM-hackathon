<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;

// First touch of a visit: remember the campaign (utm_*) and outside referrer, so an inquiry sent pages later
// still says where the visitor came from (MKT brief: qualified leads and cost per lead by channel).
class TrackAttribution
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET') && ! $request->session()->has('attribution')) {
            $str = fn ($v) => is_string($v) && $v !== '' ? mb_substr($v, 0, 190) : null;
            $ref = $request->headers->get('referer');
            $request->session()->put('attribution', array_filter([
                'utm_source' => $str($request->query('utm_source')),
                'utm_medium' => $str($request->query('utm_medium')),
                'utm_campaign' => $str($request->query('utm_campaign')),
                'referrer' => $ref && parse_url($ref, PHP_URL_HOST) !== $request->getHost() ? mb_substr($ref, 0, 500) : null,
            ]));
        }
        return $next($request);
    }
}
