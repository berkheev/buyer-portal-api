<?php

namespace Tests\Feature;

use App\Demo\DemoScenario;
use App\Demo\DemoScenarioProjector;
use App\Invoices\InvoiceOutdated;
use App\Invoices\InvoicePdfRenderer;
use App\Support\Money;

final class InvoicePdfRendererTest extends DemoOrderTestCase
{
    public function test_full_invoice_lists_every_position(): void
    {
        $view = app(DemoScenarioProjector::class)->project($this->demoOrder(), DemoScenario::OfferReady);

        $html = app(InvoicePdfRenderer::class)->html($view, $view->invoice);

        $this->assertStringContainsString('DEMO-853933-2 / Заявка №853933', $html);
        $this->assertStringContainsString('Итого к оплате: '.Money::format(14118600).' руб.', $html);
        foreach ($view->items as $item) {
            $this->assertStringContainsString(e($item->supplier_name), $html);
        }
        $this->assertStringNotContainsString('ожидает подбора', $html);
    }

    public function test_partial_invoice_names_pending_positions_separately(): void
    {
        $view = app(DemoScenarioProjector::class)->project($this->demoOrder(), DemoScenario::MatchingPartial);
        $invoice = $view->invoice;
        $invoice->file_path = null;

        $html = app(InvoicePdfRenderer::class)->html($view, $invoice);

        $this->assertStringContainsString('Итого к оплате: '.Money::format(13178600).' руб.', $html);
        $this->assertStringContainsString('Позиция 10: Тройник DN160/110 45°, 4 шт. — ожидает подбора', $html);
    }

    public function test_refuses_to_render_invoice_that_does_not_add_up(): void
    {
        $view = app(DemoScenarioProjector::class)->project($this->demoOrder(), DemoScenario::OfferReady);
        $view->invoice->amount_kopecks += 100;

        $this->expectException(InvoiceOutdated::class);

        app(InvoicePdfRenderer::class)->render($view, $view->invoice);
    }
}
