<?php

namespace Botble\CarManager\Tests\Feature;

use Botble\Base\Supports\BaseTestCase;
use Botble\CarManager\Enums\CustomerStatusEnum;
use Botble\CarManager\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

class VendorRegistrationTest extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * Test that a new vendor registration sets the status to ACTIVATED.
     * This verifies fix #1: Vendor Registration Status
     */
    public function test_new_vendor_registration_sets_activated_status(): void
    {
        $response = $this->postJson(route('customer.register.post'), [
            'name' => 'John Vendor',
            'email' => 'vendor@example.com',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
            'phone' => '+1234567890',
            'is_vendor' => true,
            'agree_terms_and_policy' => 1,
        ]);

        // Allow for 404 if registration is disabled, otherwise check success
        if ($response->status() === 404) {
            $this->markTestSkipped('Customer registration is not enabled');
        }

        // Debug validation errors if present
        if ($response->status() === 422) {
            $errors = $response->json('errors');
            $this->fail('Validation errors: ' . json_encode($errors));
        }

        // Registration should succeed (might redirect or return success response)
        $status = $response->status();
        $this->assertTrue(
            in_array($status, [200, 302]),
            'Registration response status should be 302 (redirect) or 200 (success), got: ' . $status
        );

        // Verify vendor customer was created
        $customer = Customer::query()
            ->where('email', 'vendor@example.com')
            ->first();

        $this->assertNotNull($customer, 'Customer should be created after registration');
        $this->assertTrue($customer->is_vendor, 'Customer should be marked as vendor');
        $this->assertEquals(
            CustomerStatusEnum::ACTIVATED,
            $customer->status,
            'Newly registered vendor should have ACTIVATED status'
        );
    }

    /**
     * Test that a new non-vendor customer registration sets the status to ACTIVATED.
     * This verifies fix #1: Vendor Registration Status
     */
    public function test_new_customer_registration_sets_activated_status(): void
    {
        $response = $this->postJson(route('customer.register.post'), [
            'name' => 'Jane Customer',
            'email' => 'customer@example.com',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
            'phone' => '+9876543210',
            'is_vendor' => false,
            'agree_terms_and_policy' => 1,
        ]);

        // Allow for 404 if registration is disabled, otherwise check success
        if ($response->status() === 404) {
            $this->markTestSkipped('Customer registration is not enabled');
        }

        // Debug validation errors if present
        if ($response->status() === 422) {
            $errors = $response->json('errors');
            $this->fail('Validation errors: ' . json_encode($errors));
        }

        // Registration should succeed
        $status = $response->status();
        $this->assertTrue(
            in_array($status, [200, 302]),
            'Registration response status should be 302 (redirect) or 200 (success), got: ' . $status
        );

        // Verify customer was created
        $customer = Customer::query()
            ->where('email', 'customer@example.com')
            ->first();

        $this->assertNotNull($customer, 'Customer should be created after registration');
        $this->assertFalse($customer->is_vendor, 'Customer should not be marked as vendor');
        $this->assertEquals(
            CustomerStatusEnum::ACTIVATED,
            $customer->status,
            'Newly registered customer should have ACTIVATED status'
        );
    }

    /**
     * Test that password is properly hashed (not stored in plain text).
     */
    public function test_customer_password_is_hashed(): void
    {
        $plainPassword = 'SecurePassword123!';

        $response = $this->postJson(route('customer.register.post'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => $plainPassword,
            'password_confirmation' => $plainPassword,
            'phone' => '+1234567890',
            'agree_terms_and_policy' => 1,
        ]);

        // Skip if registration is disabled
        if ($response->status() === 404) {
            $this->markTestSkipped('Customer registration is not enabled');
        }

        // Debug validation errors if present
        if ($response->status() === 422) {
            $errors = $response->json('errors');
            $this->fail('Validation errors: ' . json_encode($errors));
        }

        $customer = Customer::query()->where('email', 'test@example.com')->first();

        $this->assertNotNull($customer);
        $this->assertTrue(
            Hash::check($plainPassword, $customer->password),
            'Password should be hashed'
        );
    }

    /**
     * Test that registration fails with invalid email.
     */
    public function test_registration_fails_with_invalid_email(): void
    {
        $response = $this->postJson(route('customer.register.post'), [
            'name' => 'Test User',
            'email' => 'invalid-email',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
            'agree_terms_and_policy' => 1,
        ]);

        if ($response->status() === 404) {
            $this->markTestSkipped('Customer registration is not enabled');
        }

        $response->assertJsonValidationErrors('email');

        $this->assertEquals(
            0,
            Customer::query()->where('email', 'invalid-email')->count(),
            'Invalid email should not create a customer'
        );
    }

    /**
     * Test that registration fails when email already exists.
     */
    public function test_registration_fails_with_duplicate_email(): void
    {
        // Create first customer
        Customer::query()->create([
            'name' => 'First User',
            'email' => 'duplicate@example.com',
            'password' => Hash::make('password'),
            'status' => CustomerStatusEnum::ACTIVATED,
        ]);

        // Try to register with same email
        $response = $this->postJson(route('customer.register.post'), [
            'name' => 'Second User',
            'email' => 'duplicate@example.com',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
            'agree_terms_and_policy' => 1,
        ]);

        if ($response->status() === 404) {
            $this->markTestSkipped('Customer registration is not enabled');
        }

        $response->assertJsonValidationErrors('email');

        $this->assertEquals(
            1,
            Customer::query()->where('email', 'duplicate@example.com')->count(),
            'Should only have one customer with duplicate email'
        );
    }

    /**
     * Test that registration requires password confirmation to match.
     */
    public function test_registration_fails_when_password_confirmation_not_matching(): void
    {
        $response = $this->postJson(route('customer.register.post'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'DifferentPassword456!',
            'agree_terms_and_policy' => 1,
        ]);

        if ($response->status() === 404) {
            $this->markTestSkipped('Customer registration is not enabled');
        }

        $response->assertJsonValidationErrors('password');

        $this->assertEquals(
            0,
            Customer::query()->where('email', 'test@example.com')->count(),
            'Mismatched password confirmation should not create customer'
        );
    }

    /**
     * Test that registered vendors have activated status by default.
     */
    public function test_vendor_registration_does_not_require_email_verification_to_activate(): void
    {
        $response = $this->postJson(route('customer.register.post'), [
            'name' => 'John Vendor Test',
            'email' => 'vendor-activation@example.com',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
            'phone' => '+1234567890',
            'is_vendor' => true,
            'agree_terms_and_policy' => 1,
        ]);

        if ($response->status() === 404) {
            $this->markTestSkipped('Customer registration is not enabled');
        }

        if ($response->status() === 422) {
            $errors = $response->json('errors');
            $this->fail('Validation errors: ' . json_encode($errors));
        }

        $customer = Customer::query()
            ->where('email', 'vendor-activation@example.com')
            ->first();

        $this->assertNotNull($customer, 'Vendor should be created after registration');

        // The key test: status should be ACTIVATED immediately, not pending email verification
        $this->assertEquals(
            CustomerStatusEnum::ACTIVATED,
            $customer->status,
            'Registered vendor should have ACTIVATED status immediately'
        );

        // Email verification status may vary depending on settings,
        // but the customer status should be activated regardless
    }
}
