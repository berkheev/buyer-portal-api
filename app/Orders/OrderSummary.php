<?php

namespace App\Orders;

use App\Models\OrderItem;

/**
 * Итоги заявки, посчитанные по строкам.
 *
 * Итог складывается только из оценённых позиций. Пока хоть одна позиция в подборе,
 * итог предварительный: когда её оценят, сумма вырастет.
 */
final readonly class OrderSummary
{
    public function __construct(
        public int $totalCount,
        public int $pricedCount,
        public int $pricedTotalKopecks,
    ) {}

    /** @param iterable<OrderItem> $items */
    public static function of(iterable $items): self
    {
        $total = 0;
        $priced = 0;
        $sum = 0;

        foreach ($items as $item) {
            $total++;

            if ($item->isPriced()) {
                $priced++;
                $sum += $item->lineTotalKopecks();
            }
        }

        return new self($total, $priced, $sum);
    }

    public function pendingCount(): int
    {
        return $this->totalCount - $this->pricedCount;
    }

    /** Все позиции оценены — итог окончательный. */
    public function isFinal(): bool
    {
        return $this->totalCount > 0 && $this->pendingCount() === 0;
    }
}
