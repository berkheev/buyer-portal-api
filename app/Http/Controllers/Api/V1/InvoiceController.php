<?php

namespace App\Http\Controllers\Api\V1;

use App\Demo\DemoScenarioProjector;
use App\Http\Controllers\Controller;
use App\Http\Requests\OrderRequest;
use App\Invoices\InvoiceOutdated;
use App\Invoices\InvoicePdfRenderer;
use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

final class InvoiceController extends Controller
{
    /**
     * Скачивание PDF-счёта по подписанной ссылке из ответа OrderController.
     *
     * Есть файл из учётной системы — отдаём его как есть. Нет — формируем из данных заявки.
     */
    public function download(
        OrderRequest $request,
        Order $order,
        DemoScenarioProjector $projector,
        InvoicePdfRenderer $renderer,
    ): Response {
        $view = $projector->apply($order->loadForBuyer(), $request->scenario());
        $invoice = $view->invoice;

        abort_if($invoice === null, Response::HTTP_NOT_FOUND, 'Счёт по заявке ещё не выставлен.');

        if ($invoice->file_path !== null) {
            $disk = Storage::disk('local');

            if (! $disk->exists($invoice->file_path)) {
                Log::error('Нет файла счёта', ['invoice' => $invoice->number, 'path' => $invoice->file_path]);
                abort(Response::HTTP_NOT_FOUND, 'Файл счёта не найден. Напишите менеджеру — пришлём счёт на почту.');
            }

            return $disk->download($invoice->file_path, $invoice->filename(), [
                'Content-Type' => 'application/pdf',
            ]);
        }

        try {
            $pdf = $renderer->render($view, $invoice);
        } catch (InvoiceOutdated) {
            abort(Response::HTTP_CONFLICT, 'Позиции заявки изменились после выставления счёта. Менеджер пришлёт обновлённый счёт.');
        }

        return response($pdf, Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_ATTACHMENT,
                $invoice->filename(),
            ),
        ]);
    }
}
