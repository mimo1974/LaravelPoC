<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    public function test_oauth_redirect_uri_uses_https_behind_the_proxy(): void
    {
        config(['services.facebook.client_id' => 'id']);

        $location = (string) $this->get('http://localhost:8000/auth/facebook/redirect', ['X-Forwarded-Proto' => 'https'])
            ->headers->get('Location');

        $this->assertStringContainsString(urlencode('https://localhost:8000/auth/facebook/callback'), $location);
    }
}
