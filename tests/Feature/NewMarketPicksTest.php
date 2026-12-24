<?php

namespace Tests\Feature;

use App\Models\AccumulatorBundle;
use App\Models\Prediction;
use App\Services\BundleBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Engine v3 picks: shown and scored in public, but apart from the current model's record. */
class NewMarketPicksTest extends TestCase
{
    use RefreshDatabase;

    private const V3 = ['model_version' => 'v3-wide-2026-12-22', 'verdict' => 'lean'];

    public function test_they_do_not_touch_the_headline_record(): void
    {
        Prediction::factory()->settled(true)->create(['model_version' => 'v2-x']);
        Prediction::factory()->settled(false)->create(self::V3);

        $this->assertSame(1.0, Prediction::trackRecord('current')['hit_rate']);
        $this->assertSame(1, Prediction::performance('new')['n']);
    }

    public function test_losses_are_shown_on_the_results_page(): void
    {
        $this->get(route('results'))->assertOk()->assertDontSee('id="new-markets"', false);

        Prediction::factory()->settled(false)->create(self::V3 + ['home' => 'Zamalek', 'market' => 'Zamalek to score']);

        $this->get(route('results'))->assertOk()->assertSee('id="new-markets"', false)->assertSee('Zamalek to score');
    }

    public function test_analysis_and_match_page_label_them(): void
    {
        $p = Prediction::factory()->create(self::V3 + ['kickoff' => now()->addHours(3), 'league' => 'Egypt: Premier League',
            'xg_home' => null, 'xg_away' => null, 'home_form' => null, 'away_form' => null]);

        $this->get(route('analysis'))->assertOk()->assertSee($p->market);
        $this->get($p->fixtureUrl())->assertOk()->assertSee('New Market Pick');
    }

    public function test_a_withdrawn_pick_leaves_the_site(): void
    {
        $p = Prediction::factory()->create(self::V3 + ['kickoff' => now()->addDay()->setTime(15, 0), 'market' => 'Not exactly 1 goal']);
        $day = route('analysis.day', $p->localKickoff()->toDateString());
        $this->get($day)->assertOk()->assertSee('Not exactly 1 goal');
        $p->update(['verdict' => 'no_confident_pick']);
        $this->assertSame(0, Prediction::upcoming()->count());
        $this->get($day)->assertNotFound();
    }

    /** Owner, 2026-12-23: they fill the VIP slips on thin days, after every Confident and Lean pick. */
    public function test_they_only_fill_the_vip_slips_after_the_proven_picks(): void
    {
        $at = ['kickoff' => now()->addDay()->setTime(15, 0), 'odds' => 1.3];
        $new = Prediction::factory()->create(self::V3 + $at + ['market' => 'Over 1.5 goals', 'predicted_probability' => 0.85]);
        // SportyBet's own markets can't be booked on Paripesa.
        Prediction::factory()->create(self::V3 + $at + ['market' => '1 to 4 goals in the match', 'predicted_probability' => 0.86]);
        Prediction::factory()->create(self::V3 + $at + ['market' => 'Draw or over 2.5 goals', 'predicted_probability' => 0.86]);
        app(BundleBuilder::class)->rebuild();
        $this->assertSame(0, AccumulatorBundle::whereIn('type', AccumulatorBundle::COMBO_TYPES)->count());

        $lean = Prediction::factory()->create($at + ['verdict' => 'lean', 'model_version' => 'v2-x', 'predicted_probability' => 0.72]);
        $sure = Prediction::factory()->create($at + ['verdict' => 'confident_pick', 'model_version' => 'v2-x', 'predicted_probability' => 0.76]);
        app(BundleBuilder::class)->rebuild();
        $legs = fn () => AccumulatorBundle::where('type', AccumulatorBundle::TYPE_BANKER_2)->sole()->legs->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$sure->id, $lean->id, $new->id], $legs());

        $more = Prediction::factory()->create($at + ['verdict' => 'lean', 'model_version' => 'v2-x', 'predicted_probability' => 0.70]);
        app(BundleBuilder::class)->rebuild();
        $this->assertEqualsCanonicalizing([$sure->id, $lean->id, $more->id], $legs());
    }

    /** Owner, 2026-12-24: members pay for a slip every day, so a day of New Market picks alone fills it, strongest first. */
    public function test_a_day_with_only_new_market_picks_still_gets_a_slip(): void
    {
        $markets = ['Over 1.5 goals', '0 to 4 goals in the match', 'AEK win, draw or lose by one', 'AEK to score', 'Not exactly 3 goals', 'AEK win or under 2.5 goals'];
        foreach ($markets as $i => $market) {
            Prediction::factory()->create(self::V3 + ['kickoff' => now()->addDay()->setTime(15, 0), 'odds' => 1.3,
                'market' => $market, 'predicted_probability' => 0.76 - $i / 100]);
        }
        // SportyBet now rates this one much less likely than when we picked it.
        Prediction::factory()->create(self::V3 + ['kickoff' => now()->addDay()->setTime(15, 0), 'odds' => 1.25, 'odds_latest' => 1.56,
            'market' => 'Under 5.5 goals', 'predicted_probability' => 0.79]);
        app(BundleBuilder::class)->rebuild();

        $legs = AccumulatorBundle::where('type', AccumulatorBundle::TYPE_BANKER_2)->sole()->legs;
        $this->assertEqualsCanonicalizing(array_slice($markets, 0, 3), $legs->pluck('market')->all());
        $this->assertCount(4, app(BundleBuilder::class)->pool(now()->addDay())); // the last two aren't on Paripesa
    }
}
