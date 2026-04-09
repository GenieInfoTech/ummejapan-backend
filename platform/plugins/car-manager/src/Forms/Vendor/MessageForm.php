<?php

namespace Botble\CarManager\Forms\Vendor;

use Botble\CarManager\Forms\MessageForm as BaseMessageForm;

class MessageForm extends BaseMessageForm
{
    public function setup(): void
    {
        parent::setup();

        $this
            ->template('plugins/car-manager::themes.vendor-dashboard.cars.form');
    }
}
