<?php

namespace App\Filament\Resources\Invitations;

use App\Filament\Resources\Invitations\Pages\CreateInvitation;
use App\Filament\Resources\Invitations\Pages\ListInvitations;
use App\Models\Invitation;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

// The invite-only door: staff record the signed agreement, the investor gets a personal link by email.
class InvitationResource extends Resource
{
    protected static ?string $model = Invitation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|\UnitEnum|null $navigationGroup = 'Access';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('email')->email()->required()->maxLength(255)->unique('users', 'email')
                    ->validationMessages(['unique' => 'This email already has an account.']),
                TextInput::make('capital')->label('Committed capital')->integer()->minValue(1)->maxValue(1000000000)->suffix('€')->required(),
                DatePicker::make('agreement_signed_at')->label('Agreement signed')->required()->maxDate(now()),
                Select::make('locale')->label('Email language')->options(['mk' => 'Македонски', 'en' => 'English', 'tr' => 'Türkçe'])->default('mk')->required(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('capital')->numeric()->suffix(' €')->sortable(),
                TextColumn::make('state')->badge()->state(fn (Invitation $r) => $r->state()),
                TextColumn::make('expires_at')->dateTime()->sortable(),
                TextColumn::make('accepted_at')->dateTime()->placeholder('-'),
            ])
            ->recordActions([
                Action::make('resend')->label('Resend')->icon(Heroicon::OutlinedPaperAirplane)->requiresConfirmation()
                    ->visible(fn (Invitation $r) => $r->accepted_at === null && ! User::where('email', $r->email)->exists())
                    ->action(function (Invitation $r) {
                        $r->send();
                        Notification::make()->title('A new link was emailed')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvitations::route('/'),
            'create' => CreateInvitation::route('/create'),
        ];
    }
}
