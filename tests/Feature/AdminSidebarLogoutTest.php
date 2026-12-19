<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSidebarLogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_avatar_and_logout_render_in_sidebar_not_top_header(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Elena Cruz',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertOk();

        $html = $response->getContent();

        $this->assertMatchesRegularExpression('/<aside[^>]*id="admin-drawer".*?<\/aside>/s', $html);
        preg_match('/<aside[^>]*id="admin-drawer".*?<\/aside>/s', $html, $asideMatch);
        $asideHtml = $asideMatch[0] ?? '';

        preg_match('/<header[^>]*>.*?<\/header>/s', $html, $headerMatch);
        $headerHtml = $headerMatch[0] ?? '';

        $this->assertStringContainsString('Elena Cruz', $asideHtml);
        $this->assertStringContainsString('My Profile', $asideHtml);
        $this->assertStringContainsString('View player site', $asideHtml);
        $this->assertStringContainsString('action="'.route('logout').'"', $asideHtml);
        $this->assertStringContainsString('Log out', $asideHtml);

        $this->assertStringNotContainsString('Elena Cruz', $headerHtml);
        $this->assertStringNotContainsString('action="'.route('logout').'"', $headerHtml);
        $this->assertStringNotContainsString('Log out', $headerHtml);
    }

    public function test_admin_logout_redirects_to_admin_login_and_clears_session(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('logout'));

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_staff_logout_redirects_to_staff_login_and_clears_session(): void
    {
        $staff = User::factory()->staff()->create();

        $response = $this->actingAs($staff)->post(route('logout'));

        $response->assertRedirect(route('staff.login'));
        $this->assertGuest();
    }
}
