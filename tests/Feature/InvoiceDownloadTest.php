<?php

namespace Tests\Feature;

use App\Demo\DemoScenario;
use App\Invoices\InvoiceLink;

final class InvoiceDownloadTest extends DemoOrderTestCase
{
    private function downloadUrl(array $query = []): string
    {
        return (string) $this->getJson($this->orderUrl($query))->json('data.invoice.downloadUrl');
    }

    public function test_downloads_invoice_from_accounting_as_is(): void
    {
        $response = $this->get($this->downloadUrl())->assertOk();

        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame(
            'attachment; filename=invoice-DEMO-853933.pdf',
            $response->headers->get('Content-Disposition'),
        );
        $this->assertSame(
            file_get_contents(database_path('data/invoice-DEMO-853933.pdf')),
            $response->streamedContent(),
        );
    }

    public function test_link_without_signature_is_rejected(): void
    {
        $this->getJson($this->orderUrl().'/invoice')
            ->assertForbidden()
            ->assertJsonPath('message', 'Ссылка на счёт устарела. Обновите страницу заявки и скачайте счёт снова.');
    }

    public function test_link_cannot_be_reused_for_another_scenario(): void
    {
        $this->getJson($this->downloadUrl().'&scenario=offer_ready')->assertForbidden();
    }

    public function test_link_expires(): void
    {
        $url = $this->downloadUrl();

        $this->travel((int) config('invoices.link_ttl_minutes') + 1)->minutes();

        $this->getJson($url)->assertForbidden();
    }

    public function test_builds_pdf_when_accounting_has_no_file(): void
    {
        $url = $this->downloadUrl(['scenario' => DemoScenario::OfferReady->value]);

        $response = $this->get($url)->assertOk();

        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame(
            'attachment; filename=invoice-DEMO-853933-2.pdf',
            $response->headers->get('Content-Disposition'),
        );
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
    }

    public function test_no_invoice_before_offer(): void
    {
        $this->getJson($this->orderUrl(['scenario' => DemoScenario::Received->value]))
            ->assertJsonPath('data.invoice', null)
            ->assertJsonPath('data.paymentStatus', 'not_invoiced');

        $this->getJson(InvoiceLink::temporary($this->demoOrder(), DemoScenario::Received))
            ->assertNotFound()
            ->assertJsonPath('message', 'Счёт по заявке ещё не выставлен.');
    }
}
