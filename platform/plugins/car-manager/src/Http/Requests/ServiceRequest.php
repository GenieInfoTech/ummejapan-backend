<?php

namespace Botble\CarManager\Http\Requests;

use Botble\Base\Enums\BaseStatusEnum;
use Botble\CarManager\Enums\ServicePriceTypeEnum;
use Botble\Support\Http\Requests\Request;
use Illuminate\Validation\Rule;

class ServiceRequest extends Request
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string'],
            'status' => ['required', 'string', Rule::in(BaseStatusEnum::values())],
            'price' => ['required', 'numeric', 'min:0'],
            'price_type' => Rule::in(ServicePriceTypeEnum::values()),
            'description' => ['nullable', 'string'],
            'content' => ['nullable', 'string'],
            'logo' => ['nullable', 'string'],
            'image' => ['nullable', 'string'],
            'currency_id' => ['nullable', 'integer', 'exists:cr_currencies,id'],
        ];
    }
}
