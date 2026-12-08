<?php

use App\Models\User;
use App\Support\Acorns;
use App\Support\Season;
use App\Support\ShelfStyle;
use Illuminate\Support\Carbon;

beforeEach(fn () => config(['bookworm.christmas.force' => null]));

test('the season runs from December into January, and counts down to its end', function () {
    expect(Season::isChristmas(Carbon::parse('2026-11-30')))->toBeFalse()
        ->and(Season::isChristmas(Carbon::parse('2026-12-01')))->toBeTrue()
        ->and(Season::isChristmas(Carbon::parse('2027-01-10 23:00')))->toBeTrue()
        ->and(Season::isChristmas(Carbon::parse('2027-01-11')))->toBeFalse()
        ->and(Season::christmasEnds(Carbon::parse('2026-12-08'))->toDateTimeString())->toBe('2027-01-10 23:59:59')
        ->and(Season::christmasEnds(Carbon::parse('2027-01-05'))->toDateTimeString())->toBe('2027-01-10 23:59:59')
        ->and(Season::christmasEnds(Carbon::parse('2026-07-01')))->toBeNull()
        ->and(Season::christmasStarts(Carbon::parse('2026-07-01'))->toDateString())->toBe('2026-12-01')
        ->and(Season::christmasStarts(Carbon::parse('2027-01-05'))->toDateString())->toBe('2027-12-01');
});

test('in season the site dresses up and the Christmas things count down', function () {
    $this->travelTo(Carbon::parse('2026-12-08 12:00'));
    $me = User::factory()->create(['acorns' => 1000]);

    $this->get('/')->assertOk()->assertSee('data-festive="christmas"', false)->assertSee('festive-snow', false);
    $this->actingAs($me)->get(route('shop.index'))->assertOk()->assertSee('data-countdown', false)->assertSeeText('Christmas only');

    $this->post(route('shelf.style'), ['style' => 'christmas']);
    expect(ShelfStyle::for($me->fresh())['key'])->toBe('christmas');
});

test('out of season the Christmas things are packed away, not lost', function () {
    $me = User::factory()->create(['acorns' => 1000, 'shelf_style' => 'christmas']);
    $me->decorations()->create(['item' => 'snow', 'enabled' => true]);
    $this->travelTo(Carbon::parse('2027-07-01 12:00'));

    // Their shelf shows the tree for now, and the snow set is put away.
    expect(ShelfStyle::for($me)['key'])->toBe('tree')
        ->and(Acorns::enabled($me))->not->toContain('snow')
        ->and($me->fresh()->shelf_style)->toBe('christmas');

    $this->actingAs($me)->get('/')->assertOk()->assertDontSee('data-festive', false)->assertDontSee('festive-snow', false);
    $this->get(route('shop.index'))->assertOk()->assertSeeText('Back on 1 December')->assertSeeText('packed away until Christmas');

    // It can't be picked again until December.
    $me->forceFill(['shelf_style' => 'wall'])->save();
    $this->post(route('shelf.style'), ['style' => 'christmas']);
    expect($me->fresh()->shelf_style)->toBe('wall');

    // Next December it's all back.
    $this->travelTo(Carbon::parse('2027-12-02 12:00'));
    expect(Acorns::enabled($me))->toContain('snow');
});
