<?php

use App\Models\User;
use App\Support\RecentErrors;

test('only admins see the dashboard, and they can find and suspend readers', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $reader = User::factory()->create(['name' => 'Rita Reader']);

    $this->actingAs($reader)->get(route('admin.index'))->assertForbidden();
    $this->actingAs($reader)->post(route('admin.users.suspend', $admin))->assertForbidden();

    $this->actingAs($admin)->get(route('admin.index'))->assertOk()
        ->assertSee('Server health')->assertSee('Last 14 days')->assertSee('Rita Reader');
    $this->actingAs($admin)->get(route('admin.index', ['q' => 'Rita']))->assertOk()->assertSee('Readers matching');

    $this->actingAs($admin)->post(route('admin.users.suspend', $reader), ['reason' => 'Posting spam links'])->assertRedirect();
    expect($reader->fresh()->suspended_at)->not->toBeNull();
    $this->actingAs($admin)->post(route('admin.users.suspend', $reader));
    expect($reader->fresh()->suspended_at)->toBeNull();

    // Admins can't be suspended from here.
    $other = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin)->post(route('admin.users.suspend', $other))->assertStatus(422);
});

test('the dashboard shows recent errors from the log and when backups last ran', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $log = storage_path('logs/laravel-test-errors.log');
    RecentErrors::$glob = $log;
    file_put_contents($log, '[' . now()->subHour()->format('Y-m-d H:i:s') . '] testing.ERROR: Something broke in the reader {"exception":"..."}' . PHP_EOL
        . '[' . now()->subDays(3)->format('Y-m-d H:i:s') . '] testing.ERROR: An old problem' . PHP_EOL);

    $this->actingAs($admin)->get(route('admin.index'))->assertOk()
        ->assertSee('Recent errors')->assertSee('Something broke in the reader')->assertDontSee('An old problem')
        ->assertSee('Backups');
    unlink($log);
    RecentErrors::$glob = null;
});

test('admins can page through every reader and download them all as a CSV', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    User::factory()->count(55)->create();
    $sneaky = User::factory()->create(['name' => '=HYPERLINK("http://evil.test")']);
    $reader = User::factory()->create();

    $this->actingAs($admin)->get(route('admin.index'))->assertOk()
        ->assertSee('All readers')->assertSee('58')->assertSee('page=2', false);
    $this->actingAs($admin)->get(route('admin.index', ['page' => 2]))->assertOk();

    $csv = $this->actingAs($admin)->get(route('admin.users.export'))->assertOk()->streamedContent();
    expect(substr_count($csv, "\n"))->toBe(59) // header + 58 readers
        ->and($csv)->toContain($reader->email)
        ->and($csv)->toContain("'=HYPERLINK")
        ->and($csv)->not->toContain(',=HYPERLINK');

    $this->actingAs($reader)->get(route('admin.users.export'))->assertForbidden();
});
