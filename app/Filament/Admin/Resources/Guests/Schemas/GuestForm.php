<?php

namespace App\Filament\Admin\Resources\Guests\Schemas;

use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class GuestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('messages.guest_information'))
                    ->schema([
                        Hidden::make('main_category_id')->default(fn() => session('main_category_id'))->dehydrated(false),

                        Grid::make()->columns(fn (): int => \App\Models\Admin\TableGroup::where('main_category_id', session('main_category_id'))->exists() ? 2 : 1)->schema([
                            TextInput::make('name')
                                ->label(__('messages.guest_name'))
                                ->required()
                                ->maxLength(255),

                            Select::make('table_group_id')
                                ->label(__('messages.table_group'))
                                ->options(function () {
                                    return \App\Models\Admin\TableGroup::query()
                                        ->where('main_category_id', session('main_category_id'))
                                        ->whereIn('status', ['open', 'full'])
                                        ->withSum('guests as people_count', 'party_size')
                                        ->get()
                                        ->mapWithKeys(fn ($table) => [
                                            $table->id => ($table->number ? 'Table ' . $table->number . ' — ' : '')
                                                . $table->name . ' (' . $table->occupied_seats . '/' . $table->capacity . ')',
                                        ]);
                                })
                                ->searchable()
                                ->nullable()
                                ->native(false)
                                ->visible(fn (): bool => \App\Models\Admin\TableGroup::where('main_category_id', session('main_category_id'))->exists())
                                ->placeholder(__('messages.select_table')),
                        ])->columnSpanFull(),

                        Grid::make()->columns(['default' => 1, 'md' => 2, 'xl' => 3])->schema([
                            Select::make('party_type')
                                ->label(__('messages.guest_type'))
                                ->options([
                                    'single' => __('messages.guest_type_single'),
                                    'couple' => __('messages.guest_type_couple'),
                                    'custom' => __('messages.guest_type_custom'),
                                ])
                                ->default('single')
                                ->helperText(__('messages.guest_type_custom_helper'))
                                ->live()
                                ->dehydrated(false)
                                ->afterStateHydrated(function ($state, $record, $set): void {
                                    if ($record) {
                                        $set('party_type', match ((int) $record->party_size) { 1 => 'single', 2 => 'couple', default => 'custom' });
                                    }
                                })
                                ->afterStateUpdated(function ($state, $set): void {
                                    if ($state === 'single') $set('party_size', 1);
                                    if ($state === 'couple') $set('party_size', 2);
                                    if ($state === 'custom') $set('party_size', null);
                                })
                                ->columnSpan(fn (Get $get): int|array => $get('party_type') === 'custom'
                                    ? 1
                                    : ['default' => 1, 'md' => 1, 'xl' => 2])
                                ->required(),

                            TextInput::make('party_size')
                                ->label(__('messages.party_size'))
                                ->default(1)
                                ->integer()
                                ->minValue(1)
                                ->helperText(__('messages.party_size_helper'))
                                ->required(fn (Get $get): bool => $get('party_type') === 'custom')
                                ->visible(fn (Get $get): bool => $get('party_type') === 'custom')
                                ->dehydratedWhenHidden(),

                            TextInput::make('phone')
                                ->label(__('messages.phone'))
                                ->tel()
                                ->nullable(),
                        ])->columnSpanFull(),

                        Grid::make(3)->schema([
                            Select::make('tag')
                                ->label(__('messages.tag'))
                                ->options([
                                    'groom_site' => __('messages.groom_site'),
                                    'bride_site' => __('messages.bride_site'),
                                    'both_site' => __('messages.both_site'),
                                    'other' => __('messages.other'),
                                ])
                                ->required(),

                            Select::make('is_attending')
                                ->label(__('messages.is_attending'))
                                ->options([
                                    'pending' => __('messages.pending'),
                                    'yes' => __('messages.yes'),
                                    'no' => __('messages.no'),
                                ])
                                ->default('pending')
                                ->required(),
                            Select::make('lang')
                                ->label(__('messages.language'))
                                ->options([
                                    'kh' => __('messages.khmer'),
                                    'en' => __('messages.english'),
                                ])->default('kh')
                                ->required(),
                        ])->columnSpanFull(),

                        Textarea::make('note')
                            ->label(__('messages.note'))
                            ->rows(2)->columnSpanFull(),

                    ])

                    ->columns(2),
            ])->columns(1);
    }
}
