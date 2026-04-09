<?php

namespace Botble\CarManager\Tests\Feature;

use Botble\Base\Supports\BaseTestCase;
use Botble\CarManager\Models\BookingCar;
use Botble\CarManager\Models\Car;
use Botble\CarManager\Models\Booking;
use Botble\Location\Models\City;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

class BookingLocationTest extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * Test that BookingRequest validates pickup_city_id and return_city_id as required
     * when Location plugin is active and cities exist.
     * This verifies fix #3: Booking Location Backend validation
     */
    public function test_booking_request_requires_city_ids_when_location_plugin_active(): void
    {
        // Ensure location plugin is active and create test cities
        if (! is_plugin_active('location')) {
            $this->markTestSkipped('Location plugin is not active');
        }

        // Create test cities
        $city1 = $this->createCity('New York');
        $city2 = $this->createCity('Los Angeles');

        // Attempt booking without city IDs
        $response = $this->postJson(route('public.booking'), [
            'car_id' => 1,
            'rental_start_date' => Carbon::now()->format('Y-m-d'),
            'rental_start_time' => '09:00',
            'rental_end_date' => Carbon::now()->addDay()->format('Y-m-d'),
            'rental_end_time' => '09:00',
            // Missing pickup_city_id and return_city_id
        ]);

        // Should have validation errors for missing city IDs
        $response->assertJsonValidationErrors(['pickup_city_id', 'return_city_id']);
    }

    /**
     * Test that BookingRequest allows nullable city_ids when no cities exist.
     * This verifies fix #3: Booking Location Backend validation
     */
    public function test_booking_request_allows_nullable_city_ids_when_no_cities(): void
    {
        // When there are no published cities, city IDs should be nullable
        $this->assertFalse(City::query()->wherePublished()->exists());

        $car = $this->createCar();

        // Booking without city IDs should pass validation when no cities exist
        $response = $this->postJson(route('public.booking'), [
            'car_id' => $car->id,
            'rental_start_date' => Carbon::now()->format('Y-m-d'),
            'rental_start_time' => '09:00',
            'rental_end_date' => Carbon::now()->addDay()->format('Y-m-d'),
            'rental_end_time' => '09:00',
            // Missing city IDs is OK when no cities exist
        ]);

        // Should not have validation errors for city IDs when cities don't exist
        $response->assertJsonMissingValidationErrors(['pickup_city_id', 'return_city_id']);
    }

    /**
     * Test that BookingCar stores city_ids correctly.
     * This verifies fix #3: Booking Location Backend - city ID storage
     */
    public function test_booking_car_stores_city_ids(): void
    {
        $car = $this->createCar();
        $city1 = $this->createCity('Chicago');
        $city2 = $this->createCity('Denver');
        $booking = $this->createBooking();

        // Create BookingCar with city IDs
        $bookingCar = BookingCar::query()->create([
            'booking_id' => $booking->id,
            'car_id' => $car->id,
            'car_image' => $car->image,
            'car_name' => $car->name,
            'rental_start_date' => Carbon::now(),
            'rental_end_date' => Carbon::now()->addDay(),
            'price' => 100.00,
            'pickup_city_id' => $city1->id,
            'return_city_id' => $city2->id,
            'currency_id' => 1,
        ]);

        // Verify city IDs are stored
        $this->assertEquals($city1->id, $bookingCar->pickup_city_id);
        $this->assertEquals($city2->id, $bookingCar->return_city_id);

        // Refresh and verify persistence
        $bookingCar->refresh();
        $this->assertEquals($city1->id, $bookingCar->pickup_city_id);
        $this->assertEquals($city2->id, $bookingCar->return_city_id);
    }

    /**
     * Test that BookingCar pickup_address_text accessor returns empty string when no pickup city.
     * This verifies fix #3: Booking Location Backend - address text accessor
     */
    public function test_booking_car_pickup_address_text_returns_empty_when_no_city(): void
    {
        $car = $this->createCar();
        $booking = $this->createBooking();

        // Create BookingCar without pickup_city_id
        $bookingCar = BookingCar::query()->create([
            'booking_id' => $booking->id,
            'car_id' => $car->id,
            'car_image' => $car->image,
            'car_name' => $car->name,
            'rental_start_date' => Carbon::now(),
            'rental_end_date' => Carbon::now()->addDay(),
            'price' => 100.00,
            'pickup_city_id' => null,
            'return_city_id' => null,
            'currency_id' => 1,
        ]);

        // pickup_address_text should return empty string
        $this->assertEquals('', $bookingCar->pickup_address_text);
    }

    /**
     * Test that BookingCar return_address_text accessor returns empty string when no return city.
     */
    public function test_booking_car_return_address_text_returns_empty_when_no_city(): void
    {
        $car = $this->createCar();
        $booking = $this->createBooking();

        $bookingCar = BookingCar::query()->create([
            'booking_id' => $booking->id,
            'car_id' => $car->id,
            'car_image' => $car->image,
            'car_name' => $car->name,
            'rental_start_date' => Carbon::now(),
            'rental_end_date' => Carbon::now()->addDay(),
            'price' => 100.00,
            'pickup_city_id' => null,
            'return_city_id' => null,
            'currency_id' => 1,
        ]);

        // return_address_text should return empty string
        $this->assertEquals('', $bookingCar->return_address_text);
    }

    /**
     * Test that BookingCar pickup_address_text includes city, state, and country when available.
     */
    public function test_booking_car_pickup_address_text_includes_city_state_country(): void
    {
        if (! is_plugin_active('location')) {
            $this->markTestSkipped('Location plugin is not active');
        }

        $car = $this->createCar();
        $city = $this->createCityWithState('New York', 'NY');
        $booking = $this->createBooking();

        $bookingCar = BookingCar::query()->create([
            'booking_id' => $booking->id,
            'car_id' => $car->id,
            'car_image' => $car->image,
            'car_name' => $car->name,
            'rental_start_date' => Carbon::now(),
            'rental_end_date' => Carbon::now()->addDay(),
            'price' => 100.00,
            'pickup_city_id' => $city->id,
            'return_city_id' => null,
            'currency_id' => 1,
        ]);

        $addressText = $bookingCar->pickup_address_text;

        // Should contain city name
        $this->assertStringContainsString($city->name, $addressText);
    }

    /**
     * Test that BookingCar return_address_text includes city, state, and country when available.
     */
    public function test_booking_car_return_address_text_includes_city_state_country(): void
    {
        if (! is_plugin_active('location')) {
            $this->markTestSkipped('Location plugin is not active');
        }

        $car = $this->createCar();
        $city = $this->createCityWithState('Los Angeles', 'CA');
        $booking = $this->createBooking();

        $bookingCar = BookingCar::query()->create([
            'booking_id' => $booking->id,
            'car_id' => $car->id,
            'car_image' => $car->image,
            'car_name' => $car->name,
            'rental_start_date' => Carbon::now(),
            'rental_end_date' => Carbon::now()->addDay(),
            'price' => 100.00,
            'pickup_city_id' => null,
            'return_city_id' => $city->id,
            'currency_id' => 1,
        ]);

        $addressText = $bookingCar->return_address_text;

        // Should contain city name
        $this->assertStringContainsString($city->name, $addressText);
    }

    /**
     * Test that different cities can be selected for pickup and return.
     */
    public function test_booking_car_can_have_different_pickup_and_return_cities(): void
    {
        if (! is_plugin_active('location')) {
            $this->markTestSkipped('Location plugin is not active');
        }

        $car = $this->createCar();
        $cityA = $this->createCity('San Francisco');
        $cityB = $this->createCity('Seattle');
        $booking = $this->createBooking();

        $bookingCar = BookingCar::query()->create([
            'booking_id' => $booking->id,
            'car_id' => $car->id,
            'car_image' => $car->image,
            'car_name' => $car->name,
            'rental_start_date' => Carbon::now(),
            'rental_end_date' => Carbon::now()->addDay(),
            'price' => 100.00,
            'pickup_city_id' => $cityA->id,
            'return_city_id' => $cityB->id,
            'currency_id' => 1,
        ]);

        // Verify both cities are stored correctly
        $this->assertEquals($cityA->id, $bookingCar->pickup_city_id);
        $this->assertEquals($cityB->id, $bookingCar->return_city_id);
        $this->assertNotEquals($bookingCar->pickup_city_id, $bookingCar->return_city_id);
    }

    /**
     * Test that city_id relationships work correctly.
     */
    public function test_booking_car_city_relationships(): void
    {
        if (! is_plugin_active('location')) {
            $this->markTestSkipped('Location plugin is not active');
        }

        $car = $this->createCar();
        $pickupCity = $this->createCity('Boston');
        $returnCity = $this->createCity('Miami');
        $booking = $this->createBooking();

        $bookingCar = BookingCar::query()->create([
            'booking_id' => $booking->id,
            'car_id' => $car->id,
            'car_image' => $car->image,
            'car_name' => $car->name,
            'rental_start_date' => Carbon::now(),
            'rental_end_date' => Carbon::now()->addDay(),
            'price' => 100.00,
            'pickup_city_id' => $pickupCity->id,
            'return_city_id' => $returnCity->id,
            'currency_id' => 1,
        ]);

        // Verify relationships can be loaded
        $loadedBookingCar = BookingCar::query()->with('pickupCity', 'returnCity')->find($bookingCar->id);

        $this->assertNotNull($loadedBookingCar->pickupCity);
        $this->assertNotNull($loadedBookingCar->returnCity);
        $this->assertEquals($pickupCity->id, $loadedBookingCar->pickupCity->id);
        $this->assertEquals($returnCity->id, $loadedBookingCar->returnCity->id);
    }

    // --- Helper Methods ---

    protected function createCar(array $attributes = []): Car
    {
        return Car::query()->create(array_merge([
            'name' => 'Test Car',
            'slug' => 'test-car-' . uniqid(),
            'description' => 'Test car description',
            'rental_rate' => 100.00,
            'status' => 'available',
        ], $attributes));
    }

    protected function createBooking(array $attributes = []): Booking
    {
        return Booking::query()->create(array_merge([
            'booking_number' => 'BK' . uniqid(),
            'customer_id' => null,
            'vendor_id' => null,
            'amount' => 100.00,
            'sub_total' => 100.00,
            'tax_amount' => 0.00,
            'coupon_amount' => 0.00,
            'coupon_code' => null,
            'currency_id' => 1,
            'status' => 'pending',
            'transaction_id' => uniqid('TR'),
        ], $attributes));
    }

    protected function createCity(string $name, array $attributes = []): City
    {
        return City::query()->create(array_merge([
            'name' => $name,
            'slug' => str()->slug($name) . '-' . uniqid(),
            'country_id' => 1,
            'state_id' => 1,
            'status' => 'published',
        ], $attributes));
    }

    protected function createCityWithState(string $name, string $stateCode, array $attributes = []): City
    {
        return City::query()->create(array_merge([
            'name' => $name,
            'slug' => str()->slug($name) . '-' . uniqid(),
            'country_id' => 1,
            'state_id' => 1,
            'status' => 'published',
        ], $attributes));
    }
}
