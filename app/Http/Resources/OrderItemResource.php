<?php

namespace App\Http\Resources;

use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin OrderItem
 *
 * @property OrderItem $resource
 */
final class OrderItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'position' => $this->position,
            'status' => $this->status->value,
            // Как позицию назвал покупатель.
            'clientName' => $this->client_name,
            'quantity' => $this->quantity,
            'unit' => $this->unit,
            // Что предложили. null, пока позиция в подборе: это «ещё нет цены», а не «бесплатно».
            'supplierName' => $this->supplier_name,
            'supplierSku' => $this->supplier_sku,
            'unitPriceKopecks' => $this->unit_price_kopecks,
            'lineTotalKopecks' => $this->resource->lineTotalKopecks(),
            'shippingEta' => $this->shipping_eta,
        ];
    }
}
