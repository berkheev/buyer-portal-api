@php
    use App\Support\Money;
@endphp
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Счёт {{ $invoice->number }}</title>
    <style>
        @page { margin: 34pt 40pt 46pt; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; line-height: 1.4; color: #1b2230; }
        h1 { font-size: 19pt; margin: 0 0 3pt; letter-spacing: 0.3pt; }
        .muted { color: #5d6678; }
        .ref { font-weight: bold; font-size: 9pt; }
        .warning { margin: 14pt 0 12pt; padding: 8pt 10pt; border: 1pt solid #e0c26a; background: #fbf3d6; font-weight: bold; }
        .parties { margin: 0 0 6pt; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10pt; }
        table.items th { background: #e9edf4; text-align: left; padding: 7pt 6pt; font-size: 8.5pt; }
        table.items td { padding: 7pt 6pt; border-bottom: 0.6pt solid #d5dbe6; vertical-align: top; }
        .n { width: 18pt; color: #5d6678; }
        .num { text-align: right; white-space: nowrap; }
        .sku { font-size: 7.5pt; color: #5d6678; }
        .total { margin-top: 14pt; text-align: right; font-size: 14pt; font-weight: bold; }
        .notes { margin-top: 8pt; font-size: 8pt; }
        .footer { position: fixed; bottom: -28pt; left: 0; right: 0; font-size: 7pt; color: #8a93a5; }
    </style>
</head>
<body>
    <h1>{{ $invoice->is_training ? 'УЧЕБНЫЙ СЧЁТ' : 'СЧЁТ НА ОПЛАТУ' }}</h1>
    <div class="ref">{{ $invoice->number }} / Заявка №{{ $order->number }}</div>

    @if ($invoice->is_training)
        <div class="warning">ВЫМЫШЛЕННЫЕ ДАННЫЕ. НЕ ДЛЯ РЕАЛЬНЫХ ПЛАТЕЖЕЙ.</div>
    @endif

    <div class="parties">
        Поставщик: {{ $seller }}.<br>
        Плательщик: {{ $payer->name }}<br>
        ИНН {{ $payer->inn }}@if ($payer->kpp) / КПП {{ $payer->kpp }}@endif<br>
        {{ $payer->address }} / {{ $payer->email }}
    </div>

    <table class="items">
        <thead>
            <tr>
                <th class="n">№</th>
                <th>Товар поставщика</th>
                <th class="num">Кол-во</th>
                <th class="num">Цена, руб.</th>
                <th class="num">Сумма, руб.</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($lines as $item)
                <tr>
                    <td class="n">{{ $item->position }}</td>
                    <td>
                        {{ $item->supplier_name }}
                        @if ($item->supplier_sku)
                            <div class="sku">Артикул {{ $item->supplier_sku }}</div>
                        @endif
                    </td>
                    <td class="num">{{ $item->quantity }} {{ $item->unit }}</td>
                    <td class="num">{{ Money::format($item->unit_price_kopecks) }}</td>
                    <td class="num">{{ Money::format($item->lineTotalKopecks()) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="total">Итого к оплате: {{ Money::format($invoice->amount_kopecks) }} руб.</div>

    <div class="notes muted">
        {{ $vatNote }}
        @foreach ($pending as $item)
            <br>Позиция {{ $item->position }}: {{ $item->client_name }}, {{ $item->quantity }} {{ $item->unit }} — ожидает подбора, в счёт и итог не включена.
        @endforeach
        {{-- Статус оплаты в документ не пишем: счёт после выставления не меняется, статус живёт в кабинете. --}}
    </div>

    <div class="footer">
        @if ($invoice->is_training)
            Учебный документ / Вымышленные реквизиты / Не для реальных платежей
        @else
            Счёт {{ $invoice->number }} по заявке №{{ $order->number }}
        @endif
    </div>
</body>
</html>
