<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\Order\InvoicePdfService;
use App\Services\Order\OrderFulfillmentService;
use App\Services\Payment\ManualPaymentService;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('latestPayment'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order_number')
                    ->label('No. Pesanan')
                    ->searchable()
                    ->copyable()
                    ->sortable(),
                TextColumn::make('guest_name')
                    ->label('Pelanggan')
                    ->getStateUsing(fn (Order $record): string => $record->guest_name ?? $record->user?->name ?? '-')
                    ->searchable(['guest_name', 'guest_email']),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('fulfillment_type')
                    ->label('Metode Pengiriman')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                TextColumn::make('shipping_courier')
                    ->label('Kurir')
                    ->formatStateUsing(fn (?string $state, Order $record): string => $state ? strtoupper($state).' '.$record->shipping_service : 'Ambil di Toko')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('grand_total')
                    ->label('Total')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('latestPayment.gateway')
                    ->label('Pembayaran')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'manual' => 'Transfer Manual',
                        'qrisly' => 'QRISLY',
                        'midtrans' => 'Midtrans',
                        default => $state ? ucfirst($state) : '-',
                    })
                    ->color(fn (?string $state): string => $state === 'manual' ? 'warning' : 'info'),
                TextColumn::make('manual_proof_status')
                    ->label('Bukti Bayar')
                    ->badge()
                    ->getStateUsing(function (Order $record): string {
                        $payment = $record->latestPayment;
                        if (! $payment || $payment->gateway !== 'manual') {
                            return '-';
                        }
                        if ($payment->status === PaymentStatus::Paid) {
                            return 'Terverifikasi';
                        }
                        if (filled($payment->rejection_reason)) {
                            return 'Ditolak';
                        }

                        return filled($payment->proof_path) ? 'Perlu Verifikasi' : 'Belum Unggah';
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Terverifikasi' => 'success',
                        'Perlu Verifikasi' => 'warning',
                        'Ditolak' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('paid_at')
                    ->label('Dibayar')
                    ->dateTime('d M Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status Pesanan')
                    ->options(OrderStatus::class),
                SelectFilter::make('fulfillment_type')
                    ->label('Metode Pemenuhan')
                    ->options([
                        'delivery' => 'Dikirim',
                        'pickup' => 'Ambil di Toko',
                    ]),
                TernaryFilter::make('paid_at')
                    ->label('Status Pembayaran')
                    ->nullable()
                    ->trueLabel('Sudah dibayar')
                    ->falseLabel('Belum dibayar')
                    ->placeholder('Semua'),
            ])
            ->filtersFormColumns(3)
            ->recordActions([
                Action::make('viewPaymentProof')
                    ->label('Lihat Bukti')
                    ->icon('heroicon-o-photo')
                    ->color('info')
                    ->visible(fn (Order $record): bool => $record->latestPayment?->gateway === 'manual'
                        && filled($record->latestPayment?->proof_path))
                    ->modalHeading(fn (Order $record): string => "Bukti Pembayaran - {$record->order_number}")
                    ->modalWidth('xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalContent(fn (Order $record): View => view('filament.orders.payment-proof-modal', [
                        'order' => $record,
                        'payment' => $record->latestPayment,
                    ])),

                Action::make('confirmManualPayment')
                    ->label('Konfirmasi Bayar')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Order $record): bool => $record->status === OrderStatus::WaitingPayment
                        && $record->latestPayment?->gateway === 'manual'
                        && $record->latestPayment?->status === PaymentStatus::Pending)
                    ->modalHeading(fn (Order $record): string => "Konfirmasi Pembayaran - {$record->order_number}")
                    ->modalWidth('xl')
                    ->modalSubmitActionLabel('Konfirmasi Lunas')
                    ->modalContent(fn (Order $record): View => view('filament.orders.payment-proof-modal', [
                        'order' => $record,
                        'payment' => $record->latestPayment,
                    ]))
                    ->action(function (Order $record, ManualPaymentService $manualPaymentService): void {
                        try {
                            $manualPaymentService->confirmPayment($record, Auth::user());
                            Notification::make()->title('Pembayaran manual dikonfirmasi & pesanan berstatus Dibayar')->success()->send();
                        } catch (DomainException $e) {
                            Notification::make()->title('Gagal mengonfirmasi pembayaran')->body($e->getMessage())->danger()->send();
                        }
                    }),

                Action::make('rejectManualPayment')
                    ->label('Tolak Bukti')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->visible(fn (Order $record): bool => $record->status === OrderStatus::WaitingPayment
                        && $record->latestPayment?->gateway === 'manual'
                        && $record->latestPayment?->status === PaymentStatus::Pending
                        && filled($record->latestPayment?->proof_path))
                    ->form([
                        Textarea::make('reason')
                            ->label('Alasan Penolakan')
                            ->placeholder('mis. Nominal tidak sesuai atau bukti transfer tidak terbaca')
                            ->required(),
                    ])
                    ->action(function (Order $record, array $data, ManualPaymentService $manualPaymentService): void {
                        try {
                            $manualPaymentService->rejectProof($record, (string) $data['reason'], Auth::user());
                            Notification::make()->title('Bukti pembayaran ditolak')->warning()->send();
                        } catch (DomainException $e) {
                            Notification::make()->title('Gagal menolak bukti')->body($e->getMessage())->danger()->send();
                        }
                    }),

                ActionGroup::make([
                    Action::make('markProcessing')
                        ->label('Proses')
                        ->icon('heroicon-o-cog-6-tooth')
                        ->color('info')
                        ->visible(fn (Order $record): bool => $record->status === OrderStatus::Paid)
                        ->requiresConfirmation()
                        ->action(function (Order $record): void {
                            $record->update(['status' => OrderStatus::Processing]);
                            $record->statusHistories()->create([
                                'actor_id' => Auth::id(),
                                'from_status' => OrderStatus::Paid,
                                'to_status' => OrderStatus::Processing,
                                'notes' => 'Pesanan mulai diproses gudang',
                                'created_at' => now(),
                            ]);

                            Notification::make()->title('Status diubah ke Diproses')->success()->send();
                        }),

                    Action::make('shipOrder')
                        ->label('Kirim')
                        ->icon('heroicon-o-truck')
                        ->color('primary')
                        ->visible(fn (Order $record): bool => in_array($record->status, [OrderStatus::Paid, OrderStatus::Processing], true))
                        ->form(fn (Order $record): array => [
                            TextInput::make('courier')
                                ->label('Kurir')
                                ->default($record->shipping_courier ?? 'pickup')
                                ->required(),
                            TextInput::make('service')
                                ->label('Layanan')
                                ->default($record->shipping_service ?? 'pickup')
                                ->required(),
                            TextInput::make('tracking_number')
                                ->label('Nomor Resi')
                                ->required($record->fulfillment_type === 'delivery'),
                        ])
                        ->action(function (Order $record, array $data, OrderFulfillmentService $fulfillmentService): void {
                            try {
                                $fulfillmentService->markAsShipped(
                                    order: $record,
                                    courier: (string) $data['courier'],
                                    service: (string) $data['service'],
                                    trackingNumber: (string) ($data['tracking_number'] ?? ''),
                                    actor: Auth::user(),
                                );

                                Notification::make()->title('Pesanan dikirim & garansi aktif')->success()->send();
                            } catch (DomainException $e) {
                                Notification::make()
                                    ->title('Gagal mengirim pesanan')
                                    ->body($e->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        }),

                    Action::make('completeOrder')
                        ->label('Selesai')
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->visible(fn (Order $record): bool => $record->status === OrderStatus::Shipped)
                        ->requiresConfirmation()
                        ->action(function (Order $record, OrderFulfillmentService $fulfillmentService): void {
                            $fulfillmentService->markAsCompleted($record, Auth::user());
                            Notification::make()->title('Pesanan selesai')->success()->send();
                        }),

                    Action::make('cancelOrder')
                        ->label('Batalkan')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->visible(fn (Order $record): bool => in_array($record->status, [OrderStatus::WaitingPayment, OrderStatus::Paid, OrderStatus::Processing], true))
                        ->form([
                            Textarea::make('reason')->label('Alasan Pembatalan')->required(),
                        ])
                        ->action(function (Order $record, array $data, OrderFulfillmentService $fulfillmentService): void {
                            $fulfillmentService->cancelOrder($record, (string) $data['reason'], Auth::user());
                            Notification::make()->title('Pesanan dibatalkan & stok dikembalikan')->success()->send();
                        }),

                    Action::make('downloadInvoice')
                        ->label('Invoice PDF')
                        ->icon('heroicon-o-document-arrow-down')
                        ->color('gray')
                        ->action(function (Order $record, InvoicePdfService $pdfService) {
                            $pdf = $pdfService->generate($record);

                            return response()->streamDownload(
                                fn () => print ($pdf->output()),
                                "invoice-{$record->order_number}.pdf",
                            );
                        }),

                    EditAction::make(),
                ]),
            ]);
    }
}
