<?php

namespace App\Orders;

use App\Enums\OrderStage;
use App\Enums\PaymentStatus;
use App\Models\Order;

/**
 * Переходы между этапами заявки и условия, без которых переход невозможен.
 *
 * Сами переходы делают сотрудники или интеграция с учётной системой.
 * Покупатель этапы не двигает — он только видит результат.
 */
final class OrderWorkflow
{
    public function transition(Order $order, OrderStage $to): void
    {
        $reason = $this->blockingReason($order, $to);

        if ($reason !== null) {
            throw new InvalidStageTransition($order->stage, $to, $reason);
        }

        $order->stage = $to;
        $order->save();
    }

    /** Почему переход невозможен, или null, если возможен. */
    public function blockingReason(Order $order, OrderStage $to): ?string
    {
        $order->loadForBuyer();

        if (! $order->stage->canTransitionTo($to)) {
            return 'такого перехода нет в схеме этапов';
        }

        return match ($to) {
            OrderStage::OfferReady => $this->offerBlocker($order),
            OrderStage::Preparing => $order->paymentStatus() === PaymentStatus::Paid
                ? null
                : 'отгрузку готовим только после оплаты',
            default => null,
        };
    }

    private function offerBlocker(Order $order): ?string
    {
        $summary = $order->summary();
        $invoice = $order->invoice;

        return match (true) {
            ! $summary->isFinal() => "в подборе ещё позиций: {$summary->pendingCount()}",
            $invoice === null => 'счёт не выставлен',
            $invoice->amount_kopecks !== $summary->pricedTotalKopecks => 'сумма счёта не совпадает с итогом по позициям',
            default => null,
        };
    }
}
