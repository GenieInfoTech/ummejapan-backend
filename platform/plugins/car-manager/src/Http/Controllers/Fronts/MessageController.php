<?php

namespace Botble\CarManager\Http\Controllers\Fronts;

use Botble\Base\Facades\EmailHandler;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\CarManager\Http\Requests\Fronts\MessageRequest;
use Botble\CarManager\Models\Car;
use Botble\CarManager\Models\Customer;
use Botble\CarManager\Models\Message;
use Exception;
use Illuminate\Support\Facades\App;

class MessageController extends BaseController
{
    public function store(string $id, MessageRequest $request): BaseHttpResponse
    {
        abort_unless(get_car_manager_setting('enable_message_form', true), 404);

        try {
            $car = Car::query()->findOrFail($id);

            $link = $car->url;
            $subject = $car->name;

            $sendTo = null;

            if ($car->author->email) {
                $sendTo = $car->author->email;
            }

            $data = [
                ...$request->input(),
                'ip_address' => $request->ip(),
            ];

            if (auth('customer')->check()) {
                $customer = auth('customer')->user();

                $data['name'] = $customer->name;
                $data['email'] = $customer->email;
                $data['phone'] = $customer->phone;
            }

            $message = new Message();
            $message->fill($data);
            $message->car_id = $car->getKey();
            $message->vendor_id = $car->author_type == Customer::class && $car->author->is_vendor ? $car->author_id : null;
            $message->save();

            EmailHandler::setModule(CAR_MANAGER_MODULE_SCREEN_NAME)
                ->setVariableValues([
                    'message_name' => $message->name,
                    'message_email' => $message->email,
                    'message_phone' => $message->phone,
                    'message_content' => $message->content,
                    'message_link' => $link,
                    'message_subject' => $subject,
                    'message_ip_address' => $message->ip_address,
                ])
                ->sendUsingTemplate('message', $sendTo);

            return $this
                ->httpResponse()
                ->setMessage(trans('plugins/car-manager::car-manager.src.send_message_success'));
        } catch (Exception $exception) {
            $message = trans('plugins/car-manager::car-manager.src.send_message_error');

            if (App::isLocal() && App::hasDebugModeEnabled()) {
                $message = $exception->getMessage();
            }

            return $this
                ->httpResponse()
                ->setError()
                ->setMessage($message);
        }
    }
}
