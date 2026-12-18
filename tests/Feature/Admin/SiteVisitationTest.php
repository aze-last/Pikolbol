<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Overview;
use App\Models\PageView;
use App\Models\User;
use Database\Seeders\VenueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class SiteVisitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_record_hashed_page_views_while_admin_and_bots_are_ignored(): void
    {
        $this->seed(VenueSeeder::class);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->get('/')
            ->assertOk();

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->get(route('customer.book'))
            ->assertOk();

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.20'])
            ->get('/')
            ->assertOk();

        // Bot user-agent should be ignored
        $this->withHeaders(['User-Agent' => 'Googlebot/2.1'])
            ->get('/')
            ->assertOk();

        // Admin route should not be tracked
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        $this->assertSame(3, PageView::query()->count());
        $this->assertSame(2, PageView::query()->where('path', '/')->count());
        $this->assertSame(1, PageView::query()->where('path', '/book')->count());
        $this->assertFalse(PageView::query()->where('path', 'like', '/admin%')->exists());

        // Raw IP must never be stored
        $hashes = PageView::query()->pluck('visitor_hash')->all();
        foreach ($hashes as $hash) {
            $this->assertSame(64, strlen($hash));
            $this->assertStringNotContainsString('203.0.113', $hash);
        }

        Cache::flush();

        Livewire::actingAs($admin)
            ->test(Overview::class)
            ->assertSee('Site Visitation (7D)')
            ->assertSee('Unique Visitors')
            ->assertSee('Total Page Views')
            ->assertSee('/book');
    }
}
