<?php

namespace Tests\Feature;

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_geolocation_is_allowed_for_own_origin_only(): void
    {
        $response = (new SecurityHeaders)->handle(Request::create('/'), fn () => new Response('ok'));

        $policy = $response->headers->get('Permissions-Policy');
        $this->assertStringContainsString('geolocation=(self)', $policy);
        $this->assertStringNotContainsString('geolocation=()', $policy);
        $this->assertStringContainsString('camera=()', $policy);
    }
}
