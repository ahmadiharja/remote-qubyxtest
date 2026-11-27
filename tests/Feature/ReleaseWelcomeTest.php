<?php

namespace Tests\Feature;

use App\Support\ReleaseWelcome;
use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReleaseWelcomeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('release_welcome.enabled', true);
        config()->set('release_welcome.id', 'test-release');
        config()->set('release_welcome.starts_at', '2026-09-30T00:00:00+07:00');
        config()->set('release_welcome.duration_months', 1);
        CarbonImmutable::setTestNow('2026-10-01T00:00:00+07:00');

        Schema::create('release_welcome_dismissals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('release_id');
            $table->timestamp('dismissed_at');
            $table->unique(['user_id', 'release_id']);
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('release_welcome_dismissals');
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_announcement_expires_after_one_calendar_month(): void
    {
        $this->assertNull(ReleaseWelcome::active(CarbonImmutable::parse('2026-09-29T23:59:59+07:00')));
        $this->assertNotNull(ReleaseWelcome::active(CarbonImmutable::parse('2026-09-30T00:00:00+07:00')));
        $this->assertNotNull(ReleaseWelcome::active(CarbonImmutable::parse('2026-10-29T23:59:59+07:00')));
        $this->assertNull(ReleaseWelcome::active(CarbonImmutable::parse('2026-10-30T00:00:00+07:00')));
    }

    public function test_do_not_show_again_is_saved_for_the_account(): void
    {
        $this->withoutMiddleware([
            \App\Http\Middleware\EnsureActiveSession::class,
            \App\Http\Middleware\auth::class,
        ]);
        $this->withSession(['id' => 42]);

        $this->postJson(route('release-welcome.dismiss'), [
            'release_id' => 'test-release',
            'dont_show_again' => true,
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('release_welcome_dismissals', [
            'user_id' => 42,
            'release_id' => 'test-release',
        ]);
    }

    public function test_closing_without_opt_out_only_marks_the_current_session(): void
    {
        $this->withoutMiddleware([
            \App\Http\Middleware\EnsureActiveSession::class,
            \App\Http\Middleware\auth::class,
        ]);
        $this->withSession(['id' => 42]);

        $this->postJson(route('release-welcome.dismiss'), [
            'release_id' => 'test-release',
            'dont_show_again' => false,
        ])->assertOk();

        $this->assertDatabaseMissing('release_welcome_dismissals', [
            'user_id' => 42,
            'release_id' => 'test-release',
        ]);
        $this->assertTrue((bool) session()->get(ReleaseWelcome::sessionKey('test-release')));
    }
}
