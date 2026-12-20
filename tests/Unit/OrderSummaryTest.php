<?php

namespace Tests\Unit;

use App\Enums\ItemStatus;
use App\Models\OrderItem;
use App\Orders\OrderSummary;
use PHPUnit\Framework\TestCase;

final class OrderSummaryTest extends TestCase
{
    private function matched(int $quantity, int $priceKopecks): OrderItem
    {
        return new OrderItem([
            'status' => ItemStatus::Matched,
            'quantity' => $quantity,
            'unit_price_kopecks' => $priceKopecks,
        ]);
    }

    private function pending(int $quantity): OrderItem
    {
        return new OrderItem([
            'status' => ItemStatus::Pending,
            'quantity' => $quantity,
            'unit_price_kopecks' => null,
        ]);
    }

    public function test_pending_items_are_not_counted_as_free(): void
    {
        $summary = OrderSummary::of([$this->matched(8, 203800), $this->pending(4)]);

        $this->assertSame(2, $summary->totalCount);
        $this->assertSame(1, $summary->pricedCount);
        $this->assertSame(1, $summary->pendingCount());
        $this->assertSame(1630400, $summary->pricedTotalKopecks);
        $this->assertFalse($summary->isFinal());
    }

    public function test_total_is_final_when_every_item_is_priced(): void
    {
        $summary = OrderSummary::of([$this->matched(8, 203800), $this->matched(4, 235000)]);

        $this->assertSame(2570400, $summary->pricedTotalKopecks);
        $this->assertTrue($summary->isFinal());
    }

    public function test_empty_order_has_no_final_total(): void
    {
        $this->assertFalse(OrderSummary::of([])->isFinal());
    }

    public function test_matched_item_without_price_is_not_priced(): void
    {
        $item = new OrderItem(['status' => ItemStatus::Matched, 'quantity' => 1, 'unit_price_kopecks' => null]);

        $this->assertFalse($item->isPriced());
        $this->assertNull($item->lineTotalKopecks());
    }
}
