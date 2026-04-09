<?php

namespace Database\Seeders\Themes\Main;

use Botble\Base\Supports\BaseSeeder;
use Botble\CarManager\Enums\CouponTypeEnum;
use Botble\CarManager\Models\Coupon;
use Illuminate\Support\Str;

class CouponSeeder extends BaseSeeder
{
    public function run(): void
    {
        Coupon::query()->truncate();
        $types = [CouponTypeEnum::MONEY, CouponTypeEnum::PERCENTAGE];

        $now = $this->now();

        foreach (range(10, 40) as $ignored) {
            $type = $types[$this->random(0, 1)];
            $value = match ($type) {
                CouponTypeEnum::PERCENTAGE => round(rand(1, 9999) / 100, 2),
                CouponTypeEnum::MONEY => rand(0, 9),
            };

            $isUnlimited = rand(0, 1);
            $isUnlimitedExpires = rand(0, 1);

            Coupon::query()->create([
                'code' => Str::random(12),
                'type' => $type,
                'value' => $value,
                'is_unlimited_expires' => $isUnlimitedExpires,
                'expires_at' => $isUnlimitedExpires ? null : $now->addMonth(),
                'is_unlimited' => $isUnlimited,
                'limit' => $isUnlimited ? 0 : $this->random(100, 1000),
                'used' => $this->random(10, 130),
            ]);
        }
    }
}
