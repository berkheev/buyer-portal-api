<?php

namespace App\Orders;

use App\Enums\BuyerAction;
use App\Enums\OrderStage;
use App\Models\Order;

/**
 * Что ждём от покупателя прямо сейчас.
 *
 * Правило живёт на сервере, чтобы фронтенд не дублировал бизнес-логику:
 * он только показывает действие и решает, как его оформить.
 */
final readonly class ExpectedBuyerAction
{
    public function __construct(
        public BuyerAction $type,
        /** true — без действия покупателя заявка дальше не пойдёт. */
        public bool $required,
    ) {}

    public static function for(Order $order): ?self
    {
        $invoice = $order->invoice;

        if ($invoice === null || $invoice->isPaid()) {
            return null;
        }

        return match ($order->stage) {
            // Всё подобрано, счёт выставлен: без оплаты отгрузку не начнём.
            OrderStage::OfferReady => new self(BuyerAction::PayInvoice, required: true),
            // Подбор ещё идёт, но по оценённым позициям счёт уже есть.
            // Оплатить можно сразу, а можно дождаться полного предложения.
            OrderStage::Matching => new self(BuyerAction::PayInvoice, required: false),
            default => null,
        };
    }
}
