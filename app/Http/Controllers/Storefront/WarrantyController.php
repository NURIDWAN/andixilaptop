<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\WarrantyCheckRequest;
use App\Services\Warranty\WarrantyLookupService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WarrantyController extends Controller
{
    public function show(Request $request): Response
    {
        return Inertia::render('Warranty/Check', [
            'prefillSerial' => (string) $request->query('sn', ''),
            'result' => null,
            'searched' => false,
            'turnstileSiteKey' => (string) config('services.turnstile.site_key'),
        ]);
    }

    public function check(WarrantyCheckRequest $request, WarrantyLookupService $lookupService): Response
    {
        $validated = $request->validated();
        $result = $lookupService->lookup(
            (string) $validated['serial_number'],
            (string) $validated['verification'],
        );

        return Inertia::render('Warranty/Check', [
            'prefillSerial' => (string) $validated['serial_number'],
            'result' => $result,
            'searched' => true,
            'turnstileSiteKey' => (string) config('services.turnstile.site_key'),
        ]);
    }
}
