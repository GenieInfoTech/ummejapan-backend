<?php

namespace Botble\CarManager\Http\Requests\Fronts\Auth;

use Botble\Base\Facades\BaseHelper;
use Botble\Base\Rules\EmailRule;
use Botble\CarManager\Models\Customer;
use Botble\Support\Http\Requests\Request;
use Illuminate\Validation\Rule;

class RegisterRequest extends Request
{
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'max:120', 'min:2'],
            'email' => [
                'nullable',
                new EmailRule(),
                Rule::unique((new Customer())->getTable()),
            ],
            'phone' => [
                'nullable',
                ...explode('|', BaseHelper::getPhoneValidationRule()),
                Rule::unique((new Customer())->getTable(), 'phone'),
            ],
            'password' => ['required', 'min:6', 'confirmed'],
            'is_vendor' => ['sometimes', 'boolean'],
        ];

        if (get_car_manager_setting('show_terms_and_policy_acceptance_checkbox', true)) {
            $rules['agree_terms_and_policy'] = ['required', 'accepted:1'];
        }

        return apply_filters('car_manager_customer_registration_form_validation_rules', $rules);
    }

    public function attributes(): array
    {
        return apply_filters('car_manager_customer_registration_form_validation_attributes', [
            'name' => trans('plugins/car-manager::car-manager.src.name'),
            'email' => trans('plugins/car-manager::car-manager.src.email'),
            'password' => trans('plugins/car-manager::car-manager.src.password'),
            'phone' => trans('plugins/car-manager::car-manager.src.phone'),
            'agree_terms_and_policy' => trans('plugins/car-manager::car-manager.src.term_and_policy'),
        ]);
    }

    public function messages(): array
    {
        return apply_filters('car_manager_customer_registration_form_validation_messages', []);
    }
}
