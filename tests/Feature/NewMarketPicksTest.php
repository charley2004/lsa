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

    public function test_they_never_enter_the_vip_combos(): void
    {
        Prediction::factory()->count(6)->create(self::V3 + ['kickoff' => now()->addDay()->setTime(15, 0), 'odds' => 1.3,
            'predicted_probability' => 0.85]);
        app(BundleBuilder::class)->rebuild();

        $this->assertSame(0, AccumulatorBundle::where('type', '!=', AccumulatorBundle::TYPE_WEEKEND_PICKS)->count());
    }
}
