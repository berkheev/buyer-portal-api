<?php

namespace App\Http\Resources;

use App\Models\Payer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Payer */
final class PayerResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'inn' => $this->inn,
            'kpp' => $this->kpp,
            'address' => $this->address,
            'email' => $this->email,
            'isFictional' => $this->is_fictional,
            'note' => $this->note,
        ];
    }
}
