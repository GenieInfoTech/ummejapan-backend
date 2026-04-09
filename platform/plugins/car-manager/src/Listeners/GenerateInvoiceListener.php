<?php

namespace Botble\CarManager\Listeners;

use Botble\CarManager\Events\BookingCreated;
use Botble\CarManager\Supports\InvoiceHelper;

class GenerateInvoiceListener
{
    public function handle(BookingCreated $event): void
    {
        (new InvoiceHelper())->store($event->booking);
    }
}
