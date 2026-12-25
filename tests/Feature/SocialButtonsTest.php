<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class SocialButtonsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_configured_providers_show_outside_local(): void
    {
        config(['services.google.client_id' => 'abc', 'services.github.client_id' => null, 'services.x.client_id' => null]);

        $html = $this->get('/login')->assertOk()->getContent();
        $this->assertStringContainsString('Continue with Google', $html);
        $this->assertStringNotContainsString('Continue with GitHub', $html);
        $this->assertStringNotContainsString('Continue with X', $html);
    }

    public function test_unconfigured_provider_link_explains_without_leaking_internals(): void
    {
        config(['services.github.client_id' => null]);

        $this->get('/auth/github/redirect')->assertRedirect('/login');
        $this->followingRedirects()->get('/auth/github/redirect')
            ->assertSee('sign-in isn’t available yet', false)
            ->assertDontSee('Add its keys');
    }

    public function test_sign_in_works_with_a_very_long_avatar_url(): void
    {
        config(['services.google.client_id' => 'abc']);
        $avatar = 'https://lh3.googleusercontent.com/a/'.str_repeat('x', 900);
        Socialite::fake('google', (new SocialiteUser)->map(['id' => '1', 'name' => 'Long Avatar', 'email' => 'long@example.com', 'avatar' => $avatar]));

        $this->get('/auth/google/callback')->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        $this->assertSame($avatar, auth()->user()->avatar);
        // SQLite ignores column lengths, so check the type MySQL enforces.
        $this->assertSame('text', Schema::getColumnType('users', 'avatar'));
    }
}
