<?php

namespace Tests\Feature;

final class OrderApiTest extends DemoOrderTestCase
{
    public function test_order_matches_accounting_export(): void
    {
        $source = $this->source();

        $response = $this->getJson($this->orderUrl())
            ->assertOk()
            ->assertJsonPath('data.number', $source['number'])
            ->assertJsonPath('data.stage', 'matching')
            ->assertJsonPath('data.paymentStatus', $source['paymentStatus'])
            ->assertJsonPath('data.processedCount', $source['processedCount'])
            ->assertJsonPath('data.totalCount', $source['totalCount'])
            ->assertJsonPath('data.currency', $source['currency'])
            ->assertJsonPath('data.totalKopecks', $source['totalKopecks'])
            ->assertJsonPath('data.isTotalFinal', false)
            ->assertJsonPath('data.payer.name', $source['payer']['name'])
            ->assertJsonPath('data.payer.inn', $source['payer']['inn'])
            ->assertJsonPath('data.payer.kpp', $source['payer']['kpp'])
            ->assertJsonPath('data.payer.isFictional', true)
            ->assertJsonPath('data.invoice.number', $source['invoice']['number'])
            ->assertJsonPath('data.invoice.amountKopecks', $source['totalKopecks'])
            ->assertJsonPath('data.invoice.positionsCount', 9)
            ->assertJsonPath('data.invoice.isPaid', false)
            ->assertJsonCount(10, 'data.items');

        foreach ($source['items'] as $index => $row) {
            $item = $response->json("data.items.{$index}");

            $this->assertSame($row['id'], $item['position']);
            $this->assertSame($row['status'], $item['status']);
            $this->assertSame($row['clientName'], $item['clientName']);
            $this->assertSame($row['supplierName'], $item['supplierName']);
            $this->assertSame($row['supplierSku'], $item['supplierSku']);
            $this->assertSame($row['quantity'], $item['quantity']);
            $this->assertSame($row['unit'], $item['unit']);
            $this->assertSame($row['unitPriceKopecks'], $item['unitPriceKopecks']);
            $this->assertSame($row['lineTotalKopecks'], $item['lineTotalKopecks']);
            $this->assertSame($row['shippingEta'], $item['shippingEta']);
        }
    }

    public function test_pending_item_has_no_price_instead_of_zero(): void
    {
        $item = $this->getJson($this->orderUrl())->json('data.items.9');

        $this->assertSame('pending', $item['status']);
        $this->assertSame('Тройник DN160/110 45°', $item['clientName']);
        $this->assertNull($item['supplierName']);
        $this->assertNull($item['unitPriceKopecks']);
        $this->assertNull($item['lineTotalKopecks']);
        $this->assertNull($item['shippingEta']);
    }

    public function test_paying_partial_invoice_is_offered_but_not_required(): void
    {
        $this->getJson($this->orderUrl())
            ->assertJsonPath('data.buyerAction', ['type' => 'pay_invoice', 'required' => false]);
    }

    public function test_invoice_link_is_signed_and_expires(): void
    {
        $url = (string) $this->getJson($this->orderUrl())->json('data.invoice.downloadUrl');
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        $this->assertStringContainsString('/api/v1/orders/'.config('demo.order_access_key').'/invoice', $url);
        $this->assertArrayHasKey('signature', $query);
        $this->assertArrayHasKey('expires', $query);
    }

    public function test_access_key_is_not_exposed(): void
    {
        $this->getJson($this->orderUrl())->assertJsonMissingPath('data.accessKey')->assertJsonMissingPath('data.access_key');
    }

    public function test_unknown_key_gets_neutral_not_found(): void
    {
        $this->getJson('/api/v1/orders/unknown-key-0001')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Заявка не найдена.']);
    }

    public function test_order_cannot_be_opened_by_number(): void
    {
        $this->getJson('/api/v1/orders/853933')->assertNotFound();
        $this->getJson('/api/v1/orders/00853933')->assertNotFound();
    }

    public function test_responses_carry_security_headers(): void
    {
        $this->getJson($this->orderUrl())
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_cors_allows_only_configured_frontend(): void
    {
        config(['cors.allowed_origins' => ['https://cabinet.example', 'http://localhost:3000']]);

        $this->getJson($this->orderUrl(), ['Origin' => 'https://cabinet.example'])
            ->assertHeader('Access-Control-Allow-Origin', 'https://cabinet.example');

        $this->getJson($this->orderUrl(), ['Origin' => 'https://evil.example'])
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_requests_are_rate_limited(): void
    {
        config(['app.api_rate_limit' => 2]);

        $this->getJson($this->orderUrl())->assertOk();
        $this->getJson($this->orderUrl())->assertOk();
        $this->getJson($this->orderUrl())->assertTooManyRequests();
    }

    public function test_unknown_scenario_is_rejected(): void
    {
        $this->getJson($this->orderUrl(['scenario' => 'cancelled']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['scenario' => 'Неизвестный демо-сценарий.']);
    }

    public function test_rate_limit_ignores_spoofed_forwarded_for(): void
    {
        config(['app.api_rate_limit' => 2]);

        // Без доверенных прокси X-Forwarded-For не меняет IP клиента.
        $this->getJson($this->orderUrl(), ['X-Forwarded-For' => '203.0.113.1'])->assertOk();
        $this->getJson($this->orderUrl(), ['X-Forwarded-For' => '203.0.113.2'])->assertOk();
        $this->getJson($this->orderUrl(), ['X-Forwarded-For' => '203.0.113.3'])->assertTooManyRequests();
    }

    public function test_scenarios_apply_only_to_demo_order(): void
    {
        $demo = $this->demoOrder();
        $real = $demo->replicate()->fill(['number' => '900001', 'access_key' => 'real-order-0001']);
        $real->save();

        $this->getJson('/api/v1/orders/real-order-0001?scenario=paid')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['scenario' => 'Демо-сценарии доступны только для демо-заявки.']);

        $this->getJson('/api/v1/orders/real-order-0001')
            ->assertOk()
            ->assertJsonPath('data.number', '900001');
    }

    public function test_scenarios_can_be_switched_off(): void
    {
        config(['demo.scenarios_enabled' => false]);

        $this->getJson($this->orderUrl(['scenario' => 'paid']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['scenario' => 'Демо-сценарии выключены.']);

        $this->getJson($this->orderUrl())->assertOk();
    }
}
