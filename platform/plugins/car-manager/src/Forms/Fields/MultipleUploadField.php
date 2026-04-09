<?php

namespace Botble\CarManager\Forms\Fields;

use Botble\Base\Facades\Assets;
use Botble\Base\Forms\FormField;

class MultipleUploadField extends FormField
{
    protected function getTemplate(): string
    {
        Assets::addScripts(['dropzone'])
            ->addStyles(['dropzone']);

        return 'plugins/car-manager::themes.vendor-dashboard.forms.fields.multiple-upload';
    }
}
