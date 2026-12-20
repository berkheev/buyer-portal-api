<?php

namespace Tests\Feature;

use App\Enums\ItemStatus;
use App\Enums\OrderStage;
use App\Models\Invoice;
use App\Models\Order;
use App\Orders\InvalidStageTransition;
use App\Orders\OrderWorkflow;

final class OrderWorkflowTest extends DemoOrderTestCase
{
    private function workflow(): OrderWorkflow
    {
        return app(OrderWorkflow::class);
    }

    /** Менеджер подобрал последнюю позицию и перевыставил счёт на всю сумму. */
    private function finishMatching(Order $order): Invoice
    {
        $order->items()->where('position', 10)->firstOrFail()->update([
            'status' => ItemStatus::Matched,
            'supplier_name' => 'Тройник ПВХ для наружной канализации DN160/110, 45°',
            'supplier_sku' => 'DEMO-010',
            'unit_price_kopecks' => 235000,
            'shipping_eta' => '5-7 рабочих дней после оплаты',
        ]);

        return $order->invoices()->create([
            'number' => 'DEMO-853933-2',
            'amount_kopecks' => 14118600,
            'positions_count' => 10,
            'is_training' => true,
            'issued_at' => now()->addMinute(),
        ]);
    }

    public function test_offer_is_not_ready_while_items_are_pending(): void
    {
        $order = $this->demoOrder();

        $this->assertSame('в подборе ещё позиций: 1', $this->workflow()->blockingReason($order, OrderStage::OfferReady));

        $this->expectException(InvalidStageTransition::class);
        $this->workflow()->transition($order, OrderStage::OfferReady);
    }

    public function test_offer_needs_invoice_for_full_amount(): void
    {
        $order = $this->demoOrder();
        $order->items()->where('position', 10)->firstOrFail()->update([
            'status' => ItemStatus::Matched,
            'supplier_name' => 'Тройник',
            'unit_price_kopecks' => 235000,
        ]);

        // Старый счёт на 9 позиций не годится для полного предложения.
        $this->assertSame(
            'сумма счёта не совпадает с итогом по позициям',
            $this->workflow()->blockingReason($order->fresh(), OrderStage::OfferReady),
        );
    }

    public function test_shipping_preparation_starts_only_after_payment(): void
    {
        $order = $this->demoOrder();
        $invoice = $this->finishMatching($order);

        $this->workflow()->transition($order->fresh(), OrderStage::OfferReady);

        $this->assertSame(
            'отгрузку готовим только после оплаты',
            $this->workflow()->blockingReason($order->fresh(), OrderStage::Preparing),
        );

        $invoice->update(['paid_at' => now()]);
        $this->workflow()->transition($order->fresh(), OrderStage::Preparing);

        $this->assertSame(OrderStage::Preparing, $order->fresh()->stage);
    }

    public function test_stages_cannot_be_skipped(): void
    {
        $this->assertSame(
            'такого перехода нет в схеме этапов',
            $this->workflow()->blockingReason($this->demoOrder(), OrderStage::Shipped),
        );
    }

    public function test_console_command_explains_why_transition_is_blocked(): void
    {
        $this->artisan('orders:transition', ['number' => '853933', 'stage' => 'offer_ready'])
            ->expectsOutputToContain('в подборе ещё позиций: 1')
            ->assertFailed();

        $this->artisan('orders:transition', ['number' => '853933', 'stage' => 'flying'])
            ->expectsOutputToContain('Неизвестный этап')
            ->assertFailed();
    }

    public function test_console_command_moves_order_forward(): void
    {
        $order = $this->demoOrder();
        $this->finishMatching($order);

        $this->artisan('orders:transition', ['number' => '853933', 'stage' => 'offer_ready'])
            ->expectsOutputToContain('matching → offer_ready')
            ->assertSuccessful();

        $this->assertSame(OrderStage::OfferReady, $order->fresh()->stage);
    }
}
