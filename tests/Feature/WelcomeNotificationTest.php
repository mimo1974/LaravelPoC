<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\WelcomeNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use RuntimeException;
use Tests\TestCase;

class WelcomeNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function fakeUser(?string $email): void
    {
        Socialite::fake('github', (new SocialiteUser)->map(['id' => '42', 'name' => 'Ada', 'email' => $email]));
    }

    public function test_sent_once_on_first_login_only(): void
    {
        Notification::fake();
        $this->fakeUser('ada@example.com');

        $this->get('/auth/github/callback');
        $this->get('/auth/github/callback');

        Notification::assertSentToTimes(User::sole(), WelcomeNotification::class, 1);
    }

    public function test_not_sent_without_email(): void
    {
        Notification::fake();
        $log = Log::spy();
        $this->fakeUser(null);

        $this->get('/auth/github/callback')->assertRedirect('/dashboard');

        Notification::assertNothingSent();
        $log->shouldHaveReceived('info')->once();
    }

    public function test_login_survives_broker_failure(): void
    {
        Exceptions::fake();
        Notification::shouldReceive('send')->once()->andThrow(new RuntimeException('broker down'));
        $this->fakeUser('ada@example.com');

        $this->get('/auth/github/callback')->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        Exceptions::assertReported(RuntimeException::class);
    }

    public function test_is_queued(): void
    {
        $this->assertInstanceOf(ShouldQueue::class, new WelcomeNotification);
    }
}
