<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SocialLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    /** @param  array<string, mixed>  $attributes */
    private function fakeUser(string $provider, array $attributes = []): void
    {
        Socialite::fake($provider, (new SocialiteUser)->map([
            'id' => '42', 'name' => 'Ada', 'nickname' => 'ada', 'email' => 'ada@example.com', ...$attributes,
        ]));
    }

    /** @return array<string, array{string}> */
    public static function providers(): array
    {
        return ['google' => ['google'], 'github' => ['github'], 'facebook' => ['facebook']];
    }

    #[DataProvider('providers')]
    public function test_first_login_creates_user(string $provider): void
    {
        $this->fakeUser($provider);

        $this->get("/auth/{$provider}/callback")->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('social_accounts', ['provider' => $provider, 'provider_user_id' => '42']);
        $this->get('/dashboard')->assertOk()->assertSee('Ada');
    }

    public function test_repeat_login_reuses_user(): void
    {
        $this->fakeUser('github');

        $this->get('/auth/github/callback');
        $this->get('/auth/github/callback')->assertRedirect('/dashboard');

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('social_accounts', 1);
    }

    public function test_same_email_other_provider_creates_second_user(): void
    {
        $this->fakeUser('github');
        $this->fakeUser('google');

        $this->get('/auth/github/callback');
        $this->get('/auth/google/callback');

        $this->assertDatabaseCount('users', 2);
    }

    public function test_missing_name_falls_back_to_nickname_then_user(): void
    {
        $this->fakeUser('github', ['name' => null]);
        $this->fakeUser('google', ['name' => null, 'nickname' => null]);

        $this->get('/auth/github/callback');
        $this->get('/auth/google/callback');

        $this->assertSame(['ada', 'User'], User::orderBy('id')->pluck('name')->all());
    }

    public function test_cancelled_consent_returns_home(): void
    {
        $this->get('/auth/github/callback?error=access_denied')
            ->assertRedirect('/')->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_invalid_state_returns_home(): void
    {
        Socialite::fake('github', fn () => throw new InvalidStateException);

        $this->get('/auth/github/callback')->assertRedirect('/')->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_unknown_provider_is_not_found(): void
    {
        $this->get('/auth/myspace/redirect')->assertNotFound();
        $this->get('/auth/myspace/callback')->assertNotFound();
    }

    public function test_redirect_goes_to_provider(): void
    {
        config(['services.github.client_id' => 'id']);

        $this->assertStringStartsWith(
            'https://github.com/login/oauth/authorize',
            (string) $this->get('/auth/github/redirect')->headers->get('Location'),
        );
    }

    public function test_landing_page_offers_all_providers(): void
    {
        $this->get('/')->assertOk()->assertSee([
            route('auth.redirect', 'google'), route('auth.redirect', 'github'), route('auth.redirect', 'facebook'),
        ]);
    }

    public function test_dashboard_requires_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/');
    }

    public function test_logout(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }
}
