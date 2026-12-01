<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Admin\Donation;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentGiftWidget extends TableWidget
{
    protected static ?string $heading = 'Recent gift records';

    public function table(Table $table): Table
    {
        return $table->query(Donation::query()->with('guest')->where('main_category_id', session('main_category_id')))
            ->defaultSort('created_at', 'desc')->paginated([5, 10])->defaultPaginationPageOption(5)->columns([
            TextColumn::make('guest.name')->label('Guest')->placeholder('Guest deleted'),
            TextColumn::make('amount_khr')->label('KHR')->money('KHR', divideBy: 1)->placeholder('—'),
            TextColumn::make('amount_usd')->label('USD')->money('USD')->placeholder('—'),
            TextColumn::make('payment_method')->label('Method')->badge(),
            TextColumn::make('created_at')->label('Received')->since(),
        ]);
    }
}
