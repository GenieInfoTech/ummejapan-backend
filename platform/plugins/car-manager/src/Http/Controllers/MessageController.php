<?php

namespace Botble\CarManager\Http\Controllers;

use Botble\Base\Http\Actions\DeleteResourceAction;
use Botble\Base\Http\Controllers\BaseController;
use Botble\CarManager\Forms\MessageForm;
use Botble\CarManager\Http\Requests\MessageRequest;
use Botble\CarManager\Models\Message;
use Botble\CarManager\Tables\MessageTable;

class MessageController extends BaseController
{
    public function __construct()
    {
        $this
            ->breadcrumb()
            ->add(trans('plugins/car-manager::message.name'), route('car-manager.message.index'));
    }

    public function index(MessageTable $table)
    {
        $this->pageTitle(trans('plugins/car-manager::message.name'));

        return $table->renderTable();
    }

    public function edit(Message $message)
    {
        $this->pageTitle(trans('core/base::forms.edit_item', ['name' => $message->name]));

        return MessageForm::createFromModel($message)->renderForm();
    }

    public function update(Message $message, MessageRequest $request)
    {
        MessageForm::createFromModel($message)
            ->setRequest($request)
            ->save();

        return $this
            ->httpResponse()
            ->setPreviousUrl(route('car-manager.message.index'))
            ->withUpdatedSuccessMessage();
    }

    public function destroy(Message $message): DeleteResourceAction
    {
        return DeleteResourceAction::make($message);
    }
}
