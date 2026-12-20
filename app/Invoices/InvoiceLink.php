<?php

namespace App\Invoices;

use App\Demo\DemoScenario;
use App\Models\Order;
use Illuminate\Support\Facades\URL;

/**
 * Ссылка на скачивание счёта: подписанная и с ограниченным сроком жизни.
 *
 * Подпись считается по пути и параметрам без домена (signed:relative),
 * поэтому ссылка работает и за обратным прокси хостинга.
 */
final class InvoiceLink
{
    public static function temporary(Order $order, ?DemoScenario $scenario = null): string
    {
        $relative = URL::temporarySignedRoute(
            'orders.invoice',
            now()->addMinutes((int) config('invoices.link_ttl_minutes')),
            array_filter([
                'order' => $order->access_key,
                'scenario' => $scenario?->value,
            ]),
            absolute: false,
        );

        return url($relative);
    }
}
