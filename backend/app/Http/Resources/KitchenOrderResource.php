<?php

namespace App\Http\Resources;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Table;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Privacy-filtered order representation for Kitchen Display System (KDS) clients.
 * Strips all financial figures, payment details, and staff PII while retaining
 * ticket identity, table/takeout target, timing, and dish/note instructions.
 *
 * @mixin Order
 */
class KitchenOrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Table|null $diningTable */
        $diningTable = $this->relationLoaded('table') ? $this->getRelation('table') : null;

        return [
            'id' => $this->id,
            'order_ref' => $this->order_ref,
            'order_type' => $this->order_type ?? Order::TYPE_DINE_IN,
            'table_id' => $this->table_id,
            'table_number' => $this->table_number,
            'customer_name' => $this->customer_name,
            'status' => $this->status,
            'payment_status' => $this->payment_status,
            'paid_at' => $this->paid_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'table' => $diningTable ? [
                'id' => $diningTable->id,
                'table_number' => $diningTable->table_number,
                'capacity' => $diningTable->capacity,
                'status' => $diningTable->status,
            ] : null,
            'items' => $this->relationLoaded('items')
                ? $this->items->map(function (OrderItem $item): array {
                    $menuItem = $item->relationLoaded('menuItem') ? $item->menuItem : null;

                    return [
                        'id' => $item->id,
                        'order_id' => $item->order_id,
                        'menu_item_id' => $item->menu_item_id,
                        'name' => $item->name,
                        'quantity' => $item->quantity,
                        'notes' => $item->notes,
                        'image' => $item->image,
                        'artwork' => $item->artwork,
                        'menu_item' => $menuItem ? [
                            'id' => $menuItem->id,
                            'category_id' => $menuItem->category_id,
                            'name' => $menuItem->name,
                            'image' => $menuItem->image,
                            'artwork' => $menuItem->artwork,
                            'category' => $menuItem->relationLoaded('category') && $menuItem->category ? [
                                'id' => $menuItem->category->id,
                                'name' => $menuItem->category->name,
                                'slug' => $menuItem->category->slug,
                            ] : null,
                        ] : null,
                    ];
                })->values()->all()
                : [],
        ];
    }
}
