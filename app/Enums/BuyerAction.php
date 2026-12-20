<?php

namespace App\Enums;

/** Что ждём от покупателя на текущем шаге. */
enum BuyerAction: string
{
    /** Оплатить выставленный счёт. */
    case PayInvoice = 'pay_invoice';
}
