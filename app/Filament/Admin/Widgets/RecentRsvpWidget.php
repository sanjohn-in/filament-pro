<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Admin\Guest;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentRsvpWidget extends TableWidget
{
    protected static ?string $heading = 'Recent RSVP responses';

    public function table(Table $table): Table
    {
        return $table->query(Guest::query()->where('main_category_id', session('main_category_id'))
            ->whereIn('is_attending', ['yes', 'no'])->whereNotNull('rsvp_at'))
            ->defaultSort('rsvp_at', 'desc')->paginated([5, 10])->defaultPaginationPageOption(5)->columns([
            TextColumn::make('name')->label('Guest')->searchable(),
            TextColumn::make('party_size')->label('Party size'),
            TextColumn::make('is_attending')->label('Response')->badge()->formatStateUsing(fn ($state) => $state === 'yes' ? 'Attending' : 'Not attending'),
            TextColumn::make('rsvp_at')->label('Responded')->since(),
        ]);
    }
}
