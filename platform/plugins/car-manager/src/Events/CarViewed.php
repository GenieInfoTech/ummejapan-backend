<?php

namespace Botble\CarManager\Events;

use Botble\Base\Events\Event;
use Botble\CarManager\Models\Car;
use Carbon\CarbonInterface;
use Illuminate\Queue\SerializesModels;

class CarViewed extends Event
{
    use SerializesModels;

    public function __construct(public Car $car, public CarbonInterface $dateTime)
    {
        //
    }
}
