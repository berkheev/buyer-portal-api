<?php

namespace App\Console\Commands;

use App\Demo\DemoScenario;
use App\Demo\DemoScenarioProjector;
use App\Http\Resources\OrderResource;
use App\Invoices\InvoicePdfRenderer;
use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Выгружает демо-заявку во всех сценариях для статичного демо фронтенда.
 *
 * JSON — ровно то, что отдаёт API, только ссылка на счёт ведёт на статичный файл.
 * Так фронтенд можно опубликовать без бэкенда, а данные остаются одни и те же.
 */
final class ExportDemoFixtures extends Command
{
    protected $signature = 'demo:export
        {path : Куда сложить файлы, обычно public/demo фронтенда}
        {--url-prefix=/demo : По какому пути фронтенд раздаёт эту папку}
        {--force : Перезаписать уже выгруженные PDF}';

    protected $description = 'Выгрузить демо-заявку (JSON как у API) и PDF-счета для статичного демо';

    public function handle(DemoScenarioProjector $projector, InvoicePdfRenderer $renderer): int
    {
        $order = Order::query()->where('access_key', config('demo.order_access_key'))->first();

        if ($order === null) {
            $this->error('Демо-заявки нет в базе. Выполните: php artisan migrate --seed');

            return self::FAILURE;
        }

        $root = rtrim((string) $this->argument('path'), '/');
        $prefix = '/'.trim((string) $this->option('url-prefix'), '/');

        File::ensureDirectoryExists("{$root}/orders/{$order->number}");
        File::ensureDirectoryExists("{$root}/invoices");

        foreach (DemoScenario::cases() as $scenario) {
            $view = $projector->project($order, $scenario);
            $invoiceUrl = null;

            if ($view->invoice !== null) {
                $filename = $view->invoice->filename();
                $target = "{$root}/invoices/{$filename}";

                // PDF от dompdf каждый раз байт-в-байт разный (дата, идентификатор),
                // поэтому без --force не трогаем уже выгруженные файлы — меньше шума в git.
                if ($this->option('force') || ! File::exists($target)) {
                    File::put($target, $view->invoice->file_path !== null
                        ? (string) Storage::disk('local')->get($view->invoice->file_path)
                        : $renderer->render($view, $view->invoice));
                }

                $invoiceUrl = "{$prefix}/invoices/{$filename}";
            }

            $payload = OrderResource::make($view)->withInvoiceUrl($invoiceUrl)->response()->getData(true);

            File::put(
                "{$root}/orders/{$order->number}/{$scenario->value}.json",
                json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n",
            );

            $this->line("  {$scenario->value}");
        }

        $this->info("Готово: {$root}");

        return self::SUCCESS;
    }
}
