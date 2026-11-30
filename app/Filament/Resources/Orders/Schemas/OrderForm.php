<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Ringkasan Pesanan')
                    ->columns(2)
                    ->schema([
                        TextInput::make('order_number')
                            ->label('Nomor Pesanan')
                            ->disabled()
                            ->required(),
                        Select::make('status')
                            ->label('Status Pesanan')
                            ->options(OrderStatus::class)
                            ->disabled()
                            ->required(),
                        Select::make('user_id')
                            ->label('Akun Pelanggan')
                            ->relationship('user', 'name')
                            ->disabled(),
                        TextInput::make('fulfillment_type')
                            ->label('Metode Pemenuhan')
                            ->disabled(),
                        TextInput::make('guest_name')
                            ->label('Nama Pemesan')
                            ->disabled(),
                        TextInput::make('guest_email')
                            ->label('Email')
                            ->disabled(),
                        TextInput::make('guest_phone')
                            ->label('Telepon / WhatsApp')
                            ->disabled(),
                        TextInput::make('voucher_code')
                            ->label('Kode Voucher')
                            ->disabled(),
                    ]),

                Section::make('Rincian Biaya & Pengiriman')
                    ->columns(3)
                    ->schema([
                        TextInput::make('shipping_courier')->label('Kurir')->disabled(),
                        TextInput::make('shipping_service')->label('Layanan')->disabled(),
                        TextInput::make('shipping_etd')->label('Estimasi')->disabled(),
                        TextInput::make('total_weight_grams')->label('Berat Total (g)')->numeric()->disabled(),
                        TextInput::make('subtotal_amount')->label('Subtotal')->numeric()->prefix('Rp')->disabled(),
                        TextInput::make('discount_amount')->label('Diskon')->numeric()->prefix('Rp')->disabled(),
                        TextInput::make('shipping_amount')->label('Ongkir')->numeric()->prefix('Rp')->disabled(),
                        TextInput::make('shipping_subsidy_amount')->label('Subsidi Ongkir')->numeric()->prefix('Rp')->disabled(),
                        TextInput::make('insurance_amount')->label('Asuransi')->numeric()->prefix('Rp')->disabled(),
                        TextInput::make('packing_amount')->label('Packing')->numeric()->prefix('Rp')->disabled(),
                        TextInput::make('payment_fee_amount')->label('Biaya Gateway')->numeric()->prefix('Rp')->disabled(),
                        TextInput::make('grand_total')->label('Total Bayar')->numeric()->prefix('Rp')->disabled(),
                        KeyValue::make('shipping_address_snapshot')
                            ->label('Snapshot Alamat Pengiriman')
                            ->disabled()
                            ->columnSpanFull(),
                    ]),

                Section::make('Catatan & Waktu')
                    ->columns(2)
                    ->schema([
                        Textarea::make('notes')
                            ->label('Catatan Pembeli')
                            ->disabled()
                            ->rows(2),
                        Textarea::make('admin_notes')
                            ->label('Catatan Internal Admin')
                            ->rows(2),
                        DateTimePicker::make('payment_expires_at')->label('Batas Bayar')->disabled(),
                        DateTimePicker::make('paid_at')->label('Waktu Dibayar')->disabled(),
                        DateTimePicker::make('shipped_at')->label('Waktu Dikirim')->disabled(),
                        DateTimePicker::make('completed_at')->label('Waktu Selesai')->disabled(),
                    ]),
            ]);
    }
}
