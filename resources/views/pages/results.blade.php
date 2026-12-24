@extends('layouts.app')

@section('title', 'Analysis Results | LEGIT SOURCE ANALYSIS')
@section('description', 'Historical performance tracking of LSA match analysis - transparent results showing both successful and unsuccessful assessments.')

@php
    $settledCount = (int) ($track['n_settled'] ?? 0);
    $hits         = (int) ($track['hits'] ?? 0);
    $misses       = max($settledCount - $hits, 0);
    $rate         = $settledCount ? (int) round(($track['hit_rate'] ?? 0) * 100) : 0;
    $cm           = config('lsa.current_model');
@endphp

@section('content')

    <!-- Page header -->
    <section class="page-head">
        <div class="hero__bg" aria-hidden="true"><div class="hero__grid"></div><div class="hero__glow"></div></div>
        <div class="container">
            <div class="page-head__inner">
                <p class="kicker" data-hero style="--d:0ms">Performance tracking</p>
                <h1 class="page-head__title" data-split>The results ledger</h1>
                <p class="page-head__lede" data-hero style="--d:350ms">Every pick our current model publishes, and how it actually ended — the ones that held up and the ones that didn't.</p>
                <div class="page-head__meta" data-hero style="--d:480ms">
                    <span><i class="dot-live" aria-hidden="true"></i><b>{{ $settledCount }}</b> settled {{ \Illuminate\Support\Str::plural('pick', $settledCount) }} since {{ $cm['since'] }}</span>
                    <span>Nothing removed, nothing edited after kickoff</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Performance (dark) -->
    <section class="section record">
        <div class="record__bg" aria-hidden="true"></div>
        <div class="container record__inner">
            <div class="record__copy" data-reveal>
                <p class="kicker kicker--light">Our commitment</p>
                <h2 class="h2">Honest reporting, including the misses.</h2>
                <p class="lede">This record covers our current model, live since {{ $cm['since'] }}: it picks the most likely outcome only where the bookmaker's price isn't a bad deal. Every pick it publishes is graded here, hits and misses alike. Earlier picks from our previous model are archived further down.</p>
                <p class="lede" style="margin-top:12px;font-size:.95rem;opacity:.8">{{ $cm['retest_line'] }}</p>
                <ul class="checks">
                    <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg><span><strong style="color:#fff;font-weight:500">Aligned</strong> — the key factors we identified were reflected in the result</span></li>
                    <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg><span><strong style="color:#fff;font-weight:500">Unexpected</strong> — the outcome differed significantly from the analysed patterns</span></li>
                </ul>
            </div>

            <div class="panel" data-reveal style="--i:1">
                <div class="panel__head"><span>Current model</span><span class="num">Since {{ $cm['since'] }}</span></div>

                @if ($settledCount === 0)
                    <div class="empty" style="background:transparent;border-color:var(--dark-line);margin-top:20px">
                        <h3 style="color:#fff">First picks settling now</h3>
                        <p style="color:var(--dark-muted)">The current model went live on {{ $cm['since'] }}. @if ($openCurrent > 0){{ $openCurrent }} {{ $openCurrent === 1 ? 'pick is' : 'picks are' }} waiting for full time; @endif results appear here as each match finishes.</p>
                    </div>
                @else
                    <div class="panel__main">
                        <div class="ring" role="img" aria-label="{{ $rate }} percent aligned: {{ $hits }} of {{ $settledCount }} matches">
                            <svg viewBox="0 0 120 120" aria-hidden="true">
                                <circle class="ring__track" cx="60" cy="60" r="52"/>
                                <circle class="ring__value" cx="60" cy="60" r="52" pathLength="100" style="--off:{{ 100 - $rate }}"/>
                            </svg>
                            <div class="ring__label"><span class="num ring__pct"><span data-count="{{ $rate }}">{{ $rate }}</span>%</span><span>aligned</span></div>
                        </div>

                        <dl class="tallies">
                            <div class="tally"><dt>Graded</dt><dd class="num" data-count="{{ $settledCount }}">{{ $settledCount }}</dd><span class="tally__bar"><i style="width:100%"></i></span></div>
                            <div class="tally tally--pos"><dt>Aligned</dt><dd class="num" data-count="{{ $hits }}">{{ $hits }}</dd><span class="tally__bar"><i style="width:{{ $rate }}%"></i></span></div>
                            <div class="tally tally--miss"><dt>Unexpected</dt><dd class="num" data-count="{{ $misses }}">{{ $misses }}</dd><span class="tally__bar"><i style="width:{{ 100 - $rate }}%"></i></span></div>
                        </dl>
                    </div>

                    @php $recent = $settled->take(12)->reverse()->values(); @endphp
                    @if ($recent->isNotEmpty())
                        <div class="strip">
                            <div class="strip__head"><span>Last {{ $recent->count() }} analyses</span><span class="strip__key"><i class="cell cell--pos"></i>Aligned <i class="cell cell--miss"></i>Unexpected</span></div>
                            <ol class="strip__cells" style="grid-template-columns:repeat({{ max($recent->count(), 6) }},1fr)" aria-label="Most recent results, oldest first">
                                @foreach ($recent as $i => $r)
                                    <li class="cell {{ $r->outcomeClass() === 'aligned' ? 'cell--pos' : 'cell--miss' }}" style="--i:{{ $i }}" title="{{ $r->home }} vs {{ $r->away }}: {{ $r->outcomeLabel() }}"><span class="sr-only">{{ $r->home }} vs {{ $r->away }}: {{ $r->outcomeLabel() }}</span></li>
                                @endforeach
                            </ol>
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </section>

    <!-- Return & calibration: the numbers a hit rate alone hides -->
    @if ($perf['n'] > 0)
    @php
        $pct = fn ($v, $d = 0) => $v === null ? '—' : number_format($v * 100, $d) . '%';
        $signed = fn ($v, $d = 1) => $v === null ? '—' : ($v > 0 ? '+' : '') . number_format($v * 100, $d) . '%';
    @endphp
    <section class="section section--soft" id="return" data-track-section="return">
        <div class="container">
            <header class="section-head" data-reveal>
                <p class="kicker">Return &amp; calibration</p>
                <h2 class="h2">What the hit rate doesn't tell you.</h2>
                <p class="lede">A hit rate on its own can mislead: picks at short odds need a high hit rate just to break even. So we also publish the return at the odds we showed, using flat one-unit stakes on every priced read, plus whether our probabilities match what actually happened. Every settled read is included.</p>
            </header>

            <dl class="facts" data-reveal style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr));row-gap:20px">
                <div><dt>Priced reads</dt><dd class="num">{{ $perf['n_priced'] }}</dd></div>
                <div><dt>Hit rate (priced)</dt><dd class="num">{{ $pct($perf['priced_hit_rate'], 1) }}</dd></div>
                <div><dt>Average odds</dt><dd class="num">{{ $perf['avg_odds'] ? number_format($perf['avg_odds'], 2) : '—' }}</dd></div>
                <div><dt>Break-even hit rate</dt><dd class="num">{{ $pct($perf['breakeven'], 1) }}</dd></div>
                <div><dt>Return on stakes</dt><dd class="num">{{ $signed($perf['roi']) }}</dd></div>
                <div><dt>Units (1 per read)</dt><dd class="num">{{ $perf['n_priced'] ? ($perf['units'] > 0 ? '+' : '') . number_format($perf['units'], 2) : '—' }}</dd></div>
            </dl>
            <p class="read__odds-note" style="margin-top:16px">Return covers reads with a real bookmaker price at the time of publishing ({{ $perf['n_priced'] }} of {{ $perf['n'] }}). Every current-model pick is published with a real bookmaker price, so this normally covers all of them. Past results don't predict future ones. 18+.</p>

            @if ($perf['markets']->isNotEmpty())
            <h3 style="margin-top:48px;font-size:1.25rem;font-weight:600;letter-spacing:-0.02em">By market</h3>
            <div class="rtable-wrap" style="margin-top:16px">
                <table class="rtable">
                    <thead><tr><th scope="col">Market</th><th scope="col">Reads</th><th scope="col">Hit rate</th><th scope="col">Our average probability</th><th scope="col">Return (priced)</th></tr></thead>
                    <tbody>
                        @foreach ($perf['markets'] as $m)
                            <tr>
                                <td class="c-factor" data-label="Market">{{ $m['market'] }}</td>
                                <td class="num" data-label="Reads">{{ $m['n'] }}</td>
                                <td class="num" data-label="Hit rate">{{ $pct($m['hit_rate']) }}</td>
                                <td class="num" data-label="Our probability">{{ $pct($m['predicted']) }}</td>
                                <td class="num" data-label="Return">@if ($m['roi'] !== null){{ $signed($m['roi']) }} <span style="color:var(--text-3)">({{ $m['priced'] }})</span>@else<span style="color:var(--text-3)">not priced</span>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="read__odds-note" style="margin-top:8px">Markets with at least 5 settled reads.</p>
            @endif

            @if ($perf['calibration']->isNotEmpty())
            <h3 style="margin-top:48px;font-size:1.25rem;font-weight:600;letter-spacing:-0.02em">Calibration: did our probabilities hold up?</h3>
            <div class="rtable-wrap" style="margin-top:16px">
                <table class="rtable">
                    <thead><tr><th scope="col">We said</th><th scope="col">Reads</th><th scope="col">Average stated</th><th scope="col">Actually landed</th></tr></thead>
                    <tbody>
                        @foreach ($perf['calibration'] as $b)
                            <tr>
                                <td class="c-factor" data-label="We said">{{ $b['label'] }}</td>
                                <td class="num" data-label="Reads">{{ $b['n'] }}</td>
                                <td class="num" data-label="Stated">{{ $pct($b['predicted']) }}</td>
                                <td class="num" data-label="Landed">{{ $pct($b['actual']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="read__odds-note" style="margin-top:8px">For a well-calibrated model, "Actually landed" tracks "Average stated". Where it lands lower, our probabilities were too confident for that band.</p>
            @endif
        </div>
    </section>
    @endif

    <!-- Ledger table -->
    <section class="section" id="ledger">
        <div class="container">
            <header class="section-head section-head--split" data-reveal>
                <div>
                    <p class="kicker">Ledger</p>
                    <h2 class="h2">Recent match results</h2>
                </div>
            </header>

            @if ($settled->isNotEmpty())
                <div class="ledger-tools" data-reveal>
                    <div class="filters" role="group" aria-label="Filter results">
                        <button type="button" class="filter" data-filter="all" aria-pressed="true">All <span class="num">{{ $settled->count() }}</span></button>
                        <button type="button" class="filter" data-filter="aligned" aria-pressed="false">Aligned <span class="num" data-filter-count="aligned"></span></button>
                        <button type="button" class="filter" data-filter="unexpected" aria-pressed="false">Unexpected <span class="num" data-filter-count="unexpected"></span></button>
                    </div>
                    <p class="ledger-count" aria-live="polite" data-filter-status>Showing all {{ $settled->count() }}</p>
                </div>
            @endif

            <div class="rtable-wrap" data-reveal>
                <table class="rtable" data-ledger>
                    <thead>
                        <tr>
                            <th scope="col">Date</th>
                            <th scope="col">Match</th>
                            <th scope="col">Key factor analysed</th>
                            <th scope="col">Result</th>
                            <th scope="col">Outcome</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($settled as $i => $p)
                            @php $oc = $p->outcomeClass(); @endphp
                            <tr class="is-{{ $oc }}" data-outcome="{{ $oc }}" style="--n:{{ $i }}">
                                <td class="c-date" data-label="Date">{{ $p->localKickoff()?->format('j M') ?? '—' }}</td>
                                <td class="c-match" data-label="Match">@if ($p->slug)<a class="c-match__link" href="{{ $p->fixtureUrl() }}">{{ $p->home }}<span class="vs-sm">vs</span>{{ $p->away }}</a>@else{{ $p->home }}<span class="vs-sm">vs</span>{{ $p->away }}@endif</td>
                                <td class="c-factor" data-label="Key factor">{{ $p->market }}@if ($p->odds)<span class="c-factor__odds"> @ {{ number_format($p->odds, 2) }}</span>@endif</td>
                                <td class="c-score" data-label="Result"><span class="score">{{ $p->home_goals }}–{{ $p->away_goals }}</span></td>
                                <td class="c-outcome" data-label="Outcome"><span class="outcome {{ $oc }}">{{ $p->outcomeLabel() }}</span></td>
                            </tr>
                        @empty
                            <tr><td class="c-empty" colspan="5">No settled picks from the current model yet — the first ones finish this week.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- New markets on trial: own record, never mixed into the headline -->
    @if ($newSettled->isNotEmpty())
    <section class="section section--soft" id="new-markets" data-track-section="new-markets">
        <div class="container" data-reveal>
            <header class="section-head">
                <p class="kicker">On trial</p>
                <h2 class="h2">New market picks</h2>
                <p class="lede">More goals markets and more leagues: the likeliest pick of each match, at a 70% chance or higher (80% or higher before 24 December 2026). That chance is worked out from the bookmaker's own odds, not from our team history. They are still on trial, so they are scored here and not in the record above.</p>
            </header>
            <dl class="facts" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr));row-gap:20px">
                <div><dt>Settled picks</dt><dd class="num">{{ $newPerf['n'] }}</dd></div>
                <div><dt>Won</dt><dd class="num">{{ round($newPerf['hit_rate'] * $newPerf['n']) }}</dd></div>
                <div><dt>Hit rate</dt><dd class="num">{{ number_format($newPerf['hit_rate'] * 100, 0) }}%</dd></div>
                <div><dt>Return on stakes</dt><dd class="num">{{ $newPerf['roi'] === null ? '—' : ($newPerf['roi'] > 0 ? '+' : '') . number_format($newPerf['roi'] * 100, 1) . '%' }}</dd></div>
            </dl>
            <div class="rtable-wrap" style="margin-top:24px">
                <table class="rtable">
                    <thead><tr><th scope="col">Date</th><th scope="col">Match</th><th scope="col">Pick</th><th scope="col">Result</th><th scope="col">Outcome</th></tr></thead>
                    <tbody>
                        @foreach ($newSettled as $p)
                            @php $oc = $p->outcomeClass(); @endphp
                            <tr class="is-{{ $oc }}">
                                <td class="c-date" data-label="Date">{{ $p->localKickoff()?->format('j M') ?? '—' }}</td>
                                <td class="c-match" data-label="Match">@if ($p->slug)<a class="c-match__link" href="{{ $p->fixtureUrl() }}">{{ $p->home }}<span class="vs-sm">vs</span>{{ $p->away }}</a>@else{{ $p->home }}<span class="vs-sm">vs</span>{{ $p->away }}@endif</td>
                                <td class="c-factor" data-label="Pick">{{ $p->market }}@if ($p->odds)<span class="c-factor__odds"> @ {{ number_format($p->odds, 2) }}</span>@endif</td>
                                <td class="c-score" data-label="Result"><span class="score">{{ $p->home_goals }}–{{ $p->away_goals }}</span></td>
                                <td class="c-outcome" data-label="Outcome"><span class="outcome {{ $oc }}">{{ $p->outcomeLabel() }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($newPerf['n'] > $newSettled->count())
            <p class="read__odds-note" style="margin-top:8px">Most recent {{ $newSettled->count() }} of {{ $newPerf['n'] }} settled picks.</p>
            @endif
        </div>
    </section>
    @endif

    <!-- Previous model: archived record, unchanged -->
    @if (($prevTrack['n_settled'] ?? 0) > 0)
    @php
        $pRate = (int) round(($prevTrack['hit_rate'] ?? 0) * 100);
        $pRoi = $prevPerf['roi'];
    @endphp
    <section class="section" id="previous-model" data-track-section="previous-model">
        <div class="container" data-reveal>
            <details class="archive">
                <summary class="h3" style="cursor:pointer;font-size:1.15rem;font-weight:600;letter-spacing:-0.02em">Previous model (before {{ $cm['since'] }}) &mdash; archived record</summary>
                <p class="lede" style="margin-top:12px">Picks from the model we used before {{ $cm['since'] }}. Kept here unchanged, so nothing is hidden.</p>
                <dl class="facts" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr));row-gap:20px;margin-top:16px">
                    <div><dt>Settled picks</dt><dd class="num">{{ $prevTrack['n_settled'] }}</dd></div>
                    <div><dt>Won</dt><dd class="num">{{ $pRate }}%</dd></div>
                    <div><dt>Lost</dt><dd class="num">{{ 100 - $pRate }}%</dd></div>
                    <div><dt>Return (priced picks)</dt><dd class="num">{{ $pRoi === null ? '—' : ($pRoi > 0 ? '+' : '') . number_format($pRoi * 100, 1) . '%' }}</dd></div>
                </dl>
                @if ($prevSettled->isNotEmpty())
                <div class="rtable-wrap" style="margin-top:24px">
                    <table class="rtable">
                        <thead><tr><th scope="col">Date</th><th scope="col">Match</th><th scope="col">Pick</th><th scope="col">Result</th><th scope="col">Outcome</th></tr></thead>
                        <tbody>
                            @foreach ($prevSettled as $p)
                                @php $oc = $p->outcomeClass(); @endphp
                                <tr class="is-{{ $oc }}">
                                    <td class="c-date" data-label="Date">{{ $p->localKickoff()?->format('j M') ?? '—' }}</td>
                                    <td class="c-match" data-label="Match">@if ($p->slug)<a class="c-match__link" href="{{ $p->fixtureUrl() }}">{{ $p->home }}<span class="vs-sm">vs</span>{{ $p->away }}</a>@else{{ $p->home }}<span class="vs-sm">vs</span>{{ $p->away }}@endif</td>
                                    <td class="c-factor" data-label="Pick">{{ $p->market }}@if ($p->odds)<span class="c-factor__odds"> @ {{ number_format($p->odds, 2) }}</span>@endif</td>
                                    <td class="c-score" data-label="Result"><span class="score">{{ $p->home_goals }}–{{ $p->away_goals }}</span></td>
                                    <td class="c-outcome" data-label="Outcome"><span class="outcome {{ $oc }}">{{ $p->outcomeLabel() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="read__odds-note" style="margin-top:8px">Most recent {{ $prevSettled->count() }} of {{ $prevTrack['n_settled'] }} settled picks.</p>
                @endif
            </details>
        </div>
    </section>
    @endif

    <!-- What we learn -->
    <section class="section section--soft">
        <div class="container">
            <header class="section-head" data-reveal>
                <p class="kicker">Insights</p>
                <h2 class="h2">What we learn from results</h2>
            </header>
            <div class="steps steps--3" data-stagger>
                <article class="step" data-spot>
                    <span class="step__num num">01</span>
                    <span class="step__icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path pathLength="1" d="M3 17l6-6 4 4 8-8"/><path pathLength="1" d="M15 7h6v6"/></svg></span>
                    <h3>Unexpected outcomes</h3>
                    <p>When results diverge from the analysis, it shows football involves variables beyond statistics — individual moments, refereeing and psychology.</p>
                </article>
                <article class="step" data-spot>
                    <span class="step__num num">02</span>
                    <span class="step__icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path pathLength="1" d="M5 12l5 5L20 7"/></svg></span>
                    <h3>Pattern validation</h3>
                    <p>When outcomes align with highlighted factors, the framework is capturing real trends. That still doesn't make the next match predictable.</p>
                </article>
                <article class="step" data-spot>
                    <span class="step__num num">03</span>
                    <span class="step__icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path pathLength="1" d="M20 12a8 8 0 1 1-2.3-5.6"/><path pathLength="1" d="M20 4v5h-5"/></svg></span>
                    <h3>Continuous improvement</h3>
                    <p>Every result is reviewed to refine the approach and find blind spots. Publishing both outcomes is central to that process.</p>
                </article>
            </div>
        </div>
    </section>

    <!-- Honest assessment -->
    @if ($settledCount > 0)
    <section class="section">
        <div class="container" data-reveal>
            <p class="kicker">Our honest assessment</p>
            <p class="statement" style="margin-top:18px">A <span class="hl">{{ $rate }}%</span> alignment rate shows that statistical analysis can find meaningful patterns — <span class="muted">and that football remains substantially shaped by what no model can see.</span></p>
            <div class="statement-body">
                <p>This is why we don't claim to predict results or guarantee outcomes. The goal is analysis that helps you understand matches more deeply, not certainty in an uncertain sport.</p>
                <div class="callout callout--info"><p><strong>Past performance of our analysis does not indicate future accuracy.</strong> Each match presents its own circumstances.</p></div>
            </div>
        </div>
    </section>
    @endif

    <!-- CTA -->
    <section class="cta">
        <div class="container cta__inner" data-reveal>
            <h2 class="cta__title">See the method in action.<br><span class="muted">Read today's analysis.</span></h2>
            <div class="cta__actions">
                <a class="btn btn--primary" href="{{ route('analysis') }}">Latest analysis
                    <svg class="arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
                <a class="btn btn--ghost" href="{{ route('about') }}">Our approach</a>
            </div>
        </div>
    </section>

@endsection
