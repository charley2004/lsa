<?php

namespace Tests\Feature;

use App\Filament\Pages\Staking as StakingPage;
use App\Models\AccumulatorBundle;
use App\Models\Prediction;
use App\Models\StakeSetting;
use App\Models\StakeSlip;
use App\Models\User;
use App\Services\Staking;
use Carbon\Carbon;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class StakingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-24 08:05:00'); // 09:05 Lagos
        config(['lsa.staking_bot_token' => 'test-token', 'lsa.staking_chat_id' => '1']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** $n Confident picks at these odds, likeliest first, kicking off from 13:05 Lagos. */
    private function picks(int $n, float $odds, array $with = []): Collection
    {
        return collect(range(1, $n))->map(fn ($i) => Prediction::factory()->create($with + [
            'verdict' => 'confident_pick', 'model_version' => 'v2-test', 'odds' => $odds,
            'predicted_probability' => 0.95 - $i / 100, 'kickoff' => now()->addHours(4)->addMinutes($i),
        ]));
    }

    private function sync(): void
    {
        app(Staking::class)->run();
    }

    private function slips(string $type): Collection
    {
        return StakeSlip::with('legs')->where('type', $type)->orderBy('slip_number')->get();
    }

    private function settle(iterable $picks, ?bool $hit = true): void
    {
        foreach ($picks as $p) {
            $p->update(['settled_at' => now(), 'hit' => $hit]);
        }
    }

    /* ---------------------------------------------------------------- building */

    public function test_banker_needs_three_picks_and_adds_a_fourth_below_2_00(): void
    {
        foreach ([[2, 1.50, 0], [3, 1.27, 3], [4, 1.27, 3], [4, 1.20, 4], [3, 1.20, 3]] as [$n, $odds, $legs]) {
            StakeSlip::query()->delete();
            Prediction::query()->delete();
            $this->picks($n, $odds);
            $this->sync();
            $this->assertSame($legs, (int) $this->slips('banker_2')->first()?->legs->count(), "$n picks at $odds");
        }
        $this->assertSame(5000, $this->slips('banker_2')->first()->stake);
    }

    public function test_two_five_odds_slips_never_share_a_match_and_both_reach_5(): void
    {
        $this->picks(20, 1.23); // 4 for the banker, then 1.23^8 = 5.24, so 8 legs each
        $this->sync();

        $fives = $this->slips('odds_5');
        $this->assertCount(2, $fives);
        $this->assertSame([8, 8], $fives->map(fn ($s) => $s->legs->count())->all());
        $this->assertSame([5.24, 5.24], $fives->pluck('combined_odds')->all());
        $this->assertEmpty($fives[0]->legs->pluck('id')->intersect($fives[1]->legs->pluck('id')));
        $this->assertSame(7000, (int) StakeSlip::sum('stake'));
    }

    public function test_too_few_picks_gives_one_slip_or_none(): void
    {
        $this->picks(11, 1.23); // 4 for the banker, 7 left: 4.26
        $this->sync();
        $this->assertCount(0, $this->slips('odds_5'));

        $this->picks(1, 1.23);
        $this->sync();
        $this->assertCount(1, $this->slips('odds_5'));
    }

    public function test_only_bookable_picks_of_today_from_noon_are_used(): void
    {
        $this->picks(20, 1.30, ['verdict' => 'no_confident_pick']);
        $this->picks(20, 1.30, ['model_version' => 'v3-wide-test', 'market' => '1 to 4 goals in the match']);
        $this->picks(20, 1.30, ['kickoff' => '2026-12-24 10:30:00']); // 11:30 Lagos
        $this->picks(20, 1.30, ['kickoff' => '2026-12-25 15:00:00']);
        $this->picks(20, 1.30, ['odds' => null]);
        $this->sync();
        $this->assertSame(0, StakeSlip::count());
    }

    public function test_running_the_sync_twice_changes_nothing(): void
    {
        $this->picks(18, 1.23);
        $this->sync();
        $before = StakeSlip::orderBy('id')->pluck('id')->all();
        $this->sync();
        $this->assertSame($before, StakeSlip::orderBy('id')->pluck('id')->all());
    }

    public function test_a_locked_slip_never_changes_but_an_open_one_can(): void
    {
        $old = $this->picks(3, 1.30);
        $this->sync();
        $slip = $this->slips('banker_2')->first();

        $better = $this->picks(1, 1.40, ['predicted_probability' => 0.99]);
        $this->sync();
        $open = $this->slips('banker_2');
        $this->assertCount(1, $open);
        $this->assertTrue($open[0]->legs->contains('id', $better[0]->id));
        $this->assertNotSame($slip->id, $open[0]->id);

        app(Staking::class)->markPlaced($open[0]->id, 2.3, 5000);
        $this->picks(3, 1.30, ['predicted_probability' => 0.999]);
        $old[0]->update(['odds' => 9]);
        $this->sync();
        $after = $this->slips('banker_2');
        $this->assertCount(1, $after);
        $this->assertEquals($open[0]->legs->pluck('id'), $after[0]->legs->pluck('id'));
        $this->assertSame($open[0]->combined_odds, $after[0]->combined_odds);
    }

    public function test_a_started_slip_locks_and_the_other_five_avoids_its_matches(): void
    {
        $this->picks(16, 1.23);
        $this->sync();
        $first = $this->slips('odds_5')->first();
        $first->legs->first()->update(['kickoff' => now()->subMinute()]);
        $this->picks(6, 1.23, ['predicted_probability' => 0.97]);
        $this->sync();

        $fives = $this->slips('odds_5');
        $this->assertCount(2, $fives);
        $this->assertNotNull($fives[0]->locked_at);
        $this->assertEquals($first->legs->pluck('id'), $fives[0]->legs->pluck('id'));
        $this->assertEmpty($fives[0]->legs->pluck('id')->intersect($fives[1]->legs->pluck('id')));
    }

    public function test_from_11_45_vip_and_staking_slips_stay_the_same_whatever_a_scan_adds(): void
    {
        $sync = function () {
            app(\App\Services\BundleBuilder::class)->rebuild();
            $this->sync();
        };
        $vip = fn () => AccumulatorBundle::with('legs')->where('type', 'banker_2')->whereDate('date', '2026-12-24')->sole()->legs->pluck('id')->sort()->values()->all();
        $mine = fn () => $this->slips('banker_2')->sole()->legs->pluck('id')->sort()->values()->all();
        $this->picks(3, 1.30);
        $sync();

        Carbon::setTestNow('2026-12-24 10:44:00'); // 11:44 Lagos: still open
        $better = $this->picks(1, 1.30, ['predicted_probability' => 0.98]);
        $sync();
        $sent = $vip();
        $this->assertContains($better[0]->id, $sent);
        $this->assertSame($sent, $mine());

        Carbon::setTestNow('2026-12-24 10:45:00');
        $this->picks(12, 1.30, ['predicted_probability' => 0.99]);
        $sync();
        $this->assertSame($sent, $vip());
        $this->assertSame($sent, $mine());
        $this->assertCount(1, $this->slips('odds_5')); // a slip that was missing can still come

        app(Staking::class)->markPlaced($this->slips('banker_2')->sole()->id, 2.1, 5000); // locked, not started: can be placed
        $this->assertNotNull($this->slips('banker_2')->sole()->placed_at);
    }

    /* ---------------------------------------------------------------- settling */

    public function test_one_lost_leg_loses_and_all_won_wins(): void
    {
        $picks = $this->picks(3, 1.30);
        $this->sync();
        Carbon::setTestNow(now()->addHours(8));
        $this->settle([$picks[0], $picks[1]]);
        $this->sync();
        $this->assertSame('pending', $this->slips('banker_2')->first()->status);

        $this->settle([$picks[2]]);
        $this->sync();
        $this->sync();
        $slip = $this->slips('banker_2')->first();
        $this->assertSame(['won', 11000.0], [$slip->status, $slip->payout]); // 1.30^3 = 2.20
        $this->assertEquals(56000, app(Staking::class)->record(false)['bank']);
        $this->assertEquals(50000, app(Staking::class)->record(true)['bank']); // never placed

        $slip->update(['status' => 'pending', 'settled_at' => null]);
        $this->settle([$picks[1]], false);
        $picks[2]->update(['settled_at' => null, 'hit' => null]);
        $this->sync();
        $this->assertSame('lost', $this->slips('banker_2')->first()->status);
        $this->assertEquals(45000, app(Staking::class)->record(false)['bank']);
    }

    public function test_a_lost_slip_is_paid_when_the_wrong_result_is_corrected(): void
    {
        $picks = $this->picks(3, 1.30);
        $this->sync();
        Carbon::setTestNow('2026-12-24 20:00:00');
        $this->settle($picks);
        $picks[0]->update(['hit' => false]);
        $this->sync();
        $this->assertSame('lost', $this->slips('banker_2')[0]->status);

        $picks[0]->update(['hit' => true]);
        $this->sync();
        $slip = $this->slips('banker_2')[0];
        $this->assertSame('won', $slip->status);
        $this->assertEquals(round(5000 * $slip->combined_odds, 2), $slip->payout);
    }

    public function test_a_void_or_missing_result_goes_to_the_owner(): void
    {
        $picks = $this->picks(3, 1.30);
        $this->sync();
        $id = $this->slips('banker_2')->first()->id;
        app(Staking::class)->markPlaced($id, 2.10, 4000);
        Carbon::setTestNow(now()->addDays(4));
        $this->settle([$picks[0], $picks[1]]);
        $this->sync();
        $this->assertSame('review', StakeSlip::find($id)->status); // no result for days

        $this->settle([$picks[2]], null);
        $this->sync();
        $this->assertSame('review', StakeSlip::find($id)->status); // void

        app(Staking::class)->resolve($id, 'won', 1.69);
        $slip = StakeSlip::find($id);
        $this->assertSame(['won', 8450.0, 6760.0], [$slip->status, $slip->payout, $slip->actual_payout]);
    }

    /* ------------------------------------------------------------- money rules */

    public function test_the_daily_limit_covers_the_test_and_real_records(): void
    {
        StakeSetting::current()->update(['daily_limit' => 6000]);
        $this->picks(18, 1.23);
        $this->sync();
        $this->assertSame(6000, (int) StakeSlip::sum('stake'));
        $this->assertCount(1, $this->slips('odds_5'));

        app(Staking::class)->markPlaced($this->slips('banker_2')->first()->id, 2.2, 5500);
        $this->assertRefused('daily limit', $this->slips('odds_5')->first(), 1000);
    }

    public function test_real_stakes_pause_at_the_review_level_while_the_test_record_goes_on(): void
    {
        $this->picks(3, 1.30);
        $this->sync();
        StakeSetting::current()->update(['starting_bank' => 25000]);
        $this->assertRefused('Paused', $this->slips('banker_2')->first(), 5000);
        $this->sync();
        $this->assertCount(1, $this->slips('banker_2'));

        StakeSetting::current()->update(['pause_level' => 0, 'starting_bank' => 4000]);
        $this->assertRefused('Full stop', $this->slips('banker_2')->first(), 5000);
    }

    public function test_stop_everything_stakes_nothing_new_but_still_settles(): void
    {
        $picks = $this->picks(18, 1.23);
        $this->sync();
        $banker = $this->slips('banker_2')->first();
        app(Staking::class)->markPlaced($banker->id, 1.86, 5000);
        StakeSetting::current()->update(['enabled' => false]);
        $this->assertRefused('stopped', $this->slips('odds_5')->first(), 1000);
        $this->sync();
        $this->assertSame([$banker->id], StakeSlip::pluck('id')->all());

        $this->settle($picks);
        $this->sync();
        $this->assertSame('won', $banker->refresh()->status);
    }

    public function test_a_started_slip_cannot_be_marked_placed(): void
    {
        $this->picks(3, 1.30);
        $this->sync();
        Carbon::setTestNow(now()->addHours(5));
        $this->assertRefused('already started', $this->slips('banker_2')->first(), 5000);
    }

    private function assertRefused(string $why, StakeSlip $slip, int $stake): void
    {
        try {
            app(Staking::class)->markPlaced($slip->id, 2.0, $stake);
            $this->fail('Should have been refused: ' . $why);
        } catch (DomainException $e) {
            $this->assertStringContainsString($why, $e->getMessage());
            $this->assertNull($slip->refresh()->placed_at);
        }
    }

    /* ---------------------------------------------------- sync, messages, page */

    public function test_the_sync_builds_slips_and_leaves_the_vip_slips_alone(): void
    {
        config(['services.sync_shared_secret' => 'k']);
        $row = fn ($i, $latest) => ['home' => "H$i", 'away' => "A$i", 'market' => 'Home win', 'predicted_probability' => 0.8,
            'kickoff' => now()->addHours(5)->toIso8601String(), 'odds' => 1.30, 'odds_latest' => $latest, 'verdict' => 'confident_pick', 'model_version' => 'v2-x'];
        $send = fn ($latest) => $this->postJson(route('api.sync.predictions'), ['predictions' => array_map(fn ($i) => $row($i, $latest), [1, 2, 3])], ['X-Sync-Key' => 'k'])->assertOk();

        $send(1.30);
        $slip = $this->slips('banker_2')->first();
        $vip = AccumulatorBundle::with('legs')->where('type', 'banker_2')->sole();
        $this->assertEquals($vip->legs->pluck('id')->sort()->values(), $slip->legs->pluck('id')->sort()->values());
        $this->assertNull($slip->oddsWarning());

        $send(1.20);
        $slip = $this->slips('banker_2')->first();
        $this->assertSame(2.20, $slip->combined_odds);
        $this->assertStringContainsString('2.20 to 1.73', $slip->oddsWarning());

        app(Staking::class)->markPlaced($slip->id, 1.73, 5000);
        $this->assertSame([2.2, 'pending'], [AccumulatorBundle::where('type', 'banker_2')->sole()->combined_odds, AccumulatorBundle::where('type', 'banker_2')->sole()->status]);
    }

    public function test_morning_slips_then_one_summary(): void
    {
        Http::fake(['api.telegram.org/*' => Http::sequence()->pushStatus(500)->whenEmpty(Http::response(['ok' => true]))]);
        $picks = $this->picks(3, 1.30, ['home' => 'Brighton & Hove']);
        $picks->each(fn ($p, $i) => $p->update(['away' => "Away $i"]));
        $this->sync();
        $run = fn () => $this->artisan('lsa:staking-messages')->assertSuccessful();

        Carbon::setTestNow('2026-12-24 07:55:00');
        $run();
        Http::assertNothingSent();

        Carbon::setTestNow('2026-12-24 08:05:00');
        $run(); // Telegram is down
        $run();
        $run();
        Http::assertSentCount(2);
        Http::assertSent(fn ($r) => str_contains($r['text'], 'Banker 2') && str_contains($r['text'], '₦5,000') && str_contains($r['text'], 'Brighton &amp; Hove'));

        Carbon::setTestNow('2026-12-24 22:50:00');
        $this->settle($picks);
        $this->sync();
        $run();
        $run();
        Http::assertSentCount(3);
        Http::assertSent(fn ($r) => str_contains($r['text'], 'Test record: +₦6,000 today, bank ₦56,000') && str_contains($r['text'], 'Real record: ₦0 today, bank ₦50,000'));
    }

    public function test_a_day_without_slips_says_so_once_and_no_token_means_no_messages(): void
    {
        Http::fake();
        config(['lsa.staking_bot_token' => null]);
        $this->artisan('lsa:staking-messages')->assertSuccessful();
        Http::assertNothingSent();

        config(['lsa.staking_bot_token' => 'test-token']);
        $this->artisan('lsa:staking-messages');
        $this->artisan('lsa:staking-messages');
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => str_contains($r['text'], 'No slips to play today'));
    }

    public function test_only_the_owner_sees_the_dashboard_and_can_mark_and_stop(): void
    {
        $this->get('/admin/staking')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get('/admin/staking')->assertForbidden();

        $this->picks(3, 1.30);
        $this->sync();
        $slip = $this->slips('banker_2')->first();
        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(StakingPage::class)->assertSee('Money record')->assertSee('0 of 50 Bankers')
            ->callTableAction('placed', $slip, ['actual_odds' => 2.15, 'actual_stake' => 5000])->assertHasNoTableActionErrors()
            ->callAction('settings', ['starting_bank' => 60000, 'banker_stake' => 4000, 'odds5_stake' => 1000, 'daily_limit' => 7000, 'pause_level' => 25000])->assertHasNoActionErrors()
            ->callAction('stop')->assertSee('Everything is stopped');
        $this->assertSame([2.15, 5000, 5000], [$slip->refresh()->actual_odds, $slip->actual_stake, $slip->stake]);
        $this->assertFalse(StakeSetting::current()->enabled);
        $this->assertSame(60000, StakeSetting::current()->starting_bank);
    }

    /* ---------------------------------------------------------------- free tips */

    public function test_the_bot_gets_only_games_no_vip_or_staking_slip_uses_and_visitors_see_the_rest(): void
    {
        config(['lsa.operator_key' => 'k-test', 'lsa.page_cache' => true]);
        $this->picks(24, 1.27);
        Prediction::query()->each(fn ($p, $i) => $p->update(['home' => "Club{$i}x", 'away' => "Rival{$i}x"]));
        app(\App\Services\BundleBuilder::class)->rebuild();
        $this->sync();

        $banker = AccumulatorBundle::with('legs')->where('type', 'banker_2')->first()->legs;
        $taken = AccumulatorBundle::with('legs')->get()->concat(StakeSlip::with('legs')->get())->flatMap->legs->pluck('home')->unique();
        $free = Prediction::pluck('home')->diff($taken);
        $this->assertNotEmpty($free);
        $this->assertGreaterThan(12, $taken->count());

        $bot = $this->get('/analysis', ['X-Operator-Key' => 'k-test'])->assertOk();
        $taken->each(fn ($home) => $bot->assertDontSee($home));
        $free->each(fn ($home) => $bot->assertSee($home));

        foreach ([[], ['X-Operator-Key' => 'wrong']] as $headers) {
            $public = $this->get('/analysis', $headers)->assertOk();
            Prediction::pluck('home')->diff($banker->pluck('home'))->each(fn ($home) => $public->assertSee($home));
        }
    }
}
