<?php

namespace Tests\Feature;

use App\Demo\DemoScenario;
use App\Demo\DemoScenarioProjector;
use App\Enums\ItemStatus;
use App\Enums\OrderStage;
use PHPUnit\Framework\Attributes\DataProvider;

final class DemoScenariosTest extends DemoOrderTestCase
{
    /**
     * Сценарий → этап, оплата, сколько оценено, итог, ожидаемое действие покупателя.
     *
     * @return array<string, array{DemoScenario, string, string, int, int, array{type: string, required: bool}|null}>
     */
    public static function scenarios(): array
    {
        $optionalPayment = ['type' => 'pay_invoice', 'required' => false];
        $requiredPayment = ['type' => 'pay_invoice', 'required' => true];

        return [
            'заявка принята' => [DemoScenario::Received, 'received', 'not_invoiced', 0, 0, null],
            'подбор начат' => [DemoScenario::MatchingStarted, 'matching', 'not_invoiced', 4, 5473400, null],
            'подобрано 9 из 10' => [DemoScenario::MatchingPartial, 'matching', 'unpaid', 9, 13178600, $optionalPayment],
            'предложение готово' => [DemoScenario::OfferReady, 'offer_ready', 'unpaid', 10, 14118600, $requiredPayment],
            'оплачено' => [DemoScenario::Paid, 'preparing', 'paid', 10, 14118600, null],
            'отгружено' => [DemoScenario::Shipped, 'shipped', 'paid', 10, 14118600, null],
            'выполнена' => [DemoScenario::Completed, 'completed', 'paid', 10, 14118600, null],
        ];
    }

    #[DataProvider('scenarios')]
    public function test_scenario_shows_consistent_order(
        DemoScenario $scenario,
        string $stage,
        string $payment,
        int $priced,
        int $totalKopecks,
        ?array $action,
    ): void {
        $order = $this->getJson($this->orderUrl(['scenario' => $scenario->value]))->assertOk()->json('data');

        $this->assertSame('853933', $order['number']);
        $this->assertSame($stage, $order['stage']);
        $this->assertSame($payment, $order['paymentStatus']);
        $this->assertSame(10, $order['totalCount']);
        $this->assertSame($priced, $order['processedCount']);
        $this->assertSame($totalKopecks, $order['totalKopecks']);
        $this->assertSame($priced === 10, $order['isTotalFinal']);
        $this->assertSame($action, $order['buyerAction']);

        // Итог равен сумме строк, а у неоценённых строк нет ни цены, ни суммы.
        $lines = array_column($order['items'], 'lineTotalKopecks');
        $this->assertSame($totalKopecks, array_sum($lines));
        foreach ($order['items'] as $item) {
            $this->assertSame($item['status'] === 'pending', $item['unitPriceKopecks'] === null);
        }

        // Счёт, если он есть, выставлен ровно на оценённые позиции.
        if ($order['invoice'] !== null) {
            $this->assertSame($totalKopecks, $order['invoice']['amountKopecks']);
            $this->assertSame($priced, $order['invoice']['positionsCount']);
        }
    }

    public function test_scenarios_follow_allowed_transitions(): void
    {
        $projector = app(DemoScenarioProjector::class);
        $previous = null;

        foreach (DemoScenario::cases() as $scenario) {
            $stage = $projector->project($this->demoOrder(), $scenario)->stage;

            if ($previous !== null && $previous !== $stage) {
                $this->assertTrue(
                    $previous->canTransitionTo($stage),
                    "{$previous->value} → {$stage->value} нет в схеме переходов",
                );
            }

            $previous = $stage;
        }
    }

    public function test_default_view_is_the_source_data(): void
    {
        $default = $this->getJson($this->orderUrl())->json('data');
        $explicit = $this->getJson($this->orderUrl(['scenario' => DemoScenario::Default->value]))->json('data');

        unset($default['invoice']['downloadUrl'], $explicit['invoice']['downloadUrl']);

        $this->assertSame($default, $explicit);
    }

    public function test_projection_does_not_touch_database(): void
    {
        $projector = app(DemoScenarioProjector::class);

        foreach (DemoScenario::cases() as $scenario) {
            $projector->project($this->demoOrder(), $scenario);
        }

        $order = $this->demoOrder()->loadForBuyer();

        $this->assertSame(OrderStage::Matching, $order->stage);
        $this->assertSame(1, $order->items->where('status', ItemStatus::Pending)->count());
        $this->assertSame('DEMO-853933', $order->invoice?->number);
        $this->assertSame(1, $order->invoices()->count());
    }
}
