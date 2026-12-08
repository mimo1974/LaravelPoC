<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_is_optional_and_not_unique(): void
    {
        User::factory()->create(['email' => null]);
        User::factory()->count(2)->create(['email' => 'x@example.com']);

        $this->assertDatabaseCount('users', 3);
    }

    public function test_provider_identity_is_unique(): void
    {
        $user = User::factory()->create();
        $user->socialAccounts()->create(['provider' => 'github', 'provider_user_id' => '1']);

        $this->expectException(UniqueConstraintViolationException::class);
        $user->socialAccounts()->create(['provider' => 'github', 'provider_user_id' => '1']);
    }
}
