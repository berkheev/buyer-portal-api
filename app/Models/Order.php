<?php

namespace App\Models;

use App\Enums\OrderStage;
use App\Enums\PaymentStatus;
use App\Orders\OrderSummary;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Заявка покупателя.
 *
 * @property int $id
 * @property string $number
 * @property string $access_key
 * @property int $payer_id
 * @property OrderStage $stage
 * @property string $currency
 * @property-read Payer $payer
 * @property-read Collection<int, OrderItem> $items
 * @property-read Invoice|null $invoice
 */
class Order extends Model
{
    protected $fillable = [
        'number',
        'access_key',
        'payer_id',
        'stage',
        'currency',
    ];

    protected $hidden = [
        'access_key',
    ];

    protected function casts(): array
    {
        return [
            'stage' => OrderStage::class,
        ];
    }

    /**
     * В URL заявка открывается по ключу доступа, а не по номеру:
     * номера идут подряд и легко перебираются.
     */
    public function getRouteKeyName(): string
    {
        return 'access_key';
    }

    /** @return BelongsTo<Payer, $this> */
    public function payer(): BelongsTo
    {
        return $this->belongsTo(Payer::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('position');
    }

    /** @return HasMany<Invoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Актуальный счёт — последний выставленный.
     *
     * @return HasOne<Invoice, $this>
     */
    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class)->latestOfMany();
    }

    /** Всё, что нужно странице заявки, одним набором запросов. */
    public function loadForBuyer(): static
    {
        return $this->loadMissing(['payer', 'items', 'invoice']);
    }

    public function summary(): OrderSummary
    {
        return OrderSummary::of($this->items);
    }

    /** Статус оплаты выводится из счёта, а не хранится отдельно — так они не разъедутся. */
    public function paymentStatus(): PaymentStatus
    {
        $invoice = $this->invoice;

        return match (true) {
            $invoice === null => PaymentStatus::NotInvoiced,
            $invoice->isPaid() => PaymentStatus::Paid,
            default => PaymentStatus::Unpaid,
        };
    }
}
