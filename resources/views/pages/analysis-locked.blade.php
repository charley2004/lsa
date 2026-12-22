@extends('layouts.app')

@section('title', $fixture->home . ' vs ' . $fixture->away . ': VIP banker pick | LSA')
@section('description', 'This match is in today\'s LSA Banker 2 Odds, which is for VIP members until it is settled. The result is published for everyone after full time.')

@section('robots', 'noindex, follow')

@section('content')
    <section class="section">
        <div class="container">
            <div class="vip-note" data-track-section="fixture-vip">
                <p class="kicker">VIP only · {{ $fixture->leagueLabel() }} · {{ $fixture->localKickoff()?->format('D j M, H:i T') ?? 'Date TBC' }}</p>
                <h1 class="h2">{{ $fixture->home }} vs {{ $fixture->away }}</h1>
                <p>This match is in today's Banker 2 Odds, built from the model's most likely picks. The pick and the booking code are for VIP members until the match is settled. After full time, the pick and its result are published here and on the <a href="{{ route('results') }}">results page</a>, won or lost.</p>
                <p class="vip-note__price">VIP: {{ config('lsa.vip_price') }}, or a day pass for one day's slips.</p>
                <a class="btn btn--primary" href="{{ config('lsa.vip_url') }}" rel="noopener" target="_blank">Join VIP on Telegram</a>
                <a class="btn btn--ghost" href="{{ route('account') }}">How membership works</a>
            </div>
            <p style="margin-top:24px"><a class="btn btn--ghost btn--sm" href="{{ route('analysis') }}">All free analysis for today</a></p>
            <p class="muted" style="margin-top:24px">Educational analysis, not betting advice. 18+ · Play responsibly.</p>
        </div>
    </section>
@endsection
