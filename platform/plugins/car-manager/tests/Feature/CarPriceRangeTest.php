<?php

namespace Botble\CarManager\Tests\Feature;

use Botble\ACL\Models\User;
use Botble\ACL\Services\ActivateUserService;
use Botble\Base\Supports\BaseTestCase;
use Botble\CarManager\Enums\CarRentalTypeEnum;
use Botble\CarManager\Enums\CarStatusEnum;
use Botble\CarManager\Models\Car;
use Botble\CarManager\Models\CarPriceRange;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

class CarPriceRangeTest extends BaseTestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->createUser();
    }

    protected function createUser(): User
    {
        Schema::disableForeignKeyConstraints();
        User::query()->truncate();

        $user = new User();
        $user->forceFill([
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'email' => 'admin@test.com',
            'username' => 'admin',
            'password' => bcrypt('password'),
            'super_user' => 1,
            'manage_supers' => 1,
        ]);
        $user->save();

        app(ActivateUserService::class)->activate($user);

        return $user;
    }

    protected function createCar(array $attributes = []): Car
    {
        $car = new Car();
        $car->forceFill(array_merge([
            'name' => 'Test Car',
            'rental_rate' => 100,
            'rental_type' => CarRentalTypeEnum::PER_DAY,
            'status' => CarStatusEnum::AVAILABLE,
        ], $attributes));
        $car->save();

        return $car;
    }

    public function testCarHasPriceRangesRelationship(): void
    {
        $car = $this->createCar();

        $this->assertCount(0, $car->priceRanges);

        $car->priceRanges()->create([
            'min_days' => 1,
            'max_days' => 3,
            'price_per_day' => 50.00,
        ]);

        $car->refresh();

        $this->assertCount(1, $car->priceRanges);
        $this->assertEquals(1, $car->priceRanges->first()->min_days);
        $this->assertEquals(3, $car->priceRanges->first()->max_days);
        $this->assertEquals('50.00', $car->priceRanges->first()->price_per_day);
    }

    public function testPriceRangesOrderedByMinDays(): void
    {
        $car = $this->createCar();

        $car->priceRanges()->create(['min_days' => 8, 'max_days' => null, 'price_per_day' => 25]);
        $car->priceRanges()->create(['min_days' => 1, 'max_days' => 3, 'price_per_day' => 50]);
        $car->priceRanges()->create(['min_days' => 4, 'max_days' => 7, 'price_per_day' => 35]);

        $car->refresh();

        $this->assertEquals([1, 4, 8], $car->priceRanges->pluck('min_days')->all());
    }

    public function testSyncPriceRangesCreatesNewRanges(): void
    {
        $car = $this->createCar();

        $car->syncPriceRanges([
            ['min_days' => 1, 'max_days' => 3, 'price_per_day' => 50],
            ['min_days' => 4, 'max_days' => 7, 'price_per_day' => 35],
        ]);

        $this->assertCount(2, $car->priceRanges()->get());
    }

    public function testSyncPriceRangesReplacesExisting(): void
    {
        $car = $this->createCar();

        $car->syncPriceRanges([
            ['min_days' => 1, 'max_days' => 3, 'price_per_day' => 50],
        ]);

        $car->syncPriceRanges([
            ['min_days' => 1, 'max_days' => 5, 'price_per_day' => 40],
            ['min_days' => 6, 'max_days' => null, 'price_per_day' => 30],
        ]);

        $ranges = $car->priceRanges()->orderBy('min_days')->get();

        $this->assertCount(2, $ranges);
        $this->assertEquals(5, $ranges->first()->max_days);
        $this->assertEquals('40.00', $ranges->first()->price_per_day);
    }

    public function testSyncPriceRangesSkipsInvalidEntries(): void
    {
        $car = $this->createCar();

        $car->syncPriceRanges([
            ['min_days' => null, 'max_days' => 3, 'price_per_day' => 50],
            ['min_days' => 4, 'max_days' => 7],
            ['min_days' => 8, 'max_days' => null, 'price_per_day' => 25],
        ]);

        $this->assertCount(1, $car->priceRanges()->get());
        $this->assertEquals(8, $car->priceRanges()->first()->min_days);
    }

    public function testSyncPriceRangesOnlyWhitelistedFields(): void
    {
        $car = $this->createCar();

        $car->syncPriceRanges([
            ['min_days' => 1, 'max_days' => 3, 'price_per_day' => 50, 'car_id' => 999],
        ]);

        $range = $car->priceRanges()->first();

        $this->assertEquals($car->getKey(), $range->car_id);
    }

    public function testGetCarRentalPriceUsesMatchingPriceRange(): void
    {
        $car = $this->createCar(['rental_rate' => 100]);

        $car->priceRanges()->create(['min_days' => 1, 'max_days' => 3, 'price_per_day' => 80]);
        $car->priceRanges()->create(['min_days' => 4, 'max_days' => 7, 'price_per_day' => 60]);
        $car->priceRanges()->create(['min_days' => 8, 'max_days' => null, 'price_per_day' => 40]);

        // 2-day rental should use first range ($80/day)
        $price = $car->getCarRentalPrice('2026-03-01', '2026-03-03');
        $this->assertEquals(160, $price); // 2 days × $80

        // 5-day rental should use second range ($60/day)
        $price = $car->getCarRentalPrice('2026-03-01', '2026-03-06');
        $this->assertEquals(300, $price); // 5 days × $60

        // 10-day rental should use open-ended range ($40/day)
        $price = $car->getCarRentalPrice('2026-03-01', '2026-03-11');
        $this->assertEquals(400, $price); // 10 days × $40
    }

    public function testGetCarRentalPriceFallsBackToBaseRate(): void
    {
        $car = $this->createCar(['rental_rate' => 100]);

        // No price ranges defined — should use base rental_rate
        $price = $car->getCarRentalPrice('2026-03-01', '2026-03-04');
        $this->assertEquals(300, $price); // 3 days × $100
    }

    public function testGetCarRentalPriceWithNullMaxDaysRange(): void
    {
        $car = $this->createCar(['rental_rate' => 100]);

        $car->priceRanges()->create(['min_days' => 5, 'max_days' => null, 'price_per_day' => 50]);

        // 3-day rental — no matching range, falls back to base rate
        $price = $car->getCarRentalPrice('2026-03-01', '2026-03-04');
        $this->assertEquals(300, $price); // 3 days × $100

        // 7-day rental — matches open-ended range
        $price = $car->getCarRentalPrice('2026-03-01', '2026-03-08');
        $this->assertEquals(350, $price); // 7 days × $50
    }

    public function testDeletingCarDeletesPriceRanges(): void
    {
        $car = $this->createCar();

        $car->priceRanges()->create(['min_days' => 1, 'max_days' => 3, 'price_per_day' => 50]);
        $car->priceRanges()->create(['min_days' => 4, 'max_days' => null, 'price_per_day' => 30]);

        $carId = $car->getKey();

        $this->assertEquals(2, CarPriceRange::query()->where('car_id', $carId)->count());

        $car->delete();

        $this->assertEquals(0, CarPriceRange::query()->where('car_id', $carId)->count());
    }

    public function testPriceRangeValidationRules(): void
    {
        $this->actingAs($this->user);

        $response = $this->postJson(route('car-manager.cars.store'), [
            'name' => 'Test Car',
            'rental_rate' => 100,
            'rental_type' => CarRentalTypeEnum::PER_DAY,
            'status' => CarStatusEnum::AVAILABLE,
            'car_purpose' => 'rent',
            'price_ranges' => [
                ['min_days' => 0, 'max_days' => 3, 'price_per_day' => 50],
            ],
        ]);

        $response->assertJsonValidationErrors('price_ranges.0.min_days');
    }

    public function testPriceRangeMaxDaysMustBeGreaterThanMinDays(): void
    {
        $this->actingAs($this->user);

        $response = $this->postJson(route('car-manager.cars.store'), [
            'name' => 'Test Car',
            'rental_rate' => 100,
            'rental_type' => CarRentalTypeEnum::PER_DAY,
            'status' => CarStatusEnum::AVAILABLE,
            'car_purpose' => 'rent',
            'price_ranges' => [
                ['min_days' => 5, 'max_days' => 2, 'price_per_day' => 50],
            ],
        ]);

        $response->assertJsonValidationErrors('price_ranges.0.max_days');
    }

    public function testPriceRangePricePerDayIsRequired(): void
    {
        $this->actingAs($this->user);

        $response = $this->postJson(route('car-manager.cars.store'), [
            'name' => 'Test Car',
            'rental_rate' => 100,
            'rental_type' => CarRentalTypeEnum::PER_DAY,
            'status' => CarStatusEnum::AVAILABLE,
            'car_purpose' => 'rent',
            'price_ranges' => [
                ['min_days' => 1, 'max_days' => 3],
            ],
        ]);

        $response->assertJsonValidationErrors('price_ranges.0.price_per_day');
    }

    public function testPriceRangeMaxDaysCanBeNull(): void
    {
        $this->actingAs($this->user);

        $response = $this->postJson(route('car-manager.cars.store'), [
            'name' => 'Test Car',
            'rental_rate' => 100,
            'rental_type' => CarRentalTypeEnum::PER_DAY,
            'status' => CarStatusEnum::AVAILABLE,
            'car_purpose' => 'rent',
            'price_ranges' => [
                ['min_days' => 1, 'max_days' => null, 'price_per_day' => 50],
            ],
        ]);

        $response->assertJsonMissingValidationErrors('price_ranges.0.max_days');
    }
}
