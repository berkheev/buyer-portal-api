<?php

namespace App\Orders;

use App\Enums\OrderStage;
use DomainException;

final class InvalidStageTransition extends DomainException
{
    public function __construct(
        public readonly OrderStage $from,
        public readonly OrderStage $to,
        public readonly string $reason,
    ) {
        parent::__construct("{$from->value} → {$to->value}: {$reason}");
    }
}
