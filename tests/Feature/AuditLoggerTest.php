<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Court;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLoggerTest extends TestCase
{
    use RefreshDatabase;

    protected function seedCourt(): Court
    {
        return Court::factory()->create(['name' => 'Court A', 'type' => 'indoor']);
    }

    public function test_log_with_admin_actor_court_subject_before_after(): void
    {
        $service = app(AuditLogger::class);

        $admin = User::factory()->admin()->create();
        $court = Court::factory()->create(['name' => 'Court B', 'type' => 'outdoor']);

        $before = ['status' => 'pending'];
        $after = ['status' => 'confirmed'];

        $auditLog = $service->log($admin, 'settings_updated', $court, $before, $after);

        // Verify audit log was persisted
        self::assertInstanceOf(AuditLog::class, $auditLog);
        self::assertEquals($admin->id, $auditLog->user_id);
        self::assertEquals('settings_updated', $auditLog->action);
        self::assertEquals('App\Models\Court', $auditLog->subject_type);
        self::assertEquals($court->id, $auditLog->subject_id);
        self::assertEquals($before, $auditLog->before_json);
        self::assertEquals($after, $auditLog->after_json);

        // Verify exact record count
        self::assertCount(1, AuditLog::all());
    }

    public function test_log_with_null_actor(): void
    {
        $service = app(AuditLogger::class);

        $court = $this->seedCourt();

        $auditLog = $service->log(null, 'court_created', $court);

        // Should not throw errors
        self::assertInstanceOf(AuditLog::class, $auditLog);
        self::assertNull($auditLog->user_id);
        self::assertEquals('App\Models\Court', $auditLog->subject_type);
        self::assertEquals($court->id, $auditLog->subject_id);
        self::assertNull($auditLog->before_json);
        self::assertNull($auditLog->after_json);
    }

    public function test_log_with_null_before_and_after(): void
    {
        $service = app(AuditLogger::class);

        $admin = User::factory()->admin()->create();
        $court = $this->seedCourt();

        $auditLog = $service->log($admin, 'court_archived', $court, null, null);

        // Should not throw errors
        self::assertInstanceOf(AuditLog::class, $auditLog);
        self::assertEquals($admin->id, $auditLog->user_id);
        self::assertEquals('App\Models\Court', $auditLog->subject_type);
        self::assertEquals($court->id, $auditLog->subject_id);
        self::assertNull($auditLog->before_json);
        self::assertNull($auditLog->after_json);
    }

    public function test_log_persists_exact_json_fields(): void
    {
        $service = app(AuditLogger::class);

        $admin = User::factory()->admin()->create();
        $court = Court::factory()->create(['name' => 'Court C', 'type' => 'indoor']);

        $before = ['name' => 'Old Name', 'type' => 'indoor'];
        $after = ['name' => 'New Name', 'type' => 'outdoor'];

        $service->log($admin, 'court_renamed', $court, $before, $after);

        $auditLog = AuditLog::firstWhere('action', 'court_renamed');

        self::assertEquals($before, $auditLog->before_json);
        self::assertEquals($after, $auditLog->after_json);
        self::assertEquals($admin->id, $auditLog->user_id);
        self::assertEquals($court->id, $auditLog->subject_id);
    }
}
