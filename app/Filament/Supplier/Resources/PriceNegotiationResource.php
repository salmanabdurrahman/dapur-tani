<?php

namespace App\Filament\Supplier\Resources;

use App\Enums\NegotiationStatus;
use App\Filament\Supplier\Resources\PriceNegotiationResource\Pages;
use App\Models\PriceNegotiation;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class PriceNegotiationResource extends Resource
{
    protected static ?string $model = PriceNegotiation::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static ?string $navigationGroup = 'Manajemen Toko';
    protected static ?string $navigationLabel = 'Negosiasi Harga';
    protected static ?string $pluralModelLabel = 'Negosiasi Harga';
    protected static ?string $label = 'Negosiasi';
    protected static ?string $pluralLabel = 'Negosiasi';
    protected static ?int $navigationSort = 5;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Informasi Pembeli')
                    ->schema([
                        Infolists\Components\TextEntry::make('buyer.name')
                            ->label('Nama Pembeli'),
                        Infolists\Components\TextEntry::make('buyer.email')
                            ->label('Email'),
                        Infolists\Components\TextEntry::make('status')
                            ->badge()
                            ->color(fn($state): string => $state->color()),
                    ])->columns(3),

                Infolists\Components\Section::make('Produk & Permintaan')
                    ->schema([
                        Infolists\Components\TextEntry::make('product.name')
                            ->label('Produk'),
                        Infolists\Components\TextEntry::make('original_price')
                            ->label('Harga Normal')
                            ->money('IDR'),
                        Infolists\Components\TextEntry::make('requested_quantity')
                            ->label('Qty Diminta')
                            ->formatStateUsing(fn($record) => number_format($record->requested_quantity) . ' ' . $record->product->unit),
                        Infolists\Components\TextEntry::make('requested_price')
                            ->label('Harga Diminta')
                            ->money('IDR'),
                        Infolists\Components\TextEntry::make('buyer_notes')
                            ->label('Catatan Pembeli')
                            ->columnSpanFull()
                            ->placeholder('Tidak ada catatan'),
                    ])->columns(4),

                Infolists\Components\Section::make('Penawaran Anda')
                    ->schema([
                        Infolists\Components\TextEntry::make('counter_price')
                            ->label('Harga Penawaran')
                            ->money('IDR')
                            ->placeholder('-'),
                        Infolists\Components\TextEntry::make('counter_min_quantity')
                            ->label('Min. Quantity')
                            ->formatStateUsing(fn($record) => $record->counter_min_quantity ? number_format($record->counter_min_quantity) . ' ' . $record->product->unit : '-'),
                        Infolists\Components\TextEntry::make('supplier_notes')
                            ->label('Catatan Anda')
                            ->columnSpanFull()
                            ->placeholder('Tidak ada catatan'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('buyer.name')
                    ->label('Pembeli')
                    ->searchable(),
                Tables\Columns\TextColumn::make('product.name')
                    ->label('Produk')
                    ->searchable()
                    ->limit(30),
                Tables\Columns\TextColumn::make('requested_quantity')
                    ->label('Qty')
                    ->formatStateUsing(fn($record) => number_format($record->requested_quantity)),
                Tables\Columns\TextColumn::make('original_price')
                    ->label('Harga Normal')
                    ->money('IDR'),
                Tables\Columns\TextColumn::make('requested_price')
                    ->label('Harga Diminta')
                    ->money('IDR'),
                Tables\Columns\TextColumn::make('discount')
                    ->label('Diskon')
                    ->state(fn($record) => round((($record->original_price - $record->requested_price) / $record->original_price) * 100, 1) . '%')
                    ->color('danger'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn($state): string => $state->color())
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(collect(NegotiationStatus::cases())->mapWithKeys(fn($status) => [$status->value => $status->label()])),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('approve')
                        ->label('Setujui Langsung')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Setujui Permintaan Harga')
                        ->modalDescription('Setujui harga yang diminta pembeli?')
                        ->form([
                            Forms\Components\TextInput::make('valid_days')
                                ->label('Berlaku (Hari)')
                                ->numeric()
                                ->default(30)
                                ->required(),
                            Forms\Components\Textarea::make('supplier_notes')
                                ->label('Catatan (Opsional)'),
                        ])
                        ->action(function (PriceNegotiation $record, array $data) {
                            $record->update([
                                'status' => NegotiationStatus::APPROVED,
                                'final_price' => $record->requested_price,
                                'min_quantity' => $record->requested_quantity,
                                'valid_until' => now()->addDays($data['valid_days']),
                                'supplier_notes' => $data['supplier_notes'] ?? null,
                            ]);
                        })
                        ->visible(fn(PriceNegotiation $record): bool => $record->status === NegotiationStatus::PENDING),

                    Tables\Actions\Action::make('counter')
                        ->label('Tawar Balik')
                        ->icon('heroicon-o-arrow-path')
                        ->color('info')
                        ->form([
                            Forms\Components\TextInput::make('counter_price')
                                ->label('Harga Penawaran Anda')
                                ->numeric()
                                ->required()
                                ->prefix('Rp')
                                ->helperText(fn($record) => 'Harga diminta: Rp ' . number_format($record->requested_price, 0, ',', '.')),
                            Forms\Components\TextInput::make('counter_min_quantity')
                                ->label('Min. Quantity')
                                ->numeric()
                                ->required()
                                ->default(fn($record) => $record->requested_quantity),
                            Forms\Components\Textarea::make('supplier_notes')
                                ->label('Catatan')
                                ->placeholder('Jelaskan penawaran Anda...'),
                        ])
                        ->action(function (PriceNegotiation $record, array $data) {
                            $record->update([
                                'status' => NegotiationStatus::COUNTERED,
                                'counter_price' => $data['counter_price'],
                                'counter_min_quantity' => $data['counter_min_quantity'],
                                'supplier_notes' => $data['supplier_notes'] ?? null,
                            ]);
                        })
                        ->visible(fn(PriceNegotiation $record): bool => $record->status === NegotiationStatus::PENDING),

                    Tables\Actions\Action::make('reject')
                        ->label('Tolak')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->form([
                            Forms\Components\Textarea::make('supplier_notes')
                                ->label('Alasan Penolakan')
                                ->required(),
                        ])
                        ->action(function (PriceNegotiation $record, array $data) {
                            $record->update([
                                'status' => NegotiationStatus::REJECTED,
                                'supplier_notes' => $data['supplier_notes'],
                            ]);
                        })
                        ->visible(fn(PriceNegotiation $record): bool => $record->status === NegotiationStatus::PENDING),
                ]),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPriceNegotiations::route('/'),
            'view' => Pages\ViewPriceNegotiation::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('supplier_id', Auth::id());
    }
}
