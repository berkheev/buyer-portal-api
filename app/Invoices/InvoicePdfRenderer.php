<?php

namespace App\Invoices;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Contracts\View\Factory as ViewFactory;

/**
 * Формирует PDF счёта из данных заявки, когда готового файла из учётной системы нет.
 *
 * В счёт попадают оценённые позиции; позиции в подборе перечисляются отдельно,
 * чтобы было видно, что не вошло в сумму и почему.
 */
final class InvoicePdfRenderer
{
    public function __construct(
        private readonly ViewFactory $views,
    ) {}

    public function render(Order $order, Invoice $invoice): string
    {
        $dompdf = new Dompdf(new Options([
            'defaultFont' => 'DejaVu Sans',
            'defaultPaperSize' => 'a4',
            'isFontSubsettingEnabled' => true,
            // Документ собирается только из своих данных: без внешних ресурсов и скриптов.
            'isRemoteEnabled' => false,
            'isJavascriptEnabled' => false,
            'isPhpEnabled' => false,
            'chroot' => [resource_path('views/invoices')],
        ]));
        $dompdf->addInfo('Title', "Счёт {$invoice->number}");
        $dompdf->loadHtml($this->html($order, $invoice), 'UTF-8');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    public function html(Order $order, Invoice $invoice): string
    {
        $order->loadForBuyer();

        $lines = $order->items->filter(fn (OrderItem $item): bool => $item->isPriced())->values();
        $pending = $order->items->reject(fn (OrderItem $item): bool => $item->isPriced())->values();

        // Счёт — финансовый документ: если строки не сходятся с суммой счёта
        // (позиции изменили после выставления), лучше не отдать ничего, чем документ с ошибкой.
        $linesTotal = $lines->sum(fn (OrderItem $item): int => (int) $item->lineTotalKopecks());

        if ($linesTotal !== $invoice->amount_kopecks || $lines->count() !== $invoice->positions_count) {
            throw new InvoiceOutdated("Счёт {$invoice->number} не сходится с позициями заявки {$order->number}");
        }

        return $this->views->make('invoices.invoice', [
            'order' => $order,
            'invoice' => $invoice,
            'payer' => $order->payer,
            'lines' => $lines,
            'pending' => $pending,
            'seller' => config('invoices.seller'),
            'vatNote' => config('invoices.vat_note'),
        ])->render();
    }
}
