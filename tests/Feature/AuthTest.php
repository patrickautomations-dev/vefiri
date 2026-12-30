<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_pages_render(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSeeText('Welcome back')
            ->assertSee('property="og:image" content="'.asset('images/vefiri-logo.jpeg').'"', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSeeText('Create your account')
            ->assertSeeText('Phone number')
            ->assertSee('name="phone"', false);

        $this->get(route('register', ['type' => 'vendor']))
            ->assertOk()
            ->assertSeeText('Become a verified vendor');
    }

    public function test_a_user_can_register_from_the_modal(): void
    {
        $response = $this->postJson(route('register.store'), [
            'name' => 'Ada Okafor',
            'email' => 'ada@example.com',
            'phone' => '08012345678',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertOk();
        $response->assertJsonPath('redirect', route('home'));
        $this->assertAuthenticated();

        $this->assertDatabaseHas('users', [
            'name' => 'Ada Okafor',
            'email' => 'ada@example.com',
            'phone' => '08012345678',
        ]);
    }

    public function test_phone_number_is_required_during_registration(): void
    {
        $this->postJson(route('register.store'), [
            'name' => 'Ada Okafor',
            'email' => 'ada@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone');

        $this->assertGuest();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidPhoneNumbers(): array
    {
        return [
            'letters' => ['not-a-phone'],
            'too short' => ['12345'],
            'symbols' => ['08012@#$678'],
        ];
    }

    #[DataProvider('invalidPhoneNumbers')]
    public function test_invalid_phone_numbers_are_rejected_during_registration(string $phone): void
    {
        $this->postJson(route('register.store'), [
            'name' => 'Ada Okafor',
            'email' => 'ada@example.com',
            'phone' => $phone,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_a_user_can_sign_in(): void
    {
        User::factory()->create([
            'email' => 'ada@example.com',
            'password' => 'password123',
        ]);

        $response = $this->postJson(route('login.store'), [
            'email' => 'ada@example.com',
            'password' => 'password123',
        ]);

        $response->assertOk();
        $response->assertJsonPath('redirect', route('home'));
        $this->assertAuthenticated();
    }

    public function test_invalid_credentials_return_validation_errors(): void
    {
        User::factory()->create(['email' => 'ada@example.com']);

        $response = $this->postJson(route('login.store'), [
            'email' => 'ada@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('email');
        $this->assertGuest();
    }
}
