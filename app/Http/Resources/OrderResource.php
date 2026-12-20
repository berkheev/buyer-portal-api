<?php

namespace App\Http\Resources;

use App\Models\Order;
use App\Orders\ExpectedBuyerAction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Заявка глазами покупателя.
 *
 * Поля названы как в выгрузке учётной системы (number, paymentStatus, processedCount…),
 * чтобы фронтенду и интеграции было проще сверяться. Тексты статусов — на фронтенде,
 * API отдаёт коды и факты.
 *
 * @mixin Order
 *
 * @property Order $resource
 */
final class OrderResource extends JsonResource
{
    private ?string $invoiceUrl = null;

    public function withInvoiceUrl(?string $url): self
    {
        $this->invoiceUrl = $url;

        return $this;
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $summary = $this->resource->summary();
        $action = ExpectedBuyerAction::for($this->resource);

        return [
            'number' => $this->number,
            'stage' => $this->stage->value,
            'paymentStatus' => $this->resource->paymentStatus()->value,
            'processedCount' => $summary->pricedCount,
            'totalCount' => $summary->totalCount,
            'currency' => $this->currency,
            // Сумма только по оценённым позициям; isTotalFinal = false — итог ещё вырастет.
            'totalKopecks' => $summary->pricedTotalKopecks,
            'isTotalFinal' => $summary->isFinal(),
            'buyerAction' => $action === null ? null : [
                'type' => $action->type->value,
                'required' => $action->required,
            ],
            'payer' => PayerResource::make($this->payer),
            'invoice' => $this->invoice === null
                ? null
                : InvoiceResource::make($this->invoice)->withDownloadUrl($this->invoiceUrl),
            'items' => OrderItemResource::collection($this->items),
        ];
    }
}
