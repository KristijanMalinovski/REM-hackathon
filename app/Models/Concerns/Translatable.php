<?php
namespace App\Models\Concerns;

// Columns listed in $translatable hold {"en": ..., "mk": ..., "tr": ...}.
// $model->t('title') returns the current locale, falling back to APP_FALLBACK_LOCALE, then any value.
trait Translatable
{
    // Drop empty languages so the admin panel's blank mk/tr inputs neither save {"mk": null} nor show up as audit changes.
    public static function bootTranslatable(): void
    {
        static::saving(function ($m) {
            foreach ($m->translatable as $a) {
                $v = $m->getAttribute($a);
                if (is_array($v)) $m->setAttribute($a, array_filter($v, fn ($x) => $x !== null && $x !== '' && $x !== []) ?: null);
            }
        });
    }

    public function initializeTranslatable(): void
    {
        $this->mergeCasts(array_fill_keys($this->translatable, 'array'));
    }

    public function t(string $attribute, ?string $locale = null): mixed
    {
        $v = $this->getAttribute($attribute);
        if (! is_array($v)) return $v;
        return $v[$locale ?? app()->getLocale()] ?? $v[config('app.fallback_locale')] ?? (reset($v) ?: null);
    }
}
