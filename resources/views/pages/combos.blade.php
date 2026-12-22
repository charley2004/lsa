@extends('layouts.app')

@section('title', 'Banker 2 Odds & 10 Odds Combos Today | LSA')
@section('description', "Today's 2 odds and 10 odds combos built from LSA's most likely, price-checked picks. Upcoming slips are for VIP members; every finished combo is graded won or lost in public.")

@php
    $bundles = $slips->concat(array_filter([$weekendPicks]));
    // Upcoming slips are VIP-only; a slip is shown in full once it is graded won or lost.
    $isLocked = fn ($b) => ! $unlocked && $b->status === \App\Models\AccumulatorBundle::STATUS_PENDING;
@endphp

@section('content')

    <!-- Page header -->
    <section class="page-head" data-track-section="page-head">
        <div class="hero__bg" aria-hidden="true"><div class="hero__grid"></div><div class="hero__glow"></div></div>
        <div class="container">
            <div class="page-head__inner">
                <p class="kicker">Multi-pick combos</p>
                <h1 class="page-head__title">Banker 2 Odds &amp; 10 Odds</h1>
                <p class="page-head__lede">Built from today's confident picks with real bookmaker odds, choosing the combination most likely to land together. Every combo is frozen at its first kickoff and graded won or lost, so you can see exactly how they've done.</p>
                @foreach ([\App\Models\AccumulatorBundle::TYPE_BANKER_2 => 'Banker 2 Odds', \App\Models\AccumulatorBundle::TYPE_ODDS_10 => '10 Odds'] as $t => $name)
                    @if ($record[$t]['graded'] > 0)
                        <span class="combo-recordline"><b>{{ $name }}</b> won {{ $record[$t]['won'] }} of {{ $record[$t]['graded'] }}</span>
                    @endif
                @endforeach
            </div>
        </div>
    </section>

    <div class="notice-bar">
        <div class="container notice-bar__inner">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
            <p><b>Educational analysis, not betting advice.</b> Combining picks multiplies risk, not just odds: one leg missing breaks the whole combo. 18+ only.</p>
        </div>
    </div>

    <section class="section" data-track-section="combos">
        <div class="container">
            @if ($bundles->isEmpty())
                <div class="empty">
                    <span class="empty__icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
                    <h3>No combo qualifies right now</h3>
                    <p>A combo only publishes when today's priced picks can reach the target odds; nothing gets force-filled. Check back after the next scan, or see every individual pick on the <a href="{{ route('analysis') }}">analysis page</a>.</p>
                </div>
            @else
                @if ($bundles->contains($isLocked))
                    <div class="vip-note" data-track-section="combo-vip">
                        <p class="kicker">VIP only</p>
                        <h2 class="h2">Today's combos are for VIP members.</h2>
                        <p>The model checks every match we cover and keeps only the picks it rates most likely, after checking each one against the bookmaker's price. The Banker 2 Odds and 10 Odds slips are built from those top picks and booked as codes. That work is what VIP pays for.</p>
                        <p>Still free: every single pick on the <a href="{{ route('analysis') }}">analysis page</a>, and every finished combo below, won or lost. Combos lose too, and the record shows it.</p>
                        <p class="vip-note__price">VIP: &#8358;20,000 a month, or a day pass for one day's slips.</p>
                        <a class="btn btn--primary" href="{{ config('lsa.vip_url') }}" rel="noopener" target="_blank">Join VIP on Telegram</a>
                        <a class="btn btn--ghost" href="{{ route('account') }}">Already VIP? Log in</a>
                    </div>
                @endif
                <div class="combo-grid">
                    @foreach ($bundles as $b)
                        @include('partials.slip', ['locked' => $isLocked($b)])
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <!-- Combo record: every graded slip, wins and losses -->
    @if ($history->isNotEmpty())
        <section class="section section--soft" id="combo-record" data-track-section="combo-record">
            <div class="container">
                <header class="section-head">
                    <p class="kicker">Combo record</p>
                    <h2 class="h2">Every combo, graded.</h2>
                    <p class="lede">Each Banker 2 Odds and 10 Odds slip is frozen at its first kickoff, then marked won or lost. Nothing is removed.</p>
                </header>
                <div class="rtable-wrap">
                    <table class="rtable">
                        <thead><tr><th scope="col">Date</th><th scope="col">Combo</th><th scope="col">Legs</th><th scope="col">Odds</th><th scope="col">Result</th></tr></thead>
                        <tbody>
                            @foreach ($history as $h)
                                <tr class="is-{{ $h->status === 'won' ? 'aligned' : 'unexpected' }}">
                                    <td class="c-date" data-label="Date">{{ $h->date->format('j M') }}</td>
                                    <td class="c-match" data-label="Combo">{{ $h->label() }}</td>
                                    <td class="c-factor" data-label="Legs">{{ $h->legs->where(fn ($p) => $p->hit === true)->count() }} of {{ $h->legs->count() }} landed</td>
                                    <td class="num" data-label="Odds">{{ number_format($h->combined_odds, 2) }}</td>
                                    <td class="c-outcome" data-label="Result"><span class="outcome {{ $h->status === 'won' ? 'aligned' : 'unexpected' }}">{{ $h->statusLabel() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif

    <!-- CTA -->
    <section class="cta">
        <div class="container cta__inner">
            <h2 class="cta__title">Want the full picture?<br><span class="muted">Every individual pick, every day.</span></h2>
            <div class="cta__actions">
                <a class="btn btn--primary" href="{{ route('analysis') }}">Today's analysis
                    <svg class="arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
                <a class="btn btn--ghost" href="{{ route('results') }}">See our track record</a>
            </div>
        </div>
    </section>

@endsection
