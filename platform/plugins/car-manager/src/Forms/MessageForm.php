<?php

namespace Botble\CarManager\Forms;

use Botble\Base\Forms\FieldOptions\StatusFieldOption;
use Botble\Base\Forms\Fields\SelectField;
use Botble\Base\Forms\FormAbstract;
use Botble\CarManager\Enums\MessageStatusEnum;
use Botble\CarManager\Http\Requests\MessageRequest;
use Botble\CarManager\Models\Message;

class MessageForm extends FormAbstract
{
    public function setup(): void
    {
        $this
            ->model(Message::class)
            ->setValidatorClass(MessageRequest::class)
            ->add('status', SelectField::class, StatusFieldOption::make()->choices(MessageStatusEnum::labels()))
            ->addMetaBoxes([
                'information' => [
                    'title' => trans('plugins/car-manager::message.message_information'),
                    'content' => view('plugins/car-manager::messages.index', ['message' => $this->getModel()])->render(),
                ],
            ])
            ->setBreakFieldPoint('status');
    }
}
