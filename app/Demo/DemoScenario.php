<?php

namespace App\Demo;

/**
 * Состояния заявки для демонстрации интерфейса.
 *
 * Это не данные учётной системы, а «срез» одной и той же заявки на разных этапах.
 * Включается флагом DEMO_SCENARIOS; в рабочей системе выключен.
 */
enum DemoScenario: string
{
    /** Заявку только получили. */
    case Received = 'received';

    /** Подбор начат: оценены первые позиции. */
    case MatchingStarted = 'matching_started';

    /** Как в исходных данных: 9 из 10 подобраны, по ним выставлен счёт. */
    case MatchingPartial = 'matching_partial';

    /** Все позиции подобраны, счёт перевыставлен на полную сумму. */
    case OfferReady = 'offer_ready';

    /** Счёт оплачен, заказ готовят к отгрузке. */
    case Paid = 'paid';

    /** Заказ передан в доставку. */
    case Shipped = 'shipped';

    /** Заказ получен. */
    case Completed = 'completed';

    /** Что показываем, если сценарий не выбран, — исходные данные без изменений. */
    public const Default = self::MatchingPartial;
}
