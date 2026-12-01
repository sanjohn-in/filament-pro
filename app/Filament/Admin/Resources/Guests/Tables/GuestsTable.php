<?php

namespace App\Filament\Admin\Resources\Guests\Tables;

use App\Filament\Admin\Resources\Donations\Schemas\DonationForm;
use App\Filament\Admin\Resources\Guests\GuestResource;
use App\Models\Admin\Donation;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Tables\Enums\RecordActionsPosition;
use Illuminate\Support\Js;

class GuestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('messages.name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('party_size')->label(__('messages.party_size'))->badge()->sortable(),

                TextColumn::make('tag')
                    ->label(__('messages.tag'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'bride_site' => 'danger',
                        'groom_site'  => 'info',
                        'both_site'  => 'warning',
                        'other' => 'success',
                        default  => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'bride_site' => __('messages.bride_site'),
                        'groom_site'  => __('messages.groom_site'),
                        'both_site'  => __('messages.both_site'),
                        'other' => __('messages.other'),
                        default  => $state,
                    }),
                TextColumn::make('is_attending')
                    ->label(__('messages.is_attending'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'yes' => 'primary',
                        'no'  => 'danger',
                        default  => 'primary',
                    })
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'yes' => __('messages.yes'),
                        'no'  => __('messages.no'),
                        'pending' => 'Pending',
                        default  => $state,
                    }),

               

                TextColumn::make('note')
                ->label(__('messages.note'))
                ->limit(40),

                TextColumn::make('tableGroup.name')->label('Table')->placeholder('Unassigned'),

                TextColumn::make('phone')
                ->label(__('messages.phone'))
                ->searchable()
                ->placeholder('--'),

                TextColumn::make('created_at')
                ->label(__('messages.created_at'))
                ->date('d/m/Y') 
                
                ->sortable(),

                ])
            ->filters([
                SelectFilter::make('tag')
                    ->label(__('messages.tag'))
                    ->options([
                        'bride_site' => __('messages.bride_site'),
                        'groom_site'  => __('messages.groom_site'),
                        'both_site'  => __('messages.both_site'),
                        'other' => __('messages.other')
                    ]),
                SelectFilter::make('is_attending')->label('RSVP')->options(['pending' => 'Pending', 'yes' => __('messages.yes'), 'no' => __('messages.no')]),
                SelectFilter::make('table_group_id')->label('Table')->options(fn () => \App\Models\Admin\TableGroup::where('main_category_id', session('main_category_id'))->pluck('name', 'id')),
            ])
            ->recordActions([
                Action::make('tie_hand')
                ->label(__('messages.tie_hand'))
                ->button()
                ->color('info')
                ->icon('heroicon-o-hand-raised')
                ->schema(DonationForm::tieHandFields())
                ->action(function (array $data): void {
                    Donation::create($data);
                })
                ->visible(fn ($record) => ! $record->donation)
                ->successNotificationTitle(__('messages.donation_created'))
                ->modalHeading(__('messages.tie_hand'))
                ->modalSubmitActionLabel(__('messages.save'))
                ->modalWidth('xl'),

                Action::make('tied_hand')
                    ->label(__('messages.tied_hand'))
                    ->button()
                    ->color('secondary')
                    ->icon('heroicon-o-check-circle')
                    ->disabled()
                    ->visible(fn ($record) => (bool) $record->donation),

                Action::make('view_page')
                    ->label(__('messages.view'))
                    ->icon('heroicon-o-eye')
                    ->button()
                    ->color('gray')
                    ->url(fn ($record): string => GuestResource::getUrl('view', ['record' => $record])),

                Action::make('copy_invitation_link')
                    ->label(__('messages.copy_link'))
                    ->icon('heroicon-o-clipboard-document')
                    ->button()
                    ->color('gray')
                    ->alpineClickHandler(fn ($record): string => sprintf(
                        'window.navigator.clipboard.writeText(%s); $tooltip(%s, { theme: $store.theme, timeout: 1500 })',
                        Js::from($record->invitation_url)->toHtml(),
                        Js::from(__('messages.link_copied'))->toHtml(),
                    )),

                EditAction::make(),
                DeleteAction::make(),
            ], position: RecordActionsPosition::BeforeColumns)
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
