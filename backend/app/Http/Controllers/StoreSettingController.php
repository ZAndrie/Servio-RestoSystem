<?php

namespace App\Http\Controllers;

use App\Http\Requests\Setting\UpdateStoreSettingRequest;
use App\Models\StoreSetting;
use Illuminate\Http\JsonResponse;

class StoreSettingController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(StoreSetting::current());
    }

    public function update(UpdateStoreSettingRequest $request): JsonResponse
    {
        $settings = StoreSetting::current();
        $data = $request->validated();

        $settings->update([
            'restaurant_name' => trim((string) $data['restaurant_name']),
            'tagline' => isset($data['tagline']) && trim((string) $data['tagline']) !== ''
                ? trim((string) $data['tagline'])
                : null,
            'branch_address' => isset($data['branch_address']) && trim((string) $data['branch_address']) !== ''
                ? trim((string) $data['branch_address'])
                : null,
            'contact_phone' => isset($data['contact_phone']) && trim((string) $data['contact_phone']) !== ''
                ? trim((string) $data['contact_phone'])
                : null,
            'tin' => isset($data['tin']) && trim((string) $data['tin']) !== ''
                ? trim((string) $data['tin'])
                : null,
            'receipt_footer' => trim((string) $data['receipt_footer']),
            'vat_enabled' => (bool) $data['vat_enabled'],
            'service_charge_rate' => round((float) $data['service_charge_rate'], 2),
            'receipt_print_mode' => $data['receipt_print_mode'] ?? $settings->receipt_print_mode ?? StoreSetting::PRINT_MODE_BROWSER,
            'auto_print_receipt' => array_key_exists('auto_print_receipt', $data)
                ? (bool) $data['auto_print_receipt']
                : (bool) $settings->auto_print_receipt,
        ]);

        return response()->json($settings->fresh());
    }
}
