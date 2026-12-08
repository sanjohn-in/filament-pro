<?php

namespace App\Filament\Admin\Resources\MainCategories\Schemas;

use App\Services\ImageCompressor;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class MainCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Hidden::make('user_id')->default(fn () => Auth::id()),

            Tabs::make('Main category sections')
                ->tabs([
                    Tab::make('Event details')
                        ->schema([
                            Grid::make(2)->schema([
                                Select::make('type')
                                    ->label(__('messages.type'))
                                    ->options([
                                        'wedding' => __('messages.wedding'),
                                        'engagement' => __('messages.engagement'),
                                        'birthday' => __('messages.birthday'),
                                        'handtied_ceremony' => __('messages.handtied_ceremony'),
                                        'other' => __('messages.other'),
                                    ])
                                    ->required(),

                                TextInput::make('slug')
                                    ->unique()
                                    ->readOnly()
                                    ->required()
                                    ->label(__('messages.slug')),

                                DatePicker::make('date')
                                    ->native()
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function ($state, callable $set, $record): void {
                                        if ($record || ! $state) {
                                            return;
                                        }

                                        $date = \Carbon\Carbon::parse($state);
                                        $timePart = $date->format('H:i') !== '00:00'
                                            ? $date->format('Hi')
                                            : rand(1000, 9999);

                                        $set('slug', $date->format('dmY') . '-' . $timePart);
                                    })
                                    ->label(__('messages.date')),

                                TimePicker::make('time')
                                    ->label(__('messages.time'))
                                    ->native(false)
                                    ->seconds(false)
                                    ->minutesStep(5)
                                    ->required(),

                                Select::make('music_id')
                                    ->label(__('messages.music'))
                                    ->relationship('musics', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->columnSpanFull(),
                            ]),
                        ]),

                    Tab::make('Names')
                        ->schema([
                            Section::make('Khmer names')
                                ->schema([
                                    Grid::make(2)->schema([
                                        TextInput::make('groom_name')
                                            ->placeholder('ធូ សាន')
                                            ->label(__('messages.groom_name_kh'))
                                            ->required(),
                                        TextInput::make('bride_name')
                                            ->placeholder('ហ៊ុន ចាន់ម៉ាលីលី')
                                            ->label(__('messages.bride_name_kh'))
                                            ->required(),
                                    ]),
                                ]),

                            Section::make('English names')
                                ->schema([
                                    Grid::make(2)->schema([
                                        TextInput::make('groom_name_en')
                                            ->placeholder('Thou San')
                                            ->label(__('messages.groom_name_en')),
                                        TextInput::make('bride_name_en')
                                            ->placeholder('Hun Chanmalyly')
                                            ->label(__('messages.bride_name_en')),
                                    ]),
                                ]),
                        ]),

                    Tab::make('Location & schedule')
                        ->schema([
                            Grid::make(2)->schema([
                                TextInput::make('google_map')
                                    ->label(__('messages.google_map'))
                                    ->helperText(__('messages.google_map_helper')),
                                Textarea::make('address')
                                    ->label(__('messages.address'))
                                    ->rows(2),
                            ]),

                            Repeater::make('schedules')
                                ->label(__('messages.schedules', ['default' => 'Event Schedules']))
                                ->helperText(__('messages.schedules_helper'))
                                ->schema([
                                    TextInput::make('label_kh')
                                        ->label(__('messages.ceremony_label_kh', ['default' => 'Label Kh']))
                                        ->placeholder('e.g. កិច្ចសន្យាអាពាហ៍ពិពាហ៍, ពិធីទទួលភ្ញៀវ…')
                                        ->required(),
                                    TextInput::make('label_en')
                                        ->label(__('messages.ceremony_label_en', ['default' => 'Label En']))
                                        ->placeholder('e.g. Wedding ceremony, Reception…')
                                        ->required(),
                                    TimePicker::make('time')
                                        ->label(__('messages.ceremony_time', ['default' => 'Time']))
                                        ->native()
                                        ->seconds(false)
                                        ->minutesStep(5)
                                        ->required(),
                                    TimePicker::make('end_time')
                                        ->label(__('messages.ceremony_end_time'))
                                        ->native()
                                        ->seconds(false)
                                        ->minutesStep(5)
                                        ->required(),
                                    Textarea::make('note_kh')
                                        ->label(__('messages.ceremony_note_kh'))
                                        ->placeholder('ឧ. ពេលនេះថតរូបអនុស្សាវរីយ៍')
                                        ->rows(2),
                                    Textarea::make('note_en')
                                        ->label(__('messages.ceremony_note_en'))
                                        ->placeholder('e.g. Photo session')
                                        ->rows(2),
                                    Toggle::make('show_note')
                                        ->label(__('messages.show_schedule_item'))
                                        ->helperText(__('messages.show_schedule_note_helper'))
                                        ->default(false)
                                        ->columnSpanFull(),
                                ])
                                ->columns(2)
                                ->addActionLabel(__('messages.add_schedule'))
                                ->reorderable()
                                ->collapsible()
                                ->cloneable()
                                ->defaultItems(1)
                                ->columnSpanFull(),
                        ]),

                    Tab::make('Design & media')
                        ->schema([
                            Select::make('default_theme_id')
                                ->label(__('messages.theme', ['default' => 'Theme']))
                                ->relationship('defaultTheme', 'name')
                                ->searchable()
                                ->preload()
                                ->default(1),

                            Grid::make(2)->schema([
                                ColorPicker::make('theme_color')
                                    ->label(__('messages.theme_color'))
                                    ->default('#ffbf00')
                                    ->formatStateUsing(fn ($state) => filled($state) ? ('#' . ltrim($state, '#')) : '#ffbf00')
                                    ->required(),
                                ColorPicker::make('bg_color')
                                    ->label(__('messages.background_color'))
                                    ->default('#FAF6EE')
                                    ->formatStateUsing(fn ($state) => filled($state) ? ('#' . ltrim($state, '#')) : '#FAF6EE')
                                    ->required(),
                            ]),

                            Grid::make(2)->schema([
                                FileUpload::make('cover_image')
                                    ->disk('public')
                                    ->directory('cover')
                                    ->image()
                                    ->imageEditor()
                                    ->imageEditorAspectRatioOptions([null, '16:9', '4:3', '1:1'])
                                    ->label(__('messages.cover_image'))
                                    ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => ImageCompressor::compressAndSave($file, 'cover')),

                                FileUpload::make('qr_code')
                                    ->disk('public')
                                    ->directory('qr')
                                    ->visibility('public')
                                    ->image()
                                    ->imageEditorAspectRatioOptions([null, '16:9', '4:3', '1:1'])
                                    ->label(__('messages.qr_code')),
                            ]),

                            FileUpload::make('portfolios')
                                ->disk('public')
                                ->directory(function (): string {
                                    $username = Auth::user()?->name ?? 'guest';
                                    $folder = Str::of($username)->lower()->replace(' ', '');

                                    return "portfolios/{$folder}";
                                })
                                ->image()
                                ->multiple()
                                ->maxFiles(24)
                                ->reorderable()
                                ->helperText(__('messages.portfolios_helper'))
                                ->panelLayout('grid')
                                ->imageEditor()
                                ->imageEditorAspectRatioOptions([null, '1:1', '4:3', '16:9'])
                                ->label(__('messages.portfolios'))
                                ->columnSpanFull()
                                ->saveUploadedFileUsing(function (TemporaryUploadedFile $file): string {
                                    $username = Auth::user()?->name ?? 'guest';
                                    $folder = Str::of($username)->lower()->replace(' ', '');
                                    $directory = "portfolios/{$folder}";
                                    $sourcePath = $file->getRealPath();
                                    $mime = mime_content_type($sourcePath);

                                    $source = match ($mime) {
                                        'image/png' => imagecreatefrompng($sourcePath),
                                        'image/webp' => imagecreatefromwebp($sourcePath),
                                        'image/gif' => imagecreatefromgif($sourcePath),
                                        default => imagecreatefromjpeg($sourcePath),
                                    };

                                    $width = imagesx($source);
                                    $height = imagesy($source);

                                    if ($width > 1920) {
                                        $scale = 1920 / $width;
                                        $canvas = imagecreatetruecolor(1920, (int) round($height * $scale));
                                        imagealphablending($canvas, false);
                                        imagesavealpha($canvas, true);
                                        imagecopyresampled($canvas, $source, 0, 0, 0, 0, 1920, (int) round($height * $scale), $width, $height);
                                        imagedestroy($source);
                                        $source = $canvas;
                                    }

                                    $filename = pathinfo($file->hashName(), PATHINFO_FILENAME) . '.jpg';
                                    $path = "{$directory}/{$filename}";
                                    ob_start();
                                    imagejpeg($source, null, 75);
                                    $data = ob_get_clean();
                                    imagedestroy($source);
                                    Storage::disk('public')->put($path, $data);

                                    return $path;
                                }),
                        ]),

                    Tab::make('Visibility')
                        ->schema([
                            Toggle::make('is_visible')
                                ->default(true)
                                ->required()
                                ->label(__('messages.is_visible')),
                        ]),
                ])
                ->contained()
                ->columnSpanFull(),
        ]);
    }

}
