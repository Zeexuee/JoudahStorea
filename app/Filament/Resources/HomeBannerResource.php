<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HomeBannerResource\Pages;
use App\Models\HomeBanner;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class HomeBannerResource extends Resource
{
    protected static ?string $model = HomeBanner::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationLabel = 'Banner Halaman Utama';
    protected static ?string $modelLabel = 'Banner';
    protected static ?string $pluralModelLabel = 'Banner Halaman Utama';
    protected static string | \UnitEnum | null $navigationGroup = 'Manajemen Konten';
    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make('Gambar Banner')->schema([
                FileUpload::make('desktop_image')
                    ->label('Gambar Desktop (Landscape)')
                    ->image()
                    ->disk('public')
                    ->directory('banners/desktop')
                    ->maxSize(3072)
                    ->imageEditor()
                    ->required()
                    ->helperText('Rekomendasi rasio 16:9 (misal 1920x1080 px), format WebP/JPG, maksimal 3 MB.'),
                FileUpload::make('mobile_image')
                    ->label('Gambar Mobile (Portrait - Opsional)')
                    ->image()
                    ->disk('public')
                    ->directory('banners/mobile')
                    ->maxSize(3072)
                    ->imageEditor()
                    ->helperText('Rekomendasi rasio 4:5 atau 9:16 (misal 1080x1350 px). Kosongkan jika ingin memakai gambar desktop.'),
            ])->columns(2),

            Section::make('Teks Overlay & Tautan')->schema([
                TextInput::make('title')
                    ->label('Judul Banner')
                    ->required()
                    ->maxLength(150)
                    ->placeholder('Joudah Store'),
                TextInput::make('subtitle')
                    ->label('Subjudul (Opsional)')
                    ->maxLength(255)
                    ->placeholder('Fragrance & Lifestyle'),
                Toggle::make('show_overlay_text')
                    ->label('Tampilkan Teks Overlay di Atas Banner')
                    ->default(true)
                    ->helperText('Matikan jika gambar banner sudah berisi teks desain sendiri.'),
                TextInput::make('link_url')
                    ->label('Link Tujuan (Opsional)')
                    ->maxLength(255)
                    ->placeholder('/category/oud atau https://...')
                    ->rules(['nullable', 'string', 'max:255', 'regex:/^(\/|https?:\/\/)/i'])
                    ->helperText('Isi path internal (contoh: /category/oud) atau URL lengkap (https://...) jika banner dapat diklik.'),
                TextInput::make('cta_text')
                    ->label('Teks Tombol CTA (Opsional)')
                    ->maxLength(60)
                    ->placeholder('Lihat Koleksi'),
            ])->columns(2),

            Section::make('Pengaturan Tayang')->schema([
                Toggle::make('is_active')
                    ->label('Aktif / Tampilkan')
                    ->default(true),
                TextInput::make('sort_order')
                    ->label('Urutan Tampil')
                    ->numeric()
                    ->default(0),
                DateTimePicker::make('starts_at')
                    ->label('Mulai Tayang (Opsional)')
                    ->native(false),
                DateTimePicker::make('ends_at')
                    ->label('Berakhir Tayang (Opsional)')
                    ->native(false)
                    ->after('starts_at'),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('desktop_image')
                    ->label('Desktop')
                    ->disk('public')
                    ->height(48),
                ImageColumn::make('mobile_image')
                    ->label('Mobile')
                    ->disk('public')
                    ->height(48)
                    ->toggleable(),
                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->sortable()
                    ->description(fn (HomeBanner $record): ?string => $record->subtitle),
                ToggleColumn::make('is_active')
                    ->label('Aktif')
                    ->sortable(),
                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->sortable(),
                TextColumn::make('starts_at')
                    ->label('Mulai')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('ends_at')
                    ->label('Berakhir')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->filters([
                //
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

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListHomeBanners::route('/'),
            'create' => Pages\CreateHomeBanner::route('/create'),
            'edit' => Pages\EditHomeBanner::route('/{record}/edit'),
        ];
    }
}
