<?php

namespace Botble\CarManager\Http\Requests;

use Botble\CarManager\Enums\MessageStatusEnum;
use Botble\Support\Http\Requests\Request;
use Illuminate\Validation\Rule;

class MessageRequest extends Request
{
    public function rules(): array
    {
        return [
            'status' => Rule::in(MessageStatusEnum::values()),
        ];
    }
}
