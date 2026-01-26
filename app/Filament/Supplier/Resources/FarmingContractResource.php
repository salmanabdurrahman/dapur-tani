<?php

namespace App\Filament\Supplier\Resources;

use App\Enums\ContractStatus;
use App\Filament\Supplier\Resources\FarmingContractResource\Pages;
use App\Models\FarmingContract;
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

class FarmingContractResource extends Resource
{
    protected static ?string $model = FarmingContract::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationGroup = 'Manajemen Toko';
    protected static ?string $navigationLabel = 'Kontrak Farming';
    protected static ?string $pluralModelLabel = 'Kontrak Farming';
    protected static ?string $label = 'Kontrak';
    protected static ?string $pluralLabel = 'Kontrak';
    protected static ?int $navigationSort = 3;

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
                Infolists\Components\Section::make('Informasi Kontrak')
                    ->schema([
                        Infolists\Components\TextEntry::make('contract_number')
                            ->label('No. Kontrak'),
                        Infolists\Components\TextEntry::make('buyer.name')
                            ->label('Pembeli'),
                        Infolists\Components\TextEntry::make('product.name')
                            ->label('Produk'),
                        Infolists\Components\TextEntry::make('status')
                            ->badge()
                            ->color(fn($state): string => $state->color()),
                    ])->columns(4),

                Infolists\Components\Section::make('Detail Kontrak')
                    ->schema([
                        Infolists\Components\TextEntry::make('total_quantity')
                            ->label('Total Kuantitas')
                            ->formatStateUsing(fn($record) => number_format($record->total_quantity) . ' ' . $record->product->unit),
                        Infolists\Components\TextEntry::make('delivery_quantity')
                            ->label('Kuantitas per Pengiriman')
                            ->formatStateUsing(fn($record) => number_format($record->delivery_quantity) . ' ' . $record->product->unit),
                        Infolists\Components\TextEntry::make('delivery_frequency')
                            ->label('Frekuensi')
                            ->formatStateUsing(fn($record) => $record->getFrequencyLabel()),
                        Infolists\Components\TextEntry::make('agreed_price')
                            ->label('Harga Kontrak')
                            ->money('IDR'),
                        Infolists\Components\TextEntry::make('start_date')
                            ->label('Tanggal Mulai')
                            ->date(),
                        Infolists\Components\TextEntry::make('end_date')
                            ->label('Tanggal Selesai')
                            ->date(),
                    ])->columns(3),

                Infolists\Components\Section::make('Progress')
                    ->schema([
                        Infolists\Components\TextEntry::make('delivered_quantity')
                            ->label('Sudah Dikirim')
                            ->formatStateUsing(fn($record) => number_format($record->delivered_quantity) . ' / ' . number_format($record->total_quantity) . ' ' . $record->product->unit),
                        Infolists\Components\TextEntry::make('progress')
                            ->label('Progress')
                            ->state(fn($record) => $record->getProgressPercentage() . '%'),
                        Infolists\Components\TextEntry::make('deliveries_completed')
                            ->label('Pengiriman Selesai'),
                    ])->columns(3),

                Infolists\Components\Section::make('Catatan')
                    ->schema([
                        Infolists\Components\TextEntry::make('buyer_notes')
                            ->label('Catatan dari Pembeli')
                            ->placeholder('Tidak ada catatan'),
                        Infolists\Components\TextEntry::make('supplier_notes')
                            ->label('Catatan Anda')
                            ->placeholder('Tidak ada catatan'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('contract_number')
                    ->label('No. Kontrak')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('buyer.name')
                    ->label('Pembeli')
                    ->searchable(),
                Tables\Columns\TextColumn::make('product.name')
                    ->label('Produk')
                    ->searchable(),
                Tables\Columns\TextColumn::make('total_quantity')
                    ->label('Total Qty')
                    ->formatStateUsing(fn($record) => number_format($record->total_quantity) . ' ' . $record->product->unit),
                Tables\Columns\TextColumn::make('agreed_price')
                    ->label('Harga')
                    ->money('IDR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('progress')
                    ->label('Progress')
                    ->state(fn($record) => $record->getProgressPercentage() . '%'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn($state): string => $state->color())
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(collect(ContractStatus::cases())->mapWithKeys(fn($status) => [$status->value => $status->label()])),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('approve')
                        ->label('Setujui Kontrak')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Setujui Kontrak')
                        ->modalDescription('Apakah Anda yakin ingin menyetujui kontrak ini? Harga akan terkunci selama periode kontrak.')
                        ->form([
                            Forms\Components\Textarea::make('supplier_notes')
                                ->label('Catatan (Opsional)')
                                ->placeholder('Tambahkan catatan untuk pembeli...'),
                        ])
                        ->action(function (FarmingContract $record, array $data) {
                            $record->update([
                                'status' => ContractStatus::APPROVED,
                                'approved_at' => now(),
                                'supplier_notes' => $data['supplier_notes'] ?? null,
                            ]);
                        })
                        ->visible(fn(FarmingContract $record): bool => $record->status === ContractStatus::PENDING_APPROVAL),

                    Tables\Actions\Action::make('reject')
                        ->label('Tolak Kontrak')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Tolak Kontrak')
                        ->modalDescription('Apakah Anda yakin ingin menolak kontrak ini?')
                        ->form([
                            Forms\Components\Textarea::make('supplier_notes')
                                ->label('Alasan Penolakan')
                                ->required()
                                ->placeholder('Jelaskan alasan penolakan...'),
                        ])
                        ->action(function (FarmingContract $record, array $data) {
                            $record->update([
                                'status' => ContractStatus::REJECTED,
                                'rejected_at' => now(),
                                'supplier_notes' => $data['supplier_notes'],
                            ]);
                        })
                        ->visible(fn(FarmingContract $record): bool => $record->status === ContractStatus::PENDING_APPROVAL),

                    Tables\Actions\Action::make('activate')
                        ->label('Aktifkan Kontrak')
                        ->icon('heroicon-o-play')
                        ->color('primary')
                        ->requiresConfirmation()
                        ->action(fn(FarmingContract $record) => $record->update(['status' => ContractStatus::ACTIVE]))
                        ->visible(fn(FarmingContract $record): bool => $record->status === ContractStatus::APPROVED),

                    Tables\Actions\Action::make('record_delivery')
                        ->label('Catat Pengiriman')
                        ->icon('heroicon-o-truck')
                        ->color('info')
                        ->form([
                            Forms\Components\TextInput::make('quantity')
                                ->label('Kuantitas Dikirim')
                                ->numeric()
                                ->required()
                                ->default(fn($record) => $record->delivery_quantity)
                                ->helperText(fn($record) => 'Sisa: ' . number_format($record->getRemainingQuantity()) . ' ' . $record->product->unit),
                        ])
                        ->action(function (FarmingContract $record, array $data) {
                            $newDelivered = $record->delivered_quantity + $data['quantity'];
                            $record->update([
                                'delivered_quantity' => $newDelivered,
                                'deliveries_completed' => $record->deliveries_completed + 1,
                                'status' => $newDelivered >= $record->total_quantity
                                    ? ContractStatus::COMPLETED
                                    : ContractStatus::DELIVERING,
                            ]);
                        })
                        ->visible(fn(FarmingContract $record): bool => $record->canRecordDelivery()),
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
            'index' => Pages\ListFarmingContracts::route('/'),
            'view' => Pages\ViewFarmingContract::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('supplier_id', Auth::id());
    }
}
