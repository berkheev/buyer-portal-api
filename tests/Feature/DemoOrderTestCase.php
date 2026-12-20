<?php

namespace Tests\Feature;

use App\Models\Order;
use Database\Seeders\DemoOrderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** База с демо-заявкой из выгрузки учётной системы. */
abstract class DemoOrderTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(DemoOrderSeeder::class);
    }

    /** @return array<string, mixed> */
    protected function source(): array
    {
        return json_decode(
            (string) file_get_contents(database_path('data/order-853933.json')),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
    }

    /** @param array<string, string> $query */
    protected function orderUrl(array $query = []): string
    {
        $url = '/api/v1/orders/'.config('demo.order_access_key');

        return $query === [] ? $url : $url.'?'.http_build_query($query);
    }

    protected function demoOrder(): Order
    {
        return Order::query()->where('number', '853933')->firstOrFail();
    }
}
