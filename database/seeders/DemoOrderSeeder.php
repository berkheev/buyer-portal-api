<?php

namespace Database\Seeders;

use App\Enums\ItemStatus;
use App\Enums\OrderStage;
use App\Models\Order;
use App\Models\Payer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Загружает демо-заявку из выгрузки учётной системы (database/data/order-853933.json)
 * и кладёт её PDF-счёт в приватное хранилище.
 *
 * Итоги не копируются, а пересчитываются по строкам и сверяются с выгрузкой:
 * если данные разъехались, сидер падает, а не тихо показывает неверную сумму.
 */
class DemoOrderSeeder extends Seeder
{
    private const SOURCE = 'data/order-853933.json';

    private const INVOICE_PDF = 'data/invoice-DEMO-853933.pdf';

    public function run(): void
    {
        $data = json_decode(File::get(database_path(self::SOURCE)), true, flags: JSON_THROW_ON_ERROR);

        $path = 'invoices/'.$data['invoice']['number'].'.pdf';

        if (Order::query()->where('number', $data['number'])->exists()) {
            $this->command?->warn("Заявка {$data['number']} уже есть — пропускаю.");
            // База могла пережить пересоздание контейнера, а файлы — нет.
            $this->restoreInvoicePdf($path);

            return;
        }

        DB::transaction(function () use ($data, $path): void {
            $payer = Payer::query()->create([
                'name' => $data['payer']['name'],
                'inn' => $data['payer']['inn'],
                'kpp' => $data['payer']['kpp'],
                'address' => $data['payer']['address'],
                'email' => $data['payer']['email'],
                'is_fictional' => $data['payer']['isFictional'],
                'note' => $data['payer']['note'],
            ]);

            $order = Order::query()->create([
                'number' => $data['number'],
                'access_key' => config('demo.order_access_key'),
                'payer_id' => $payer->id,
                'stage' => OrderStage::Matching,
                'currency' => $data['currency'],
            ]);

            foreach ($data['items'] as $row) {
                $item = $order->items()->create([
                    'position' => $row['id'],
                    'status' => ItemStatus::from($row['status']),
                    'client_name' => $row['clientName'],
                    'quantity' => $row['quantity'],
                    'unit' => $row['unit'],
                    'supplier_name' => $row['supplierName'],
                    'supplier_sku' => $row['supplierSku'],
                    'unit_price_kopecks' => $row['unitPriceKopecks'],
                    'shipping_eta' => $row['shippingEta'],
                ]);

                $this->assertSame($row['lineTotalKopecks'], $item->lineTotalKopecks(), "сумма строки {$row['id']}");
            }

            $summary = $order->load('items')->summary();
            $this->assertSame($data['totalKopecks'], $summary->pricedTotalKopecks, 'итог заявки');
            $this->assertSame($data['processedCount'], $summary->pricedCount, 'число подобранных позиций');
            $this->assertSame($data['totalCount'], $summary->totalCount, 'число позиций');

            $invoice = $data['invoice'];
            $this->restoreInvoicePdf($path);

            $order->invoices()->create([
                'number' => $invoice['number'],
                'amount_kopecks' => $summary->pricedTotalKopecks,
                'positions_count' => $summary->pricedCount,
                'file_path' => $path,
                'is_training' => $invoice['isTraining'],
                'note' => $invoice['note'],
                'issued_at' => now(),
                'paid_at' => $data['paymentStatus'] === 'paid' ? now() : null,
            ]);
        });
    }

    private function restoreInvoicePdf(string $path): void
    {
        if (! Storage::disk('local')->exists($path)) {
            Storage::disk('local')->put($path, File::get(database_path(self::INVOICE_PDF)));
        }
    }

    private function assertSame(mixed $expected, mixed $actual, string $what): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException("Не сходится {$what}: в выгрузке {$expected}, по строкам {$actual}");
        }
    }
}
