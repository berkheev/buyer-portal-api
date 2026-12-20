<?php

namespace App\Enums;

/**
 * Этап обработки заявки — то, что покупатель видит на шкале прогресса.
 *
 * Оплата сюда намеренно не входит: это отдельная ось (см. PaymentStatus).
 * Оси связаны одним правилом: готовить отгрузку начинаем только после оплаты.
 */
enum OrderStage: string
{
    /** Заявка получена, подбор ещё не начат. */
    case Received = 'received';

    /** Менеджеры подбирают товары поставщиков; часть позиций может быть уже оценена. */
    case Matching = 'matching';

    /** Все позиции подобраны и оценены, счёт выставлен — ход за покупателем. */
    case OfferReady = 'offer_ready';

    /** Оплата получена, заказ комплектуется к отгрузке. */
    case Preparing = 'preparing';

    /** Заказ передан в доставку. */
    case Shipped = 'shipped';

    /** Заказ получен, заявка закрыта. */
    case Completed = 'completed';

    /**
     * Куда можно перейти из текущего этапа.
     *
     * Единственный шаг назад: из «Предложение готово» обратно в подбор —
     * если покупатель попросил заменить позицию.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Received => [self::Matching],
            self::Matching => [self::OfferReady],
            self::OfferReady => [self::Matching, self::Preparing],
            self::Preparing => [self::Shipped],
            self::Shipped => [self::Completed],
            self::Completed => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    /** Этап, на котором заказ уже оплачен и передаётся покупателю. */
    public function isFulfilment(): bool
    {
        return in_array($this, [self::Preparing, self::Shipped, self::Completed], true);
    }
}
