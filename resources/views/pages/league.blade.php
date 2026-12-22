@extends('layouts.app')

@section('title', "{$league} Predictions & Results | LSA")
@section('description', "{$league} predictions: projected goals (xG), recent form and the model's read for upcoming matches, plus the final score and outcome of every recent read. Educational analysis, 18+.")

@push('head')
    @php
        $leagueSchema = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'CollectionPage',
                    '@id' => $pageUrl . '#webpage',
                    'url' => $pageUrl,
                    'name' => "{$league} predictions and results",
                    'isPartOf' => ['@id' => url('/') . '#website'],
                    'inLanguage' => 'en',
                ],
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Analysis', 'item' => route('analysis')],
                        ['@type' => 'ListItem', 'position' => 3, 'name' => $league, 'item' => $pageUrl],
                    ],
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($leagueSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    <section class="page-head">
        <div class="hero__bg" aria-hidden="true"><div class="hero__grid"></div><div class="hero__glow"></div></div>
        <div class="container">
            <div class="page-head__inner">
                <nav class="crumbs" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span>
                    <a href="{{ route('analysis') }}">Analysis</a><span aria-hidden="true">/</span>
                    <span aria-current="page">{{ $league }}</span>
                </nav>
                <h1 class="page-head__title">{{ $league }} predictions</h1>
                <p class="page-head__lede">Our model's read on upcoming {{ $league }} matches, and how the recent ones ended. Open a match for projected goals, form and head-to-head.</p>
            </div>
        </div>
    </section>

    <section class="section section--soft">
        <div class="container">
            @foreach (['Upcoming matches' => $upcoming, 'Recent results' => $results] as $heading => $matches)
                <div class="fx-section" @if ($loop->first) style="margin-top:0" @endif>
                    <h2>{{ $heading }}</h2>
                    @if ($matches->isEmpty())
                        <p>None right now. New fixtures appear after the next scan.</p>
                    @else
                        <ul class="fx-list">
                            @foreach ($matches as $p)
                                <li>
                                    <a href="{{ $p->fixtureUrl() }}">{{ $p->home }} vs {{ $p->away }}</a>
                                    <span class="num">
                                        {{ $p->localKickoff()?->format('D j M Y, H:i T') ?? 'Date TBC' }}
                                        @if ($p->settled_at) · FT {{ $p->home_goals }}–{{ $p->away_goals }} @endif
                                        · {{ $p->market }} {{ number_format($p->predicted_probability * 100, 1) }}%
                                        @if ($p->settled_at) · {{ $p->outcomeLabel() }} @endif
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endforeach

            <p style="margin-top:32px">
                <a class="btn btn--ghost btn--sm" href="{{ route('analysis') }}">Today's football predictions</a>
                <a class="btn btn--ghost btn--sm" href="{{ route('analysis.archive') }}">All leagues and days</a>
            </p>
        </div>
    </section>
@endsection
