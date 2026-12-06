<?php

use App\Models\User;
use App\Support\Alerts;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

beforeEach(fn () => config(['services.alerts.always' => true, 'services.alerts.email' => 'ops@example.test']));

test('alerts are sent for real errors and grouped', function () {
    $sent = [];
    Mail::shouldReceive('raw')->andReturnUsing(function ($text, $callback) use (&$sent) {
        $sent[] = $text;
    });

    $fail = fn () => new RuntimeException('Kaboom');
    Alerts::exception($fail());
    Alerts::exception($fail()); // the same error from the same place: grouped
    Alerts::exception(new NotFoundHttpException);
    Alerts::exception(ValidationException::withMessages(['a' => 'b']));

    expect($sent)->toHaveCount(1)->and($sent[0])->toContain('Kaboom');
});

test('the hourly check reports missing backups', function () {
    $sent = [];
    Mail::shouldReceive('raw')->andReturnUsing(function ($text) use (&$sent) {
        $sent[] = $text;
    });
    config(['backup.path' => sys_get_temp_dir() . '/bw-empty-' . uniqid()]);

    $problems = Alerts::checkHealth();

    expect(collect($problems)->contains(fn ($p) => str_contains($p, 'No database backup')))->toBeTrue();
});

test('alerts go to the admins when no alert email is set', function () {
    config(['services.alerts.email' => null]);
    User::factory()->create(['is_admin' => true, 'email' => 'boss@example.test']);
    $to = [];
    Mail::shouldReceive('raw')->andReturnUsing(function ($text, $callback) use (&$to) {
        $message = Mockery::mock();
        $message->shouldReceive('to')->andReturnUsing(function ($address) use (&$to, $message) {
            $to[] = $address;

            return $message;
        });
        $message->shouldReceive('subject')->andReturnSelf();
        $callback($message);
    });

    Alerts::exception(new LogicException('Oops'));

    expect($to)->toBe(['boss@example.test']);
});
