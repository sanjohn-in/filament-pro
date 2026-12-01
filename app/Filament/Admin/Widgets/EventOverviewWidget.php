<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Admin\Donation;
use App\Models\Admin\Guest;
use App\Models\Admin\TableGroup;
use Filament\Widgets\StatsOverviewWidget as BaseStatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class EventOverviewWidget extends BaseStatsOverviewWidget
{
    protected function getStats(): array
    {
        $categoryId = session('main_category_id');
        $guests = Guest::query()->where('main_category_id', $categoryId);
        $tables = TableGroup::query()->where('main_category_id', $categoryId);
        $gifts = Donation::query()->where('main_category_id', $categoryId);

        $partySum = fn (string $status) => (int) (clone $guests)->where('is_attending', $status)->sum('party_size');
        $totalInvitedPeople = (int) (clone $guests)->sum('party_size');
        $occupiedSeats = (int) (clone $guests)->whereNotNull('table_group_id')->sum('party_size');

        return [
            Stat::make('Invited guests', (clone $guests)->count())->icon('heroicon-o-users'),
            Stat::make('Expected attendees', $totalInvitedPeople)->icon('heroicon-o-user-group'),
            Stat::make('Confirmed attendees', $partySum('yes'))->color('success')->icon('heroicon-o-check-circle'),
            Stat::make('Not attending', (clone $guests)->where('is_attending', 'no')->count())->color('danger')->icon('heroicon-o-x-circle'),
            Stat::make('Pending RSVP', (clone $guests)->where('is_attending', 'pending')->count())->color('warning')->icon('heroicon-o-clock'),
            Stat::make('Occupied seats', $occupiedSeats)->description('Guests assigned to tables')->icon('heroicon-o-squares-2x2'),
            Stat::make('Tables', (clone $tables)->count())->icon('heroicon-o-table-cells'),
            Stat::make('Cash gifts (KHR)', number_format((float) (clone $gifts)->sum('amount_khr'), 0) . ' ៛')->icon('heroicon-o-banknotes'),
            Stat::make('Cash gifts (USD)', '$' . number_format((float) (clone $gifts)->sum('amount_usd'), 2))->icon('heroicon-o-currency-dollar'),
        ];
    }
}
