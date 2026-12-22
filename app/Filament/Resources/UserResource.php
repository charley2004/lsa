<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\Prediction;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Everyone who signed up on the site (the leads), and their VIP end date. */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $modelLabel = 'member';

    protected static ?string $navigationIcon = 'heroicon-o-users';

    // Admin logins are managed with `php artisan lsa:set-admin-password`, not here.
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('is_admin', false);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('email')->disabled(),
            Forms\Components\DateTimePicker::make('vip_until')
                ->label('VIP until (Lagos time)')
                ->helperText('Empty = free account.')
                ->timezone(Prediction::displayTimezone())
                ->seconds(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('email')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('vip_until')->label('VIP until')->placeholder('Free')
                    ->dateTime('j M Y, H:i', Prediction::displayTimezone())->sortable(),
                Tables\Columns\IconColumn::make('marketing_consent_at')->label('Agreed to emails')
                    ->state(fn (User $record) => $record->marketing_consent_at !== null)->boolean(),
                Tables\Columns\TextColumn::make('created_at')->label('Joined')
                    ->dateTime('j M Y, H:i', Prediction::displayTimezone())->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\Filter::make('vip')->label('VIP now')
                    ->query(fn (Builder $query) => $query->where('vip_until', '>', now())),
                Tables\Filters\Filter::make('emails')->label('Agreed to emails')
                    ->query(fn (Builder $query) => $query->whereNotNull('marketing_consent_at')),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('Set VIP'),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageUsers::route('/')];
    }
}
