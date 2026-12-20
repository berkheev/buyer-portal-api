<?php

namespace Tests\Feature;

use App\Demo\DemoScenario;
use Illuminate\Support\Facades\File;

final class ExportDemoFixturesTest extends DemoOrderTestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = sys_get_temp_dir().'/demo-export-'.bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);

        parent::tearDown();
    }

    public function test_exports_what_api_returns_with_static_invoice_links(): void
    {
        $this->artisan('demo:export', ['path' => $this->dir])->assertSuccessful();

        foreach (DemoScenario::cases() as $scenario) {
            $file = "{$this->dir}/orders/853933/{$scenario->value}.json";
            $this->assertFileExists($file);

            $exported = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
            $api = $this->getJson($this->orderUrl(['scenario' => $scenario->value]))->json();

            $link = $exported['data']['invoice']['downloadUrl'] ?? null;
            if ($link !== null) {
                $this->assertStringStartsWith('/demo/invoices/', $link);
                $this->assertFileExists($this->dir.substr($link, strlen('/demo')));
            }

            unset($exported['data']['invoice']['downloadUrl'], $api['data']['invoice']['downloadUrl']);
            $this->assertSame($api, $exported, "Сценарий {$scenario->value} разошёлся с API");
        }

        // Счёт из учётной системы выгружается без изменений.
        $this->assertFileEquals(
            database_path('data/invoice-DEMO-853933.pdf'),
            "{$this->dir}/invoices/invoice-DEMO-853933.pdf",
        );
    }

    public function test_fails_without_demo_order(): void
    {
        config(['demo.order_access_key' => 'missing-key-000']);

        $this->artisan('demo:export', ['path' => $this->dir])->assertFailed();
    }
}
