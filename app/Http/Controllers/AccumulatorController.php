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
            'slips' => AccumulatorBundle::comboSlips($upcoming),
            'weekendPicks' => $upcoming->firstWhere('type', AccumulatorBundle::TYPE_WEEKEND_PICKS),
            // Every active bookmaker deal, not just Paripesa/BC Games by name —
            // add a new one in /admin and it shows up here automatically, no
            // code change needed.
            'stakeOffers' => BookmakerOffer::active()->get(),
            // Combo record: every graded slip, wins and losses.
            'history' => AccumulatorBundle::with('legs')->graded()->limit(30)->get(),
            'record' => collect([
                'Banker 2 Odds' => [AccumulatorBundle::TYPE_BANKER_2],
                '5 Odds' => [AccumulatorBundle::TYPE_ODDS_5_1, AccumulatorBundle::TYPE_ODDS_5_2],
                '10 Odds (until 23 Dec 2026)' => [AccumulatorBundle::TYPE_ODDS_10],
            ])->map(fn ($types) => [
                'won' => AccumulatorBundle::whereIn('type', $types)->where('status', AccumulatorBundle::STATUS_WON)->count(),
                'graded' => AccumulatorBundle::graded()->whereIn('type', $types)->count(),
            ]),
        ]);
    }
}
