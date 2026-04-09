<?php

namespace Botble\CarManager\Facades;

use Botble\CarManager\Supports\InvoiceHelper as BaseInvoiceHelper;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \Botble\CarManager\Models\Invoice store(\Botble\CarManager\Models\Booking $booking)
 * @method static \Botble\Base\Supports\Pdf makeInvoicePDF(\Botble\CarManager\Models\Invoice $invoice)
 * @method static string generateInvoice(\Botble\CarManager\Models\Invoice $invoice)
 * @method static \Illuminate\Http\Response|string|null downloadInvoice(\Botble\CarManager\Models\Invoice $invoice)
 * @method static \Illuminate\Http\Response|string|null streamInvoice(\Botble\CarManager\Models\Invoice $invoice)
 * @method static \Botble\CarManager\Models\Invoice getDataForPreview()
 * @method static string getLanguageSupport()
 * @method static string getInvoiceTemplatePath()
 * @method static string getInvoiceTemplateCustomizedPath()
 * @method static string getInvoiceTemplate()
 * @method static array getVariables()
 * @method static array supportedDateFormats()
 * @method static array getDefaultInvoiceTemplatesFilter()
 * @method static string getInvoiceUrl(\Botble\CarManager\Models\Invoice $invoice)
 * @method static string getInvoiceDownloadUrl(\Botble\CarManager\Models\Invoice $invoice)
 *
 * @see \Botble\CarManager\Supports\InvoiceHelper
 */
class InvoiceHelper extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return BaseInvoiceHelper::class;
    }
}
