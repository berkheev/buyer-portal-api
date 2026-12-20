<?php

namespace App\Enums;

/**
 * Статус оплаты — отдельная от обработки ось.
 *
 * Не хранится в заявке: выводится из текущего счёта (см. Order::paymentStatus()).
 */
enum PaymentStatus: string
{
    /** Счёта ещё нет: платить пока нечего. */
    case NotInvoiced = 'not_invoiced';

    /** Счёт выставлен и ждёт оплаты. */
    case Unpaid = 'unpaid';

    /** Оплата по счёту получена. */
    case Paid = 'paid';
}
