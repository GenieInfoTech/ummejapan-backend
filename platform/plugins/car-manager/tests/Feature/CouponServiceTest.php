<?php

namespace Botble\CarManager\Tests\Feature;

use Botble\Base\Supports\BaseTestCase;
use Botble\CarManager\Enums\CouponTypeEnum;
use Botble\CarManager\Models\Coupon;
use Botble\CarManager\Services\CouponService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CouponServiceTest extends BaseTestCase
{
    use RefreshDatabase;

    protected CouponService $couponService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->couponService = new CouponService();
    }

    protected function createCoupon(array $attributes = []): Coupon
    {
        return Coupon::query()->create(array_merge([
            'code' => 'TEST10',
            'type' => CouponTypeEnum::PERCENTAGE,
            'value' => 10,
            'is_unlimited_expires' => true,
            'expires_at' => null,
            'is_unlimited' => true,
            'limit' => 0,
            'used' => 0,
        ], $attributes));
    }

    // --- getCouponByCode tests ---

    public function testGetCouponByCodeReturnsValidCoupon(): void
    {
        $coupon = $this->createCoupon(['code' => 'SAVE20']);

        $result = $this->couponService->getCouponByCode('SAVE20');

        $this->assertNotNull($result);
        $this->assertEquals($coupon->getKey(), $result->getKey());
    }

    public function testGetCouponByCodeReturnsNullForNonexistentCode(): void
    {
        $result = $this->couponService->getCouponByCode('DOESNOTEXIST');

        $this->assertNull($result);
    }

    public function testGetCouponByCodeReturnsNullForExpiredCoupon(): void
    {
        $this->createCoupon([
            'code' => 'EXPIRED',
            'is_unlimited_expires' => false,
            'expires_at' => Carbon::now()->subDay(),
        ]);

        $result = $this->couponService->getCouponByCode('EXPIRED');

        $this->assertNull($result);
    }

    public function testGetCouponByCodeReturnsValidForFutureExpiry(): void
    {
        $this->createCoupon([
            'code' => 'FUTURE',
            'is_unlimited_expires' => false,
            'expires_at' => Carbon::now()->addDays(7),
        ]);

        $result = $this->couponService->getCouponByCode('FUTURE');

        $this->assertNotNull($result);
    }

    public function testGetCouponByCodeReturnsValidForNullExpiry(): void
    {
        $this->createCoupon([
            'code' => 'NOEXPIRY',
            'expires_at' => null,
        ]);

        $result = $this->couponService->getCouponByCode('NOEXPIRY');

        $this->assertNotNull($result);
    }

    public function testGetCouponByCodeReturnsNullWhenUsageLimitReached(): void
    {
        $this->createCoupon([
            'code' => 'LIMITED',
            'is_unlimited' => false,
            'limit' => 5,
            'used' => 5,
        ]);

        $result = $this->couponService->getCouponByCode('LIMITED');

        $this->assertNull($result);
    }

    public function testGetCouponByCodeReturnsValidWhenUsageBelowLimit(): void
    {
        $this->createCoupon([
            'code' => 'BELOWLIMIT',
            'is_unlimited' => false,
            'limit' => 10,
            'used' => 3,
        ]);

        $result = $this->couponService->getCouponByCode('BELOWLIMIT');

        $this->assertNotNull($result);
    }

    public function testGetCouponByCodeReturnsValidForUnlimitedUsage(): void
    {
        $this->createCoupon([
            'code' => 'UNLIMITED',
            'is_unlimited' => true,
            'limit' => 0,
            'used' => 999,
        ]);

        $result = $this->couponService->getCouponByCode('UNLIMITED');

        $this->assertNotNull($result);
    }

    public function testGetCouponByCodeReturnsNullWhenBothExpiredAndLimitReached(): void
    {
        $this->createCoupon([
            'code' => 'DOUBLEBLOCK',
            'is_unlimited_expires' => false,
            'expires_at' => Carbon::now()->subDay(),
            'is_unlimited' => false,
            'limit' => 5,
            'used' => 5,
        ]);

        $result = $this->couponService->getCouponByCode('DOUBLEBLOCK');

        $this->assertNull($result);
    }

    // --- getDiscountAmount tests ---

    public function testPercentageDiscountCalculation(): void
    {
        $discount = $this->couponService->getDiscountAmount(
            CouponTypeEnum::PERCENTAGE,
            10,
            200
        );

        $this->assertEquals(20.0, $discount);
    }

    public function testPercentageDiscountWith100Percent(): void
    {
        $discount = $this->couponService->getDiscountAmount(
            CouponTypeEnum::PERCENTAGE,
            100,
            250
        );

        $this->assertEquals(250.0, $discount);
    }

    public function testPercentageDiscountWithZeroTotal(): void
    {
        $discount = $this->couponService->getDiscountAmount(
            CouponTypeEnum::PERCENTAGE,
            10,
            0
        );

        $this->assertEquals(0.0, $discount);
    }

    public function testMoneyDiscountReturnsExactValue(): void
    {
        $discount = $this->couponService->getDiscountAmount(
            CouponTypeEnum::MONEY,
            50,
            200
        );

        $this->assertEquals(50.0, $discount);
    }

    public function testMoneyDiscountCappedAtTotalAmount(): void
    {
        $discount = $this->couponService->getDiscountAmount(
            CouponTypeEnum::MONEY,
            300,
            200
        );

        $this->assertEquals(200.0, $discount);
    }

    public function testMoneyDiscountEqualToTotal(): void
    {
        $discount = $this->couponService->getDiscountAmount(
            CouponTypeEnum::MONEY,
            200,
            200
        );

        $this->assertEquals(200.0, $discount);
    }

    public function testMoneyDiscountWithZeroTotal(): void
    {
        $discount = $this->couponService->getDiscountAmount(
            CouponTypeEnum::MONEY,
            50,
            0
        );

        $this->assertEquals(0.0, $discount);
    }

    public function testUnknownTypeReturnsZero(): void
    {
        $discount = $this->couponService->getDiscountAmount(
            'invalid_type',
            50,
            200
        );

        $this->assertEquals(0.0, $discount);
    }

    // --- Coupon usage increment test ---

    public function testCouponUsedCountIncrements(): void
    {
        $coupon = $this->createCoupon([
            'code' => 'TRACK',
            'is_unlimited' => false,
            'limit' => 10,
            'used' => 0,
        ]);

        $coupon->increment('used');

        $this->assertEquals(1, $coupon->fresh()->used);
    }

    public function testCouponBecomesUnavailableAfterLastUse(): void
    {
        $this->createCoupon([
            'code' => 'LASTONE',
            'is_unlimited' => false,
            'limit' => 1,
            'used' => 0,
        ]);

        $result = $this->couponService->getCouponByCode('LASTONE');
        $this->assertNotNull($result);

        $result->increment('used');

        $result2 = $this->couponService->getCouponByCode('LASTONE');
        $this->assertNull($result2);
    }
}
