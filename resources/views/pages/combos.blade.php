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
            @unless ($unlocked)
                @include('partials.member-band', $bundles->contains($isLocked) ? [
                    'placement' => 'combos',
                    'kicker' => 'VIP only',
                    'title' => "Today's combos are for VIP members",
                    'text' => "They're built from the model's most likely picks, each one checked against the bookmaker's price. VIP is " . config('lsa.vip_price') . ', or a day pass. Combos lose too, and the record below shows it.',
                ] : [
                    'placement' => 'combos',
                    'title' => 'To get our daily combos, become a member',
                    'text' => 'Sign up free, then unlock Banker 2 Odds and 10 Odds before kickoff with VIP: ' . config('lsa.vip_price') . ', or a day pass.',
                ])
            @endunless
            @if ($bundles->isEmpty())
                <div class="empty">
                    <span class="empty__icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
                    <h3>No combo qualifies right now</h3>
                    <p>A combo only publishes when today's priced picks can reach the target odds; nothing gets force-filled. Check back after the next scan, or see every individual pick on the <a href="{{ route('analysis') }}">analysis page</a>.</p>
                </div>
            @else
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
            <h2 class="cta__title">Want the next combo?<br><span class="muted">Members see it before kickoff.</span></h2>
            <div class="cta__actions">
                <a class="btn btn--primary" href="{{ route('register') }}" data-guest>Create a free account</a>
                <a class="btn btn--primary" href="{{ route('account') }}" data-member>Open my combos</a>
                <a class="btn btn--ghost" href="{{ route('analysis') }}">Today's free picks</a>
            </div>
        </div>
    </section>

@endsection
