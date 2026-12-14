<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SupabaseAdminAuthorizationTest extends TestCase
{
    private const USER_ENDPOINT = 'https://supabase.example.test/auth/v1/user';

    private const ADMIN_USER_ID = 'f520f938-84ba-4a86-bd94-b6d52af101df';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.supabase.url' => 'https://supabase.example.test',
            'services.supabase.key' => 'test-key',
            'services.supabase.admin_user_ids' => [self::ADMIN_USER_ID],
        ]);

        Http::preventStrayRequests();
    }

    public function test_admin_endpoint_requires_a_session(): void
    {
        Http::fake([self::USER_ENDPOINT => Http::response()]);

        $this->getJson('/api/admin/dashboard')->assertUnauthorized();

        Http::assertNothingSent();
    }

    public function test_admin_endpoint_rejects_an_invalid_session(): void
    {
        Http::fake([self::USER_ENDPOINT => Http::response([], 401)]);

        $this->withToken('invalid-session')->getJson('/api/admin/dashboard')->assertUnauthorized();
    }

    public function test_authenticated_non_admin_cannot_open_dashboard_or_create_products(): void
    {
        Http::fake([self::USER_ENDPOINT => Http::response([
            'id' => 'bb076897-4a95-43b1-8899-ddb7ccd19def',
        ])]);

        $this->withToken('user-session')->getJson('/api/admin/dashboard')->assertForbidden();
        $this->postJson('/api/admin/products')->assertForbidden();
    }

    public function test_allowlisted_user_can_open_the_dashboard_and_reach_product_validation(): void
    {
        Http::fake([self::USER_ENDPOINT => Http::response(['id' => self::ADMIN_USER_ID])]);

        $this->withToken('admin-session')
            ->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('user.id', self::ADMIN_USER_ID);

        $this->postJson('/api/admin/products')->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_no_users_get_admin_access_with_an_empty_allowlist(): void
    {
        config(['services.supabase.admin_user_ids' => []]);
        Http::fake([self::USER_ENDPOINT => Http::response(['id' => self::ADMIN_USER_ID])]);

        $this->withToken('user-session')->getJson('/api/admin/dashboard')->assertForbidden();
    }

    public function test_admin_access_is_denied_when_supabase_is_unavailable(): void
    {
        Http::fake([self::USER_ENDPOINT => Http::response([], 503)]);

        $this->withToken('admin-session')->getJson('/api/admin/dashboard')->assertServiceUnavailable();
    }
}
