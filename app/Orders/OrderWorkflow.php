<?php

namespace App\Orders;

use App\Enums\OrderStage;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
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
        $order->loadForBuyer()->loadMissing('invoices');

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
            $this->coveredKopecks($order, $invoice) !== $summary->pricedTotalKopecks => 'сумма счетов не совпадает с итогом по позициям',
            default => null,
        };
    }

    /**
     * Сколько покрывают счета: последний выставленный плюс оплаченные раньше.
     *
     * Покупатель мог заранее оплатить счёт по готовым позициям — тогда на остальные
     * выставляют отдельный счёт, и вместе они дают итог. Неоплаченный старый счёт
     * не считается: его заменил последний, иначе покупатель заплатил бы дважды.
     */
    private function coveredKopecks(Order $order, Invoice $latest): int
    {
        $paidEarlier = $order->invoices
            ->filter(fn (Invoice $invoice): bool => $invoice->isNot($latest) && $invoice->isPaid())
            ->sum(fn (Invoice $invoice): int => $invoice->amount_kopecks);

        return $paidEarlier + $latest->amount_kopecks;
    }
}
