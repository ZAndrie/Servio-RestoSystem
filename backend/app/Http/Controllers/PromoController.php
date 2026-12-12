<?php

namespace App\Http\Controllers;

use App\Http\Requests\Promo\StorePromoRequest;
use App\Http\Requests\Promo\UpdatePromoRequest;
use App\Models\Promo;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PromoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Promo::query();

        if (! $request->user()?->hasRole(User::ROLE_ADMIN)) {
            $query->where('is_active', true);
        }

        $promos = $query
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return response()->json($promos);
    }

    public function store(StorePromoRequest $request): JsonResponse
    {
        $data = $request->validated();

        $promo = Promo::query()->create([
            'name' => trim((string) $data['name']),
            'discount_type' => $data['discount_type'],
            'value' => round((float) $data['value'], 2),
            'min_order_amount' => round((float) ($data['min_order_amount'] ?? 0), 2),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        return response()->json($promo, Response::HTTP_CREATED);
    }

    public function update(UpdatePromoRequest $request, Promo $promo): JsonResponse
    {
        $data = $request->validated();
        $updates = [];

        if (array_key_exists('name', $data)) {
            $updates['name'] = trim((string) $data['name']);
        }
        if (array_key_exists('discount_type', $data)) {
            $updates['discount_type'] = $data['discount_type'];
        }
        if (array_key_exists('value', $data)) {
            $updates['value'] = round((float) $data['value'], 2);
        }
        if (array_key_exists('min_order_amount', $data)) {
            $updates['min_order_amount'] = round((float) ($data['min_order_amount'] ?? 0), 2);
        }
        if (array_key_exists('is_active', $data)) {
            $updates['is_active'] = (bool) $data['is_active'];
        }

        $promo->update($updates);

        return response()->json($promo->fresh());
    }

    public function toggleActive(Promo $promo): JsonResponse
    {
        $promo->is_active = ! $promo->is_active;
        $promo->save();

        return response()->json($promo->fresh());
    }

    public function destroy(Promo $promo): JsonResponse
    {
        $promo->delete();

        return response()->json([
            'message' => 'Promo removed.',
        ]);
    }
}
