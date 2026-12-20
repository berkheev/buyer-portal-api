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
            'сумма счетов не совпадает с итогом по позициям',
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

    public function test_early_payment_is_counted_and_only_the_rest_is_invoiced(): void
    {
        $order = $this->demoOrder();
        // Покупатель оплатил счёт на 9 подобранных позиций, не дожидаясь десятой.
        $order->invoice->update(['paid_at' => now()]);

        $order->items()->where('position', 10)->firstOrFail()->update([
            'status' => ItemStatus::Matched,
            'supplier_name' => 'Тройник ПВХ для наружной канализации DN160/110, 45°',
            'unit_price_kopecks' => 235000,
        ]);

        // Оплаченного счёта на итог не хватает: нужен счёт на остаток.
        $this->assertSame(
            'сумма счетов не совпадает с итогом по позициям',
            $this->workflow()->blockingReason($order->fresh(), OrderStage::OfferReady),
        );

        $rest = $order->invoices()->create([
            'number' => 'DEMO-853933-3',
            'amount_kopecks' => 940000,
            'positions_count' => 1,
            'is_training' => true,
            'issued_at' => now()->addMinute(),
        ]);

        $this->workflow()->transition($order->fresh(), OrderStage::OfferReady);

        // Платить второй раз за 9 позиций не просим: ждём оплату только остатка.
        $this->getJson($this->orderUrl())
            ->assertJsonPath('data.stage', 'offer_ready')
            ->assertJsonPath('data.paymentStatus', 'unpaid')
            ->assertJsonPath('data.invoice.amountKopecks', 940000)
            ->assertJsonPath('data.buyerAction.required', true);

        $rest->update(['paid_at' => now()]);
        $this->workflow()->transition($order->fresh(), OrderStage::Preparing);

        $this->assertSame(OrderStage::Preparing, $order->fresh()->stage);
    }

    public function test_unpaid_old_invoice_is_replaced_not_added(): void
    {
        $order = $this->demoOrder();
        $this->finishMatching($order);

        // Счёт на 9 позиций не оплачен — его заменяет счёт на всю сумму, а не дополняет.
        $this->assertNull($this->workflow()->blockingReason($order->fresh(), OrderStage::OfferReady));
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
