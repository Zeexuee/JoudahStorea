<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PromoPopupResource\Pages;
use App\Models\PromoPopup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class PromoPopupResource extends Resource
{
    protected static ?string $model = PromoPopup::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationLabel = 'Pop-Up Brosur Promo';
    protected static ?string $modelLabel = 'Brosur Promo';
    protected static ?string $pluralModelLabel = 'Pop-Up Brosur Promo';
    protected static string | \UnitEnum | null $navigationGroup = 'Manajemen Konten';
    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make('Brosur Promosi')->schema([
                FileUpload::make('image')
                    ->label('Gambar Brosur Promosi')
                    ->image()
                    ->disk('public')
                    ->directory('promos')
                    ->maxSize(4096)
                    ->imageEditor()
                    ->required()
                    ->columnSpanFull()
                    ->helperText('Unggah gambar brosur promosi (portrait 4:5, square 1:1, atau landscape). Maksimal 4 MB.'),
                TextInput::make('title')
                    ->label('Judul Promo')
                    ->required()
                    ->maxLength(150)
                    ->placeholder('Promo Spesial Ramadhan'),
                Toggle::make('show_text_content')
                    ->label('Tampilkan Teks di Bawah Brosur')
                    ->default(false)
                    ->helperText('Matikan jika gambar brosur sudah berisi teks lengkap.'),
                Textarea::make('description')
                    ->label('Deskripsi Singkat (Opsional)')
                    ->rows(3)
                    ->columnSpanFull()
                    ->placeholder('Dapatkan potongan spesial untuk seluruh koleksi parfum pilihan.'),
            ])->columns(2),

            Section::make('Tautan & Tombol CTA')->schema([
                TextInput::make('link_url')
                    ->label('Link Tujuan Saat Brosur / Tombol Diklik (Opsional)')
                    ->maxLength(255)
                    ->placeholder('/category/oud atau https://...')
                    ->rules(['nullable', 'string', 'max:255', 'regex:/^(\/|https?:\/\/)/i'])
                    ->helperText('Isi path internal (contoh: /category/oud) atau URL lengkap (https://...)'),
                TextInput::make('cta_text')
                    ->label('Teks Tombol CTA (Opsional)')
                    ->maxLength(60)
                    ->placeholder('Lihat Promo')
                    ->helperText('Jika kosong namun link diisi, seluruh gambar brosur dapat diklik.'),
            ])->columns(2),

            Section::make('Aturan Tampil & Jadwal')->schema([
                Toggle::make('is_active')
                    ->label('Aktif / Tampilkan')
                    ->default(true),
                Select::make('display_frequency')
                    ->label('Frekuensi Tampil ke Pengunjung')
                    ->options(PromoPopup::frequencyOptions())
                    ->default(PromoPopup::FREQUENCY_ONCE_EVER)
                    ->required(),
                TextInput::make('delay_seconds')
                    ->label('Jeda Sebelum Muncul (Detik)')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(15)
                    ->default(1)
                    ->suffix('detik'),
                Toggle::make('only_on_homepage')
                    ->label('Hanya Tampil di Halaman Utama')
                    ->default(false)
                    ->helperText('Jika mati, pop-up tampil di halaman publik pertama yang dibuka pengunjung (tetap nonaktif di checkout/pembayaran).'),
                TextInput::make('sort_order')
                    ->label('Urutan Prioritas')
                    ->numeric()
                    ->default(0)
                    ->helperText('Jika ada lebih dari 1 brosur aktif, urutan terkecil diprioritaskan.'),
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
                ImageColumn::make('image')
                    ->label('Brosur')
                    ->disk('public')
                    ->height(56),
                TextColumn::make('title')
                    ->label('Judul Promo')
                    ->searchable()
                    ->sortable()
                    ->description(fn (PromoPopup $record): ?string => $record->link_url ? 'Link: ' . $record->link_url : null),
                TextColumn::make('display_frequency')
                    ->label('Frekuensi')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        PromoPopup::FREQUENCY_ONCE_EVER => 'Sekali/Pengunjung',
                        PromoPopup::FREQUENCY_ONCE_PER_SESSION => 'Sekali/Sesi',
                        PromoPopup::FREQUENCY_ONCE_PER_DAY => 'Sekali/Hari',
                        default => $state,
                    }),
                IconColumn::make('only_on_homepage')
                    ->label('Hanya Beranda')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                ToggleColumn::make('is_active')
                    ->label('Aktif')
                    ->sortable(),
                TextColumn::make('sort_order')
                    ->label('Prioritas')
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
            'index' => Pages\ListPromoPopups::route('/'),
            'create' => Pages\CreatePromoPopup::route('/create'),
            'edit' => Pages\EditPromoPopup::route('/{record}/edit'),
        ];
    }
}
