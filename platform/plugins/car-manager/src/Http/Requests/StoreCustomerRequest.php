<?php

namespace Botble\CarManager\Http\Requests;

use Botble\Base\Facades\BaseHelper;
use Botble\CarManager\Enums\CustomerStatusEnum;
use Botble\Support\Http\Requests\Request;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends Request
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', 'min:2'],
            'email' => ['required', 'string', 'email', 'unique:cr_customers,email'],
            'phone' => ['nullable', 'string', ...BaseHelper::getPhoneValidationRule(true)],
            'avatar' => ['nullable', 'string'],
            'dob' => ['nullable', 'date'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'status' => ['required', 'string', Rule::in(CustomerStatusEnum::values())],
            'whatsapp' => ['nullable', 'string', 'max:25'],
            'is_vendor' => ['sometimes', 'boolean'],
        ];
    }
}
