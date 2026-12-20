<?php

namespace App\Models;

use App\Enums\ItemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Строка заявки: что просил покупатель и что ему предложили.
 *
 * @property int $id
 * @property int $order_id
 * @property int $position
 * @property ItemStatus $status
 * @property string $client_name
 * @property int $quantity
 * @property string $unit
 * @property string|null $supplier_name
 * @property string|null $supplier_sku
 * @property int|null $unit_price_kopecks
 * @property string|null $shipping_eta
 */
class OrderItem extends Model
{
    protected $fillable = [
        'position',
        'status',
        'client_name',
        'quantity',
        'unit',
        'supplier_name',
        'supplier_sku',
        'unit_price_kopecks',
        'shipping_eta',
    ];

    protected function casts(): array
    {
        return [
            'status' => ItemStatus::class,
            'position' => 'integer',
            'quantity' => 'integer',
            'unit_price_kopecks' => 'integer',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** Позиция оценена: товар подобран и цена известна. Только такие строки идут в итог. */
    public function isPriced(): bool
    {
        return $this->status === ItemStatus::Matched && $this->unit_price_kopecks !== null;
    }

    /** Сумма по строке считается из цены и количества, а не хранится — меньше мест для расхождений. */
    public function lineTotalKopecks(): ?int
    {
        return $this->isPriced() ? $this->quantity * $this->unit_price_kopecks : null;
    }
}
