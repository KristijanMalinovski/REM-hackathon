<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ __('invest.mail.title') }}</title></head>
<body style="margin:0;padding:24px 12px;background:#0c1828;font-family:Poppins,Arial,sans-serif;color:#ece6d8">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:620px;margin:0 auto;border:1px solid #53657b;border-collapse:collapse">
  <tr><td style="padding:18px 24px;background:#0c1828;color:#d5b978;font-family:Georgia,serif;font-size:30px">REM <span style="font:11px Arial,sans-serif">Real Estate Managment</span></td></tr>
  <tr><td style="padding:32px 24px;background:#132540">
    <p style="margin:0 0 20px;color:#d4b979;font-size:11px;font-weight:600;letter-spacing:1.4px">{{ __('invest.mail.eyebrow') }} / {{ mb_strtoupper(__('invest.demo')) }}</p>
    <h1 style="margin:0 0 14px;font:700 38px/1.15 'Cormorant Garamond',Georgia,serif;color:#fffbf2">{{ __('invest.mail.title') }}</h1>
    <p style="font-size:12px;color:#9fabbd">{{ __('invest.mail.from', ['name' => $invitation->name]) }}</p>
    <p>{{ __('invest.mail.hello', ['name' => \Illuminate\Support\Str::before($invitation->name.' ', ' ')]) }}</p>
    <p style="line-height:1.55">{{ __('invest.mail.body') }}</p>
    <p style="margin:26px 0"><a href="{{ $url }}" style="display:inline-block;padding:13px 18px;background:#d4b979;color:#0c1828;font-weight:600;font-size:14px;text-decoration:none">{{ __('invest.mail.action') }} →</a></p>
    <p style="margin:0;padding-top:20px;border-top:1px solid #53657b;font-size:12px;color:#9fabbd">{{ __('invest.mail.personal') }}<br>{{ __('invest.mail.expires', ['date' => $invitation->expires_at->translatedFormat('j M Y')]) }}<br>{{ __('invest.no_funds') }}</p>
  </td></tr>
</table>
</body></html>
