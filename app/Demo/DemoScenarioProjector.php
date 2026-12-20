<?php

namespace App\Demo;

use App\Enums\ItemStatus;
use App\Enums\OrderStage;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Orders\OrderSummary;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use LogicException;

/**
 * Строит «срез» заявки для демо-сценария.
 *
 * Работает только в памяти: модели клонируются, в базу ничего не пишется,
 * поэтому сценарии не мешают друг другу и не портят исходные данные.
 */
final class DemoScenarioProjector
{
    /** Сколько первых позиций считаем подобранными в начале подбора. */
    private const STARTED_MATCHED_COUNT = 4;

    /**
     * Предложения для позиций, которые в исходных данных ещё в подборе.
     * Вымышленные: нужны только чтобы показать заявку после полного подбора.
     */
    private const DEMO_OFFERS = [
        10 => [
            'supplier_name' => 'Тройник ПВХ для наружной канализации DN160/110, 45°',
            'supplier_sku' => 'DEMO-010',
            'unit_price_kopecks' => 235000,
            'shipping_eta' => '5-7 рабочих дней после оплаты',
        ],
    ];

    public function apply(Order $order, ?DemoScenario $scenario): Order
    {
        return $scenario === null ? $order : $this->project($order, $scenario);
    }

    public function project(Order $source, DemoScenario $scenario): Order
    {
        $source->loadForBuyer();

        /** @var Collection<int, OrderItem> $items */
        $items = $source->items->map(fn (OrderItem $item): OrderItem => clone $item);
        $invoice = $source->invoice ? clone $source->invoice : null;

        switch ($scenario) {
            case DemoScenario::Received:
                $stage = OrderStage::Received;
                $items = $this->keepMatchedUpTo($items, 0);
                $invoice = null;
                break;

            case DemoScenario::MatchingStarted:
                $stage = OrderStage::Matching;
                $items = $this->keepMatchedUpTo($items, self::STARTED_MATCHED_COUNT);
                $invoice = null;
                break;

            case DemoScenario::MatchingPartial:
                $stage = OrderStage::Matching;
                break;

            default:
                $stage = match ($scenario) {
                    DemoScenario::OfferReady => OrderStage::OfferReady,
                    DemoScenario::Paid => OrderStage::Preparing,
                    DemoScenario::Shipped => OrderStage::Shipped,
                    DemoScenario::Completed => OrderStage::Completed,
                };
                $items = $this->matchAll($items);
                $invoice = $this->reissueInvoice($source, $items, paid: $scenario !== DemoScenario::OfferReady);
        }

        $order = clone $source;
        $order->stage = $stage;
        $order->setRelation('items', EloquentCollection::make($items->all()));
        $order->setRelation('invoice', $invoice);

        return $order;
    }

    /**
     * Оставляет подобранными только первые $count позиций, остальные возвращает в подбор.
     *
     * @param  Collection<int, OrderItem>  $items
     * @return Collection<int, OrderItem>
     */
    private function keepMatchedUpTo(Collection $items, int $count): Collection
    {
        return $items->map(function (OrderItem $item) use ($count): OrderItem {
            if ($item->position > $count) {
                $item->fill([
                    'status' => ItemStatus::Pending,
                    'supplier_name' => null,
                    'supplier_sku' => null,
                    'unit_price_kopecks' => null,
                    'shipping_eta' => null,
                ]);
            }

            return $item;
        });
    }

    /**
     * @param  Collection<int, OrderItem>  $items
     * @return Collection<int, OrderItem>
     */
    private function matchAll(Collection $items): Collection
    {
        return $items->map(function (OrderItem $item): OrderItem {
            if ($item->status === ItemStatus::Matched) {
                return $item;
            }

            $offer = self::DEMO_OFFERS[$item->position]
                ?? throw new LogicException("Нет демо-предложения для позиции {$item->position}");

            return $item->fill(['status' => ItemStatus::Matched] + $offer);
        });
    }

    /**
     * После полного подбора неоплаченный счёт перевыставляется на всю сумму.
     *
     * @param  Collection<int, OrderItem>  $items
     */
    private function reissueInvoice(Order $source, Collection $items, bool $paid): Invoice
    {
        $summary = OrderSummary::of($items);
        $previous = $source->invoice;
        $issuedAt = $previous?->issued_at ?? $source->created_at ?? now();

        return new Invoice([
            'number' => ($previous?->number ?? 'DEMO-'.$source->number).'-2',
            'amount_kopecks' => $summary->pricedTotalKopecks,
            'positions_count' => $summary->pricedCount,
            // Готового PDF нет — сформируем из данных заявки.
            'file_path' => null,
            'is_training' => true,
            'note' => $previous?->note ?? 'Учебный счёт. Не для реальных платежей.',
            'issued_at' => $issuedAt,
            'paid_at' => $paid ? $issuedAt->copy()->addDay() : null,
        ]);
    }
}
