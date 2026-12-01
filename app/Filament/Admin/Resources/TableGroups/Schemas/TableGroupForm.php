<?php

namespace App\Filament\Admin\Resources\TableGroups\Schemas;

use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Unique;

class TableGroupForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Hidden::make('main_category_id')
                ->default(fn () => session('main_category_id'))
                ->dehydrated(false),
                
                Hidden::make('user_id')
                ->default(fn () => Auth::id()),

                Hidden::make('name_is_auto')->default(true),

                TextInput::make('name')
                            ->label(__('messages.name'))
                            ->default(fn () => \App\Models\Admin\TableGroup::suggestedName(
                                \App\Models\Admin\TableGroup::nextNumberForCategory((int) session('main_category_id'))
                            ))
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($set) => $set('name_is_auto', false))
                            ->helperText('The name follows the table number until you customize it.')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Table One, VIP Table...'),

                TextInput::make('number')
                    ->label(__('messages.table_number'))
                    ->integer()
                    ->minValue(1)
                    ->default(fn () => (string) \App\Models\Admin\TableGroup::nextNumberForCategory((int) session('main_category_id')))
                    ->live(onBlur: true)
                    ->afterStateUpdated(function ($state, $get, $set): void {
                        if ($get('name_is_auto') && filled($state) && (int) $state > 0) {
                            $set('name', \App\Models\Admin\TableGroup::suggestedName((int) $state));
                        }
                    })
                    ->maxLength(50)
                    ->required()
                    ->unique(
                        table: 'table_groups',
                        column: 'number',
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule) => $rule->where('main_category_id', session('main_category_id')),
                    )
                    ->helperText(__('messages.table_number_helper'))
                    ->placeholder('1, 2, A, B...'),

                TextInput::make('capacity')
                    ->label(__('messages.seat_capacity'))
                    ->integer()
                    ->minValue(1)
                    ->default(10)
                    ->required(),


                Grid::make(2)->schema([
                    Select::make('tag')
                    ->label(__('messages.tag'))
                    ->options([
                        'bride_table' => __('messages.bride_table'),
                        'groom_table' => __('messages.groom_table'),
                    ]),

                    Select::make('status')
                        ->label(__('messages.status'))
                        ->options([
                            'open'   => __('messages.table_status_open'),
                            'full'   => __('messages.table_status_full'),
                            'closed' => __('messages.table_status_closed'),
                        ])
                        ->default('open')
                        ->required()
                        ->native(false),
                ]),

                Textarea::make('note')
                    ->label(__('messages.note'))
                    ->rows(2)
                    ->nullable()
                    ->columnSpanFull(),
            ]);
    }
}
