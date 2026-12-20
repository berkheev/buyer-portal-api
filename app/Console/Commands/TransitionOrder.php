<?php

namespace App\Console\Commands;

use App\Enums\OrderStage;
use App\Models\Order;
use App\Orders\InvalidStageTransition;
use App\Orders\OrderWorkflow;
use Illuminate\Console\Command;

/** Перевести заявку на другой этап — то, что в рабочей системе делает менеджер или интеграция. */
final class TransitionOrder extends Command
{
    protected $signature = 'orders:transition
        {number : Номер заявки}
        {stage : Этап: received, matching, offer_ready, preparing, shipped, completed}';

    protected $description = 'Перевести заявку на другой этап с проверкой условий перехода';

    public function handle(OrderWorkflow $workflow): int
    {
        $order = Order::query()->where('number', $this->argument('number'))->first();

        if ($order === null) {
            $this->error('Заявка не найдена.');

            return self::FAILURE;
        }

        $to = OrderStage::tryFrom((string) $this->argument('stage'));

        if ($to === null) {
            $this->error('Неизвестный этап. Допустимые: '.implode(', ', array_column(OrderStage::cases(), 'value')));

            return self::FAILURE;
        }

        $from = $order->stage;

        try {
            $workflow->transition($order, $to);
        } catch (InvalidStageTransition $e) {
            $this->error("Нельзя перевести заявку {$order->number} из {$from->value} в {$to->value}: {$e->reason}.");

            return self::FAILURE;
        }

        $this->info("Заявка {$order->number}: {$from->value} → {$to->value}.");

        return self::SUCCESS;
    }
}
