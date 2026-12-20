<?php

namespace App\Enums;

/** Состояние строки заявки. */
enum ItemStatus: string
{
    /** Товар поставщика подобран, цена и срок известны. */
    case Matched = 'matched';

    /** Позиция ещё в подборе: товара, цены и срока пока нет. */
    case Pending = 'pending';
}
