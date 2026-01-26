<?php

namespace App\Filament\Supplier\Resources;

use App\Enums\CreditStatus;
use App\Enums\CreditTransactionType;
use App\Filament\Supplier\Resources\CreditLimitResource\Pages;
use App\Models\CreditLimit;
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

class CreditLimitResource extends Resource
{
    protected static ?string $model = CreditLimit::class;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';
    protected static ?string $navigationGroup = 'Manajemen Toko';
    protected static ?string $navigationLabel = 'Limit Kredit';
    protected static ?string $pluralModelLabel = 'Limit Kredit';
    protected static ?string $label = 'Limit Kredit';
    protected static ?string $pluralLabel = 'Limit Kredit';
    protected static ?int $navigationSort = 4;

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
                        Infolists\Components\TextEntry::make('buyer.profile.phone_number')
                            ->label('Telepon'),
                        Infolists\Components\TextEntry::make('status')
                            ->badge()
                            ->color(fn($state): string => $state->color()),
                    ])->columns(4),

                Infolists\Components\Section::make('Detail Kredit')
                    ->schema([
                        Infolists\Components\TextEntry::make('credit_limit')
                            ->label('Limit Kredit')
                            ->money('IDR'),
                        Infolists\Components\TextEntry::make('credit_used')
                            ->label('Terpakai')
                            ->money('IDR'),
                        Infolists\Components\TextEntry::make('available')
                            ->label('Tersedia')
                            ->state(fn($record) => $record->getAvailableCredit())
                            ->money('IDR'),
                        Infolists\Components\TextEntry::make('credit_term_days')
                            ->label('Jatuh Tempo')
                            ->suffix(' hari'),
                    ])->columns(4),

                Infolists\Components\Section::make('Catatan')
                    ->schema([
                        Infolists\Components\TextEntry::make('request_notes')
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
                Tables\Columns\TextColumn::make('buyer.name')
                    ->label('Pembeli')
                    ->searchable(),
                Tables\Columns\TextColumn::make('credit_limit')
                    ->label('Limit')
                    ->money('IDR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('credit_used')
                    ->label('Terpakai')
                    ->money('IDR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('available')
                    ->label('Tersedia')
                    ->state(fn($record) => $record->getAvailableCredit())
                    ->money('IDR'),
                Tables\Columns\TextColumn::make('usage')
                    ->label('Penggunaan')
                    ->state(fn($record) => $record->getUsagePercentage() . '%'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn($state): string => $state->color())
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tanggal Pengajuan')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(collect(CreditStatus::cases())->mapWithKeys(fn($status) => [$status->value => $status->label()])),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('approve')
                        ->label('Setujui Kredit')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Setujui Limit Kredit')
                        ->modalDescription('Apakah Anda yakin ingin menyetujui limit kredit ini?')
                        ->form([
                            Forms\Components\TextInput::make('credit_limit')
                                ->label('Limit yang Disetujui')
                                ->numeric()
                                ->required()
                                ->default(fn($record) => $record->credit_limit)
                                ->prefix('Rp'),
                            Forms\Components\TextInput::make('credit_term_days')
                                ->label('Jatuh Tempo (Hari)')
                                ->numeric()
                                ->required()
                                ->default(fn($record) => $record->credit_term_days)
                                ->suffix('hari'),
                            Forms\Components\Textarea::make('supplier_notes')
                                ->label('Catatan (Opsional)')
                                ->placeholder('Tambahkan catatan untuk pembeli...'),
                        ])
                        ->action(function (CreditLimit $record, array $data) {
                            $record->update([
                                'credit_limit' => $data['credit_limit'],
                                'credit_term_days' => $data['credit_term_days'],
                                'status' => CreditStatus::APPROVED,
                                'approved_at' => now(),
                                'supplier_notes' => $data['supplier_notes'] ?? null,
                            ]);
                        })
                        ->visible(fn(CreditLimit $record): bool => $record->status === CreditStatus::PENDING),

                    Tables\Actions\Action::make('reject')
                        ->label('Tolak Kredit')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Tolak Limit Kredit')
                        ->form([
                            Forms\Components\Textarea::make('supplier_notes')
                                ->label('Alasan Penolakan')
                                ->required()
                                ->placeholder('Jelaskan alasan penolakan...'),
                        ])
                        ->action(function (CreditLimit $record, array $data) {
                            $record->update([
                                'status' => CreditStatus::REJECTED,
                                'supplier_notes' => $data['supplier_notes'],
                            ]);
                        })
                        ->visible(fn(CreditLimit $record): bool => $record->status === CreditStatus::PENDING),

                    Tables\Actions\Action::make('suspend')
                        ->label('Tangguhkan')
                        ->icon('heroicon-o-pause')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->action(fn(CreditLimit $record) => $record->update(['status' => CreditStatus::SUSPENDED]))
                        ->visible(fn(CreditLimit $record): bool => $record->status === CreditStatus::APPROVED),

                    Tables\Actions\Action::make('reactivate')
                        ->label('Aktifkan Kembali')
                        ->icon('heroicon-o-play')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(fn(CreditLimit $record) => $record->update(['status' => CreditStatus::APPROVED]))
                        ->visible(fn(CreditLimit $record): bool => $record->status === CreditStatus::SUSPENDED),

                    Tables\Actions\Action::make('record_payment')
                        ->label('Catat Pembayaran')
                        ->icon('heroicon-o-banknotes')
                        ->color('info')
                        ->form([
                            Forms\Components\TextInput::make('amount')
                                ->label('Jumlah Pembayaran')
                                ->numeric()
                                ->required()
                                ->prefix('Rp')
                                ->helperText(fn($record) => 'Kredit terpakai: Rp ' . number_format($record->credit_used, 0, ',', '.')),
                            Forms\Components\Textarea::make('description')
                                ->label('Keterangan')
                                ->placeholder('Keterangan pembayaran...'),
                        ])
                        ->action(function (CreditLimit $record, array $data) {
                            $record->payCredit($data['amount'], $data['description'] ?? null);
                        })
                        ->visible(fn(CreditLimit $record): bool => $record->status === CreditStatus::APPROVED && $record->credit_used > 0),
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
            'index' => Pages\ListCreditLimits::route('/'),
            'view' => Pages\ViewCreditLimit::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('supplier_id', Auth::id());
    }
}
