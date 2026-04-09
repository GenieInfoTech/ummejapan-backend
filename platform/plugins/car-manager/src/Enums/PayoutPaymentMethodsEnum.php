<?php

namespace Botble\CarManager\Enums;

use Botble\Base\Facades\BaseHelper;
use Botble\Base\Supports\Enum;
use Botble\CarManager\Facades\CarManagerHelper;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rule;

/**
 * @method static PayoutPaymentMethodsEnum BANK_TRANSFER()
 * @method static PayoutPaymentMethodsEnum PAYPAL()
 */
class PayoutPaymentMethodsEnum extends Enum
{
    public const BANK_TRANSFER = 'bank_transfer';

    public const PAYPAL = 'paypal';

    public static $langPath = 'plugins/car-manager::car-manager.payout_payment_methods';

    public function toHtml(): HtmlString|string
    {
        $color = match ($this->value) {
            self::BANK_TRANSFER => 'info',
            default => 'primary',
        };

        return BaseHelper::renderBadge($this->label(), $color);
    }

    public static function payoutMethodsEnabled(): array
    {
        return Arr::where(static::payoutMethods(), fn ($item) => $item['is_enabled']);
    }

    public static function payoutMethods(): array
    {
        $data = [
            self::BANK_TRANSFER => [
                'is_enabled' => (bool) Arr::get(CarManagerHelper::getSetting('payout_methods'), self::BANK_TRANSFER, true),
                'key' => self::BANK_TRANSFER,
                'label' => self::BANK_TRANSFER()->label(),
                'fields' => [
                    'name' => [
                        'title' => trans('plugins/car-manager::car-manager.src.bank_name'),
                        'rules' => 'max:120',
                    ],
                    'code' => [
                        'title' => trans('plugins/car-manager::car-manager.src.bank_code'),
                        'rules' => 'max:120',
                    ],
                    'full_name' => [
                        'title' => trans('plugins/car-manager::car-manager.src.account_holder_name'),
                        'rules' => 'max:120',
                    ],
                    'number' => [
                        'title' => trans('plugins/car-manager::car-manager.src.account_number'),
                        'rules' => 'max:50',
                    ],
                    'upi_id' => [
                        'title' => trans('plugins/car-manager::car-manager.src.upi_id'),
                        'rules' => 'max:120',
                        'helper_text' => trans('plugins/car-manager::car-manager.src.upi_optional'),
                    ],
                    'description' => [
                        'title' => trans('plugins/car-manager::car-manager.src.description'),
                        'rules' => 'max:500',
                    ],
                ],
            ],
            self::PAYPAL => [
                'is_enabled' => (bool) Arr::get(CarManagerHelper::getSetting('payout_methods'), self::PAYPAL, true),
                'key' => self::PAYPAL,
                'label' => self::PAYPAL()->label(),
                'fields' => [
                    'paypal_id' => [
                        'title' => trans('plugins/car-manager::car-manager.src.paypal_id'),
                        'rules' => 'max:120',
                    ],
                ],
            ],
        ];

        return apply_filters('car_manager_payout_methods', $data);
    }

    public static function getFields(?string $channel): array
    {
        if (! $channel || ! in_array($channel, array_keys(static::payoutMethods()))) {
            $channel = self::BANK_TRANSFER;
        }

        return Arr::get(static::payoutMethods(), $channel . '.fields');
    }

    public static function getRules(?string $prefix): array
    {
        $payoutMethodsEnabled = static::payoutMethodsEnabled();
        $rules = [
            'payout_payment_method' => Rule::in(array_keys($payoutMethodsEnabled)),
        ];

        if ($prefix) {
            $prefix = rtrim($prefix, '.');
            $rules[$prefix] = 'nullable|array:' . implode(',', array_keys($payoutMethodsEnabled));
            $prefix = $prefix . '.';
        }

        foreach ($payoutMethodsEnabled as $method) {
            if (empty($method['fields'])) {
                continue;
            }
            $rules[$prefix . $method['key']] = 'array:' . implode(',', array_keys($method['fields']));
            foreach ($method['fields'] as $key => $field) {
                $rules[$prefix . $method['key'] . '.' . $key] = Arr::get($field, 'rules', 'nullable');
            }
        }

        return $rules;
    }

    public static function getAttributes(?string $prefix): array
    {
        $attributes = [];
        if ($prefix) {
            $prefix = rtrim($prefix, '.');
            $attributes[$prefix] = trans('plugins/car-manager::car-manager.src.payout_info');
            $prefix = $prefix . '.';
        }

        foreach (static::payoutMethodsEnabled() as $method) {
            $attributes[$prefix . $method['key']] = $method['label'];
            foreach ($method['fields'] as $key => $field) {
                $attributes[$prefix . $method['key'] . '.' . $key] = trans('plugins/car-manager::car-manager.src.payout_info') . ' (' . Arr::get($field, 'title') . ')';
            }
        }

        return $attributes;
    }
}
