<?php

namespace App\Filament\Admin\Resources\Guests\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DonationsRelationManager extends RelationManager
{
    protected static string $relationship = 'donations';

    protected static ?string $title = 'Gift records';

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('amount_khr')->label('KHR')->money('KHR', divideBy: 1),
            TextColumn::make('amount_usd')->label('USD')->money('USD'),
            TextColumn::make('payment_method')->label('Payment method')->badge(),
            TextColumn::make('note')->label('Note')->placeholder('—'),
            TextColumn::make('created_at')->label('Received')->dateTime(),
        ]);
    }
}
