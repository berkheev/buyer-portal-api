<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Счёт на оплату по заявке.
 *
 * @property int $id
 * @property int $order_id
 * @property string $number
 * @property int $amount_kopecks
 * @property int $positions_count
 * @property string|null $file_path
 * @property bool $is_training
 * @property string|null $note
 * @property Carbon $issued_at
 * @property Carbon|null $paid_at
 */
class Invoice extends Model
{
    protected $fillable = [
        'number',
        'amount_kopecks',
        'positions_count',
        'file_path',
        'is_training',
        'note',
        'issued_at',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_kopecks' => 'integer',
            'positions_count' => 'integer',
            'is_training' => 'boolean',
            'issued_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function isPaid(): bool
    {
        return $this->paid_at !== null;
    }

    /** Имя файла при скачивании. */
    public function filename(): string
    {
        return 'invoice-'.$this->number.'.pdf';
    }
}
