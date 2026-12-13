<?php
namespace App\Filament;
use App\Http\Middleware\SetLocale;
use Filament\Forms\Components\{TagsInput, Textarea, TextInput};
use Filament\Schemas\Components\Fieldset;
use Filament\Tables\Columns\TextColumn;

// Admin inputs for Translatable JSON columns ({"en": ..., "mk": ..., "tr": ...}): one input per language.
// English is the fallback language, so `required` applies to English only.
class Tr
{
    /** @param class-string<TextInput|Textarea|TagsInput> $type */
    public static function make(string $name, string $type = TextInput::class, bool $required = false): Fieldset
    {
        return Fieldset::make(str($name)->headline())->columns($type === Textarea::class ? 1 : 3)->schema(array_map(
            fn ($l) => $type::make("$name.$l")->label(strtoupper($l))->required($required && $l === 'en'),
            ['en', ...array_diff(SetLocale::LOCALES, ['en'])],
        ));
    }

    // Select options for string status columns: ['short_term'] => ['short_term' => 'Short term'].
    public static function options(array $values): array
    {
        return array_combine($values, array_map(fn ($v) => (string) str($v)->headline()->lower()->ucfirst(), $values));
    }

    // Table column showing the English (fallback) text; search runs on the raw JSON.
    public static function column(string $name): TextColumn
    {
        return TextColumn::make($name)->state(fn ($record) => $record->t($name, 'en'))->searchable()->limit(60);
    }
}
