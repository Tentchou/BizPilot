<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'category_id' => $this->category_id,
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ]),
            'name' => $this->name,
            'sku' => $this->sku,
            'description' => $this->description,
            'price' => $this->price,
            'discount_percentage' => $this->discount_percentage,
            'quantity_in_stock' => $this->quantity_in_stock,
            'low_stock_threshold' => $this->low_stock_threshold,
            'status' => $this->status,
            'image' => $this->image ? Storage::url($this->image) : null,
            'stock_movements' => $this->whenLoaded('stockMovements', fn () => $this->stockMovements->map(fn ($movement) => [
                'id' => $movement->id,
                'type' => $movement->type,
                'quantity' => $movement->quantity,
                'reason' => $movement->reason,
                'created_at' => $movement->created_at->toDateTimeString(),
            ])),
            'price_histories' => $this->whenLoaded('priceHistories', fn () => $this->priceHistories->map(fn ($history) => [
                'id' => $history->id,
                'price' => $history->price,
                'discount_percentage' => $history->discount_percentage,
                'created_at' => $history->created_at->toDateTimeString(),
            ])),
            'created_at' => $this->created_at->toDateTimeString(),
            'updated_at' => $this->updated_at->toDateTimeString(),
        ];
    }
}
