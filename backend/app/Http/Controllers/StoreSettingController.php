<?php

namespace App\Http\Controllers;

use App\Http\Requests\Setting\UpdateStoreSettingRequest;
use App\Models\StoreSetting;
use App\Support\BranchContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StoreSettingController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $settings = StoreSetting::current();
        $user = $request->user('sanctum');
        $branch = BranchContext::resolveWriteBranch($request, $user, requireActive: false);

        $payload = $settings->toArray();
        if (! $branch->is_default) {
            $payload['branch_address'] = $branch->address;
            $payload['contact_phone'] = $branch->contact_phone;
            $payload['tin'] = $branch->tin;
            $payload['vat_enabled'] = (bool) $branch->vat_enabled;
            $payload['service_charge_rate'] = round((float) $branch->service_charge_rate, 2);
            $payload['receipt_footer'] = $branch->receipt_footer ?? $settings->receipt_footer;
        }
        $payload['active_branch'] = [
            'id' => $branch->id,
            'name' => $branch->name,
            'code' => $branch->code,
            'is_default' => (bool) $branch->is_default,
            'is_active' => (bool) $branch->is_active,
        ];

        return response()->json($payload);
    }

    public function update(UpdateStoreSettingRequest $request): JsonResponse
    {
        $settings = StoreSetting::current();
        $data = $request->validated();
        $branch = BranchContext::resolveWriteBranch($request, $request->user(), requireActive: false);

        $branchAddress = isset($data['branch_address']) && trim((string) $data['branch_address']) !== ''
            ? trim((string) $data['branch_address'])
            : null;
        $contactPhone = isset($data['contact_phone']) && trim((string) $data['contact_phone']) !== ''
            ? trim((string) $data['contact_phone'])
            : null;
        $tin = isset($data['tin']) && trim((string) $data['tin']) !== ''
            ? trim((string) $data['tin'])
            : null;
        $receiptFooter = trim((string) $data['receipt_footer']);
        $vatEnabled = (bool) $data['vat_enabled'];
        $serviceChargeRate = round((float) $data['service_charge_rate'], 2);

        $brandUpdates = [
            'restaurant_name' => trim((string) $data['restaurant_name']),
            'tagline' => isset($data['tagline']) && trim((string) $data['tagline']) !== ''
                ? trim((string) $data['tagline'])
                : null,
            'receipt_print_mode' => $data['receipt_print_mode'] ?? $settings->receipt_print_mode ?? StoreSetting::PRINT_MODE_BROWSER,
            'auto_print_receipt' => array_key_exists('auto_print_receipt', $data)
                ? (bool) $data['auto_print_receipt']
                : (bool) $settings->auto_print_receipt,
        ];

        if ($branch->is_default) {
            $brandUpdates['branch_address'] = $branchAddress;
            $brandUpdates['contact_phone'] = $contactPhone;
            $brandUpdates['tin'] = $tin;
            $brandUpdates['receipt_footer'] = $receiptFooter;
            $brandUpdates['vat_enabled'] = $vatEnabled;
            $brandUpdates['service_charge_rate'] = $serviceChargeRate;
        }

        $settings->update($brandUpdates);

        $branch->update([
            'address' => $branchAddress,
            'contact_phone' => $contactPhone,
            'tin' => $tin,
            'vat_enabled' => $vatEnabled,
            'service_charge_rate' => $serviceChargeRate,
            'receipt_footer' => $receiptFooter,
        ]);

        return $this->show($request);
    }
}
