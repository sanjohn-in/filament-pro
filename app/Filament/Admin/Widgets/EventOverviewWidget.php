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
        $guestStats = Guest::query()
            ->where('main_category_id', $categoryId)
            ->selectRaw(
                'COUNT(*) AS total_guests,
                COALESCE(SUM(party_size), 0) AS expected_attendees,
                COALESCE(SUM(CASE WHEN is_attending = ? THEN party_size ELSE 0 END), 0) AS confirmed_attendees,
                COALESCE(SUM(CASE WHEN is_attending = ? THEN 1 ELSE 0 END), 0) AS not_attending,
                COALESCE(SUM(CASE WHEN is_attending = ? THEN 1 ELSE 0 END), 0) AS pending_rsvps,
                COALESCE(SUM(CASE WHEN table_group_id IS NOT NULL THEN party_size ELSE 0 END), 0) AS occupied_seats',
                ['yes', 'no', 'pending'],
            )
            ->first();

        $giftTotals = Donation::query()
            ->where('main_category_id', $categoryId)
            ->selectRaw('COALESCE(SUM(amount_khr), 0) AS total_khr, COALESCE(SUM(amount_usd), 0) AS total_usd')
            ->first();

        $totalTables = TableGroup::query()->where('main_category_id', $categoryId)->count();

        return [
            Stat::make('Invited guests', (int) $guestStats->total_guests)->icon('heroicon-o-users'),
            Stat::make('Expected attendees', (int) $guestStats->expected_attendees)->icon('heroicon-o-user-group'),
            Stat::make('Confirmed attendees', (int) $guestStats->confirmed_attendees)->color('success')->icon('heroicon-o-check-circle'),
            Stat::make('Not attending', (int) $guestStats->not_attending)->color('danger')->icon('heroicon-o-x-circle'),
            Stat::make('Pending RSVP', (int) $guestStats->pending_rsvps)->color('warning')->icon('heroicon-o-clock'),
            Stat::make('Occupied seats', (int) $guestStats->occupied_seats)->description('Guests assigned to tables')->icon('heroicon-o-squares-2x2'),
            Stat::make('Tables', $totalTables)->icon('heroicon-o-table-cells'),
            Stat::make('Cash gifts (KHR)', number_format((float) $giftTotals->total_khr, 0) . ' ៛')->icon('heroicon-o-banknotes'),
            Stat::make('Cash gifts (USD)', '$' . number_format((float) $giftTotals->total_usd, 2))->icon('heroicon-o-currency-dollar'),
        ];
    }
}
