<?php

namespace App\Http\Resources;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Invoice
 *
 * @property Invoice $resource
 */
final class InvoiceResource extends JsonResource
{
    private ?string $downloadUrl = null;

    public function withDownloadUrl(?string $url): self
    {
        $this->downloadUrl = $url;

        return $this;
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'number' => $this->number,
            'filename' => $this->resource->filename(),
            'amountKopecks' => $this->amount_kopecks,
            'positionsCount' => $this->positions_count,
            'isPaid' => $this->resource->isPaid(),
            'isTraining' => $this->is_training,
            'note' => $this->note,
            'downloadUrl' => $this->downloadUrl,
        ];
    }
}
