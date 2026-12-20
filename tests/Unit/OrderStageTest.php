<?php

namespace Tests\Unit;

use App\Enums\OrderStage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OrderStageTest extends TestCase
{
    /** @return array<string, array{OrderStage, OrderStage}> */
    public static function forwardSteps(): array
    {
        return [
            'приняли → подбор' => [OrderStage::Received, OrderStage::Matching],
            'подбор → предложение' => [OrderStage::Matching, OrderStage::OfferReady],
            'предложение → отгрузка' => [OrderStage::OfferReady, OrderStage::Preparing],
            'отгрузка → в пути' => [OrderStage::Preparing, OrderStage::Shipped],
            'в пути → выполнена' => [OrderStage::Shipped, OrderStage::Completed],
        ];
    }

    #[DataProvider('forwardSteps')]
    public function test_stages_move_forward_one_step_at_a_time(OrderStage $from, OrderStage $to): void
    {
        $this->assertTrue($from->canTransitionTo($to));
    }

    public function test_stages_cannot_be_skipped(): void
    {
        $this->assertFalse(OrderStage::Received->canTransitionTo(OrderStage::OfferReady));
        $this->assertFalse(OrderStage::Matching->canTransitionTo(OrderStage::Preparing));
        $this->assertFalse(OrderStage::OfferReady->canTransitionTo(OrderStage::Shipped));
    }

    public function test_offer_can_go_back_to_matching_when_buyer_asks_for_replacement(): void
    {
        $this->assertTrue(OrderStage::OfferReady->canTransitionTo(OrderStage::Matching));
        $this->assertFalse(OrderStage::Preparing->canTransitionTo(OrderStage::Matching));
    }

    public function test_completed_is_final(): void
    {
        $this->assertSame([], OrderStage::Completed->allowedTransitions());
    }

    public function test_fulfilment_stages(): void
    {
        $this->assertFalse(OrderStage::OfferReady->isFulfilment());
        $this->assertTrue(OrderStage::Preparing->isFulfilment());
        $this->assertTrue(OrderStage::Completed->isFulfilment());
    }
}
