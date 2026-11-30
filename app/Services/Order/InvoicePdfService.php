<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfWrapper;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class InvoicePdfService
{
    public function generate(Order $order): DomPdfWrapper
    {
        $order->loadMissing(['items.warranty', 'user', 'shipment']);

        $qrCodes = [];
        foreach ($order->items as $item) {
            if (blank($item->serial_number)) {
                continue;
            }

            $url = url('/cek-garansi?sn='.urlencode($item->serial_number));
            $options = new QROptions([
                'outputType' => QRCode::OUTPUT_MARKUP_SVG,
                'eccLevel' => QRCode::ECC_M,
                'scale' => 3,
            ]);

            $qrCodes[$item->id] = (new QRCode($options))->render($url);
        }

        $store = [
            'name' => Setting::getValue('store_name', 'Andixi Laptop'),
            'address' => Setting::getValue('store_address', ''),
            'phone' => Setting::getValue('store_phone', ''),
            'email' => Setting::getValue('store_email', ''),
        ];

        return Pdf::loadView('pdf.invoice', [
            'order' => $order,
            'qrCodes' => $qrCodes,
            'store' => $store,
        ])->setPaper('a4', 'portrait');
    }
}
