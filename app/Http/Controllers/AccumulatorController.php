<?php

namespace App\Http\Controllers;

use App\Models\AccumulatorBundle;
use App\Models\BookmakerOffer;
use Illuminate\Http\Request;

class AccumulatorController extends Controller
{
    public function index(Request $request)
    {
        $key = (string) config('lsa.operator_key');
        $unlocked = $key !== '' && hash_equals($key, (string) $request->header('X-Operator-Key'));
        // ?date=YYYY-MM-DD: that day's slips whatever their status (the Operator bot screenshots
        // a settled card the next morning, after it has dropped off the upcoming list).
        $date = (string) $request->query('date', '');
        $upcoming = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            ? AccumulatorBundle::with('legs')->whereDate('date', $date)->get()
            : AccumulatorBundle::with('legs')->upcoming()->get();

        return view('pages.combos', [
            'unlocked' => $unlocked,
            // today's slips first, then tomorrow's; 2 odds before 10 odds
            'slips' => $upcoming->whereIn('type', [AccumulatorBundle::TYPE_BANKER_2, AccumulatorBundle::TYPE_ODDS_10])
                ->filter(fn ($b) => AccumulatorBundle::meetsRule($b->type, $b->combined_odds, $b->legs->count()))
                ->sortBy(fn ($b) => [$b->date->toDateString(), $b->type === AccumulatorBundle::TYPE_BANKER_2 ? 0 : 1])
                ->values(),
            'weekendPicks' => $upcoming->firstWhere('type', AccumulatorBundle::TYPE_WEEKEND_PICKS),
            // Every active bookmaker deal, not just Paripesa/BC Games by name —
            // add a new one in /admin and it shows up here automatically, no
            // code change needed.
            'stakeOffers' => BookmakerOffer::active()->get(),
            // Combo record: every graded 2 Odds / 10 Odds slip, wins and losses.
            'history' => AccumulatorBundle::with('legs')->graded()->limit(30)->get(),
            'record' => collect([AccumulatorBundle::TYPE_BANKER_2, AccumulatorBundle::TYPE_ODDS_10])
                ->mapWithKeys(fn ($t) => [$t => [
                    'won' => AccumulatorBundle::where('type', $t)->where('status', AccumulatorBundle::STATUS_WON)->count(),
                    'graded' => AccumulatorBundle::graded()->where('type', $t)->count(),
                ]]),
        ]);
    }
}
