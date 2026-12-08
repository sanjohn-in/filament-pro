<?php

namespace App\Filament\Admin\Resources\Guests;

use App\Filament\Admin\Resources\Guests\Pages\CreateGuest;
use App\Filament\Admin\Resources\Guests\Pages\EditGuest;
use App\Filament\Admin\Resources\Guests\Pages\ListGuests;
use App\Filament\Admin\Resources\Guests\Pages\ViewGuest;
use App\Filament\Admin\Resources\Guests\Schemas\GuestForm;
use App\Filament\Admin\Resources\Guests\Schemas\GuestInfolist;
use App\Filament\Admin\Resources\Guests\Tables\GuestsTable;
use App\Filament\Admin\Resources\Guests\RelationManagers\DonationsRelationManager;
use App\Models\Admin\Guest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class GuestResource extends Resource
{
    protected static ?string $model = Guest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $recordTitleAttribute = 'Guest';
    
    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return GuestForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return GuestInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
    
        return GuestsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('main_category_id', session('main_category_id'))
            ->with([
                'mainCategory:id,slug,default_theme_id',
                'tableGroup:id,name',
                'donation:id,guest_id',
            ]);
    }
    public static function getRelations(): array
    {
        return [
            DonationsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGuests::route('/'),
            'create' => CreateGuest::route('/create'),
            'view' => ViewGuest::route('/{record}'),
            'edit' => EditGuest::route('/{record}/edit'),
        ];
    }
    public static function canViewAny(): bool
    {
        return session()->has('main_category_id');
    }

    public static function getNavigationLabel(): string { return __('messages.guests'); }
    public static function getModelLabel(): string { return __('messages.guest'); }
    public static function getPluralModelLabel(): string { return __('messages.guests'); }
    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::when(
            session()->has('main_category_id'),
            fn ($query) => $query->where('main_category_id', session('main_category_id'))
        )->sum('party_size');
    }

}
