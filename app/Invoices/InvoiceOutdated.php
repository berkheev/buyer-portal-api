<?php

namespace App\Invoices;

use RuntimeException;

/**
 * Позиции заявки изменились после выставления счёта, и собрать из них тот же документ нельзя.
 * Счёт — снимок на момент выставления, пересчитывать его молча нельзя.
 */
final class InvoiceOutdated extends RuntimeException {}
