<?php

namespace Botble\CarManager\Events;

use Botble\Base\Events\Event;
use Botble\CarManager\Models\Customer;
use Botble\CarManager\Models\Withdrawal;
use Illuminate\Queue\SerializesModels;

class WithdrawalRequested extends Event
{
    use SerializesModels;

    public function __construct(public Customer $customer, public Withdrawal $withdrawal)
    {
    }
}
