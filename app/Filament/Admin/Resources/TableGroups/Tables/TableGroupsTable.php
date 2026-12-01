<?php

namespace App\Filament\Admin\Resources\TableGroups\Tables;

use App\Models\Admin\TableGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;

class TableGroupsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                ->label(__('messages.name'))
                ->searchable()
                ->sortable(),

                TextColumn::make('number')->label(__('messages.number'))->placeholder('—'),

                TextColumn::make('people_count')
                    ->label(__('messages.guests_people'))
                    ->default(0)
                    ->badge()
                    ->color('info')
                    ->sortable(),

                TextColumn::make('occupancy')
                    ->label(__('messages.occupied_available_seats'))
                    ->state(fn ($record) => $record->occupied_seats . '/' . $record->capacity . ' ' . __('messages.occupied') . ' · ' . $record->available_seats . ' ' . __('messages.available')),

               TextColumn::make('note')
                    ->label(__('messages.note'))
                    ->limit(40),

                TextColumn::make('status')
                    ->label(__('messages.status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'open'   => 'success',
                        'full'   => 'warning',
                        'closed' => 'danger',
                        default  => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'open'   => __('messages.table_status_open'),
                        'full'   => __('messages.table_status_full'),
                        'closed' => __('messages.table_status_closed'),
                        default  => $state,
                    }),

                TextColumn::make('created_at')
                    ->label(__('messages.created_at'))
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            
            ->defaultSort('sort_order')
            ->reorderable(
                'sort_order',
                condition: function (Table $table): bool {
                    $livewire = $table->getLivewire();
                    $activeFilters = collect($livewire->getTableFiltersForm()->getState())
                        ->flatten()
                        ->filter(fn ($value) => filled($value));

                    return ! $livewire->hasTableSearch()
                        && blank($livewire->getTableColumnSearches())
                        && $activeFilters->isEmpty();
                },
            )
            ->afterReordering(fn () => TableGroup::renumberForCategory((int) session('main_category_id')))
            ->filters([
                SelectFilter::make('status')
                    ->label(__('messages.status'))
                    ->options([
                        'open'   => __('messages.table_status_open'),
                        'full'   => __('messages.table_status_full'),
                        'closed' => __('messages.table_status_closed'),
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
