<?php

namespace App\Http\Controllers;

use App\Models\AccumulatorBundle;
use App\Models\Prediction;
use App\Models\StakeSlip;
use App\Services\FixtureNarrative;
use Illuminate\Http\Request;

class AnalysisController extends Controller
{
    public function index(Request $request)
    {
        $predictions = Prediction::upcoming()->notVipLocked()->get();

        // The Operator bot builds the channel's free slips from what is left once the VIP and
        // staking slips have their games: no match may appear on both. Visitors still see them all.
        $key = (string) config('lsa.operator_key');
        if ($key !== '' && hash_equals($key, (string) $request->header('X-Operator-Key'))) {
            $match = fn (Prediction $p) => $p->home . '|' . $p->away . '|' . $p->localKickoff()?->toDateString();
            $taken = AccumulatorBundle::with('legs')->upcoming()
                ->whereIn('type', AccumulatorBundle::COMBO_TYPES)->get()
                ->concat(StakeSlip::with('legs')->whereDate('date', '>=', now(Prediction::displayTimezone())->toDateString())->get())
                ->flatMap->legs->map($match)->flip();
            $predictions = $predictions->reject(fn (Prediction $p) => $taken->has($match($p)));
        }

        // Grouped by kickoff day so a long slate renders as same-day sections
        // with day tabs, instead of one undifferentiated scroll of cards.
        $byDay = $predictions->groupBy(fn ($p) => $p->localKickoff()?->format('Y-m-d') ?? 'tbc');

        // Shown as "Updated HH:MM" and used as the page's dateModified.
        $lastUpdated = $predictions->max('updated_at');

        return view('pages.analysis', compact('predictions', 'byDay', 'lastUpdated'));
    }

    /**
     * Every fixture we analysed on one local day, with its result once
     * settled. A lasting hub page: it gives each fixture page a permanent
     * internal link after it drops off /analysis and /results, and chains to
     * the neighbouring days so the whole back catalogue is crawlable.
     */
    public function day(string $date)
    {
        abort_unless(Prediction::slugsEnabled(), 404);
        $parsed = \DateTime::createFromFormat('!Y-m-d', $date);
        abort_unless($parsed && $parsed->format('Y-m-d') === $date, 404);

        $rows = Prediction::query()
            ->whereNotNull('slug')
            ->onLocalDay($date)
            ->where('verdict', '!=', 'no_confident_pick')
            ->notVipLocked()
            ->orderBy('kickoff')
            ->orderByDesc('predicted_probability')
            ->get();

        abort_if($rows->isEmpty(), 404);

        // One entry per fixture page: the top read, plus the score from
        // whichever row carries it.
        $fixtures = $rows->groupBy('slug')->map(fn ($reads) => (object) [
            'top' => $reads->first(),
            'score' => $reads->first(fn ($p) => $p->home_goals !== null && $p->away_goals !== null),
            'indexable' => $reads->contains(fn ($p) => $p->hasAnalysisData()),
        ])->values();

        $day = \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $date, Prediction::displayTimezone())->startOfDay();
        $neighbour = fn (string $op, string $dir) => Prediction::query()
            ->whereNotNull('slug')
            ->where('kickoff', $op, $op === '<' ? $day->copy()->utc() : $day->copy()->endOfDay()->utc())
            ->orderBy('kickoff', $dir)
            ->first()?->localKickoff()?->format('Y-m-d');

        return view('pages.analysis-day', [
            'date' => $date,
            'day' => $day,
            'fixtures' => $fixtures,
            'indexable' => $fixtures->contains(fn ($f) => $f->indexable),
            'modified' => $rows->max('updated_at'),
            'previousDay' => $neighbour('<', 'desc'),
            'nextDay' => $neighbour('>', 'asc'),
        ]);
    }

    /**
     * One lasting page per league: upcoming fixtures, then recent results.
     * Fixture pages are only searched for around kickoff; this URL keeps its
     * standing from round to round.
     */
    public function league(string $slug)
    {
        abort_unless(Prediction::slugsEnabled(), 404);
        $code = array_search($slug, Prediction::leagueSlugs(), true);
        abort_if($code === false, 404);

        $rows = fn () => Prediction::query()->where('league', $code)->whereNotNull('slug')->withAnalysisData();

        $upcoming = $rows()->upcoming()->notVipLocked()->orderByDesc('predicted_probability')->get()->unique('slug');
        $results = $rows()->settled()->whereNotNull('home_goals')->whereNotNull('away_goals')
            ->orderByDesc('kickoff')->orderByDesc('predicted_probability')->limit(100)->get()->unique('slug')->take(40);

        abort_if($upcoming->isEmpty() && $results->isEmpty(), 404);

        return view('pages.league', [
            'league' => (new Prediction(['league' => $code]))->leagueLabel(),
            'pageUrl' => route('league', $slug),
            'upcoming' => $upcoming,
            'results' => $results,
        ]);
    }

    /** Index of every day we have fixture pages for, newest first. */
    public function archive()
    {
        abort_unless(Prediction::slugsEnabled(), 404);

        $days = Prediction::query()
            ->whereNotNull('slug')
            ->whereNotNull('kickoff')
            ->get(['slug', 'kickoff'])
            ->groupBy(fn ($p) => $p->localKickoff()->format('Y-m-d'))
            ->map(fn ($rows) => $rows->unique('slug')->count())
            ->sortKeysDesc();

        $byMonth = $days->groupBy(
            fn ($n, $date) => \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $date)->format('F Y'),
            preserveKeys: true
        );

        $leagues = Prediction::query()->whereNotNull('slug')->withAnalysisData()->notVipLocked()
            ->whereIn('league', array_keys(Prediction::leagueSlugs()))
            ->where(fn ($q) => $q->where('kickoff', '>=', now())->orWhereNotNull('home_goals'))
            ->distinct()->get(['league'])->sortBy(fn ($p) => $p->leagueLabel());

        return view('pages.analysis-archive', compact('days', 'byMonth', 'leagues'));
    }

    /**
     * One permanent page per fixture. Every market row sharing the slug is
     * shown together; the page stays live after full time and gains the
     * result, so an indexed URL never disappears.
     */
    public function show(string $slug, FixtureNarrative $narrative)
    {
        abort_unless(Prediction::slugsEnabled(), 404);

        $reads = Prediction::where('slug', $slug)
            ->orderByDesc('predicted_probability')
            ->get();

        abort_if($reads->isEmpty(), 404);

        // A pick in today's VIP banker: the page says so instead of showing it, until it settles.
        if ($reads->contains(fn ($p) => $p->isVipLocked())) {
            return view('pages.analysis-locked', ['fixture' => $reads->first()]);
        }

        // The richest row carries the shared fixture data (form, xG, league).
        $fixture = $reads->sortByDesc(fn ($p) => (int) $p->hasAnalysisData())->first();

        $isSettled = $reads->contains(fn ($p) => $p->settled_at !== null);

        // Other fixtures on the same day — the main internal-link path between
        // match pages, and back to fresh content for anyone landing on an old one.
        $sameDay = collect();
        if ($fixture->kickoff) {
            $sameDay = Prediction::query()
                ->whereNotNull('slug')
                ->where('slug', '!=', $slug)
                ->whereBetween('kickoff', [
                    $fixture->localKickoff()->startOfDay()->utc(),
                    $fixture->localKickoff()->endOfDay()->utc(),
                ])
                ->orderBy('kickoff')
                ->get()
                ->unique('slug')
                ->take(10);
        }

        // Earlier meetings between the same two sides that we analysed.
        $previousMeetings = Prediction::query()
            ->whereNotNull('slug')
            ->where('slug', '!=', $slug)
            ->where(fn ($q) => $q
                ->where(fn ($m) => $m->where('home', $fixture->home)->where('away', $fixture->away))
                ->orWhere(fn ($m) => $m->where('home', $fixture->away)->where('away', $fixture->home)))
            ->orderByDesc('kickoff')
            ->get()
            ->unique('slug')
            ->take(5);

        return view('pages.analysis-show', [
            'slug' => $slug,
            'reads' => $reads,
            'fixture' => $fixture,
            'isSettled' => $isSettled,
            'summary' => $narrative->summary($fixture, $reads),
            'metaDescription' => $narrative->metaDescription($fixture, $reads),
            'indexable' => $reads->contains(fn ($p) => $p->hasAnalysisData()),
            'sameDay' => $sameDay,
            'previousMeetings' => $previousMeetings,
        ]);
    }
}
