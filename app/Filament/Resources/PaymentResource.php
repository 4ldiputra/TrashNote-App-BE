<?php
// app/Filament/Resources/PaymentResource.php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentResource\Pages;
use App\Models\Payment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Filament\Resources\Pages\ViewRecord;



class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;
    protected static ?string $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $navigationLabel = 'Pembayaran';
    protected static ?string $navigationGroup = 'Transaksi';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->label('Warga')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->required(),
                Forms\Components\Select::make('billing_period_id')
                    ->label('Periode')
                    ->relationship('billingPeriod', 'id')
                    ->getOptionLabelFromRecordUsing(fn($record) => $record->period_name)
                    ->required(),
                Forms\Components\TextInput::make('amount')
                    ->label('Jumlah')
                    ->numeric()
                    ->prefix('Rp')
                    ->required(),
                Forms\Components\DatePicker::make('payment_date')
                    ->label('Tanggal Pembayaran'),
                Forms\Components\FileUpload::make('proof_image')
                    ->label('Bukti Pembayaran')
                    ->image()
                    ->disk('public')
                    ->directory('payment-proofs')
                    ->visibility('public')
                    ->imagePreviewHeight('250')
                    ->panelLayout('integrated')
                    ->enableDownload()
                    ->enableOpen()
                    ->disabled(fn($operation) => $operation === 'view'),


                Forms\Components\Select::make('status')
                    ->options([
                        'pending' => 'Menunggu Verifikasi',
                        'verified' => 'Terverifikasi',
                        'rejected' => 'Ditolak',
                    ])
                    ->required(),
                Forms\Components\Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Nama Warga')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.rt_rw')
                    ->label('RT/RW')
                    ->searchable(),
                Tables\Columns\TextColumn::make('billingPeriod.period_name')
                    ->label('Periode')
                    ->sortable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Jumlah')
                    ->money('IDR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('proof_image')
                    ->label('Bukti Pembayaran')
                    ->html()
                    ->formatStateUsing(function ($state) {
                        if (!$state) {
                            return '<span class="text-gray-400">Belum ada</span>';
                        }

                        $url = asset('storage/' . $state);

                        return <<<HTML
            <a href="{$url}" target="_blank" class="block">
                <img src="{$url}"
                     alt="Bukti Pembayaran"
                     class="h-12 w-12 rounded-lg object-cover border border-gray-300 hover:opacity-80 transition" />
            </a>
        HTML;
                    })
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('payment_date')
                    ->label('Tgl Bayar')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'verified',
                        'danger' => 'rejected',
                    ])
                    ->formatStateUsing(function ($state) {
                        return match ($state) {
                            'pending' => 'Menunggu',
                            'verified' => 'Terverifikasi',
                            'rejected' => 'Ditolak',
                        };
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Menunggu Verifikasi',
                        'verified' => 'Terverifikasi',
                        'rejected' => 'Ditolak',
                    ]),
                Tables\Filters\Filter::make('billing_period')
                    ->form([
                        Forms\Components\Select::make('billing_period_id')
                            ->label('Periode')
                            ->relationship('billingPeriod', 'id')
                            ->getOptionLabelFromRecordUsing(fn($record) => $record->period_name),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['billing_period_id'],
                                fn(Builder $query, $period): Builder => $query->where('billing_period_id', $period),
                            );
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('verify')
                    ->label('Verifikasi')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn(Payment $record): bool => $record->status === 'pending')
                    ->action(function (Payment $record) {
                        $record->update([
                            'status' => 'verified',
                            'verified_by' => request()->user()?->id,
                            'verified_at' => now(),
                        ]);
                    })
                    ->requiresConfirmation(),
                Tables\Actions\Action::make('reject')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn(Payment $record): bool => $record->status === 'pending')
                    ->form([
                        Forms\Components\Textarea::make('notes')
                            ->label('Alasan Penolakan')
                            ->required(),
                    ])
                    ->action(function (Payment $record, array $data) {
                        $record->update([
                            'status' => 'rejected',
                            'verified_by' => request()->user()?->id,
                            'verified_at' => now(),
                            'notes' => $data['notes'],
                        ]);
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPayments::route('/'),
            'create' => Pages\CreatePayment::route('/create'),
            'edit' => Pages\EditPayment::route('/{record}/edit'),
            // 'view' => Pages\ViewPayment::route('/{record}'),
        ];
    }
}
