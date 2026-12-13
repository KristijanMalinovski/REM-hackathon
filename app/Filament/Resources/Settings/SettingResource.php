<?php

namespace App\Filament\Resources\Settings;

use App\Filament\Resources\Settings\Pages\ManageSettings;
use App\Models\Setting;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

// Site-wide key/value pairs (phone, email, whatsapp…). `value` is JSON: plain text is stored as a string,
// valid JSON (90, {"en": "...", "mk": "..."}) is stored as that value.
class SettingResource extends Resource
{
    protected static ?string $model = Setting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    public static function show(mixed $v, int $flags = 0): ?string
    {
        return $v === null || is_string($v) ? $v : json_encode($v, $flags | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('key')->required()->alphaDash()->unique(ignoreRecord: true)->disabledOn('edit')
                    ->helperText('Views read it as $settings[\'key\']'),
                Textarea::make('value')->required()->rows(5)->columnSpanFull()
                    ->formatStateUsing(fn ($state) => self::show($state, JSON_PRETTY_PRINT))
                    ->dehydrateStateUsing(fn (string $state) => json_validate($state) ? json_decode($state, true) : $state)
                    ->helperText('Plain text, a number, or translations as {"en": "...", "mk": "...", "tr": "..."}'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')->searchable(),
                TextColumn::make('value')->state(fn (Setting $r) => self::show($r->value))->limit(80),
                TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSettings::route('/'),
        ];
    }
}
