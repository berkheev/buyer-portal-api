<?php

namespace App\Http\Controllers\Api\V1;

use App\Demo\DemoScenarioProjector;
use App\Http\Controllers\Controller;
use App\Http\Requests\OrderRequest;
use App\Http\Resources\OrderResource;
use App\Invoices\InvoiceLink;
use App\Models\Order;

final class OrderController extends Controller
{
    /** Страница заявки: статус, позиции, итог, плательщик и ссылка на счёт. */
    public function show(OrderRequest $request, Order $order, DemoScenarioProjector $projector): OrderResource
    {
        $scenario = $request->scenario();
        $view = $projector->apply($order->loadForBuyer(), $scenario);

        return OrderResource::make($view)->withInvoiceUrl(
            $view->invoice !== null ? InvoiceLink::temporary($order, $scenario) : null,
        );
    }
}
