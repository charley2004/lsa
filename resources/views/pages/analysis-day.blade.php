@extends('layouts.app')

@php
    $dayLong = $day->format('l j F Y');
    $settledCount = $fixtures->filter(fn ($f) => $f->score)->count();
    $isPast = $day->copy()->endOfDay()->isPast();
@endphp

@section('title', "Football Predictions & Results, {$day->format('j M Y')} | LSA")
@section('description', "All {$fixtures->count()} fixtures LSA analysed on {$dayLong}" . ($settledCount ? ", with final scores and how each read did." : ", with projected goals, form and the model's read.") . ' Educational analysis, 18+.')
@if (! $indexable)
    @section('robots', 'noindex, follow')
@endif

@push('head')
    @php
        $pageUrl = route('analysis.day', $date);
        $daySchema = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'CollectionPage',
                    '@id' => $pageUrl . '#webpage',
                    'url' => $pageUrl,
                    'name' => "Football predictions and results, {$dayLong}",
                    'isPartOf' => ['@id' => url('/') . '#website'],
                    'inLanguage' => 'en',
                    'mainEntity' => [
                        '@type' => 'ItemList',
                        'itemListElement' => $fixtures->values()->map(fn ($f, $i) => [
                            '@type' => 'ListItem',
                            'position' => $i + 1,
                            'url' => $f->top->fixtureUrl(),
                            'name' => "{$f->top->home} vs {$f->top->away}",
                        ])->all(),
                    ],
                ],
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Archive', 'item' => route('analysis.archive')],
                        ['@type' => 'ListItem', 'position' => 3, 'name' => $day->format('j M Y'), 'item' => $pageUrl],
                    ],
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($daySchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    <section class="page-head">
        <div class="hero__bg" aria-hidden="true"><div class="hero__grid"></div><div class="hero__glow"></div></div>
        <div class="container">
            <div class="page-head__inner">
                <nav class="crumbs" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span>
                    <a href="{{ route('analysis.archive') }}">Archive</a><span aria-hidden="true">/</span>
                    <span aria-current="page">{{ $day->format('j M Y') }}</span>
                </nav>
                <h1 class="page-head__title">Football analysis for {{ $dayLong }}</h1>
                <p class="page-head__lede">
                    {{ $fixtures->count() }} {{ \Illuminate\Support\Str::plural('fixture', $fixtures->count()) }} {{ $isPast ? 'we analysed' : 'we are analysing' }} on this day.
                    @if ($settledCount)
                        {{ $settledCount }} {{ $settledCount === 1 ? 'has' : 'have' }} a final score, shown next to how our strongest read did.
                    @endif
                </p>
                @if ($modified)
                    <div class="page-head__meta"><span>Updated {{ \Illuminate\Support\Carbon::parse($modified)->setTimezone(\App\Models\Prediction::displayTimezone())->format('j M, H:i T') }}</span></div>
                @endif
            </div>
        </div>
    </section>

    <section class="section section--soft">
        <div class="container">
            <div class="fx-section" style="margin-top:0">
                <h2>Fixtures</h2>
                <ul class="fx-list">
                    @foreach ($fixtures as $f)
                        @php $p = $f->top; @endphp
                        <li>
                            <a href="{{ $p->fixtureUrl() }}">{{ $p->home }} vs {{ $p->away }}</a>
                            <span class="num">
                                @if ($p->leagueUrl())<a href="{{ $p->leagueUrl() }}">{{ $p->leagueLabel() }}</a>@else{{ $p->leagueLabel() }}@endif · {{ $p->kickoffTime() }}
                                @if ($f->score) · FT {{ $f->score->home_goals }}–{{ $f->score->away_goals }} @endif
                                · {{ $p->market }} {{ number_format(($p->predicted_probability ?? 0) * 100, 1) }}%
                                @if ($p->settled_at) · {{ $p->outcomeLabel() }} @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <nav class="fx-section" aria-label="Other days">
                <ul class="fx-list">
                    @if ($previousDay)
                        <li><a href="{{ route('analysis.day', $previousDay) }}" rel="prev">Previous day: {{ \Illuminate\Support\Carbon::parse($previousDay)->format('l j F Y') }}</a></li>
                    @endif
                    @if ($nextDay)
                        <li><a href="{{ route('analysis.day', $nextDay) }}" rel="next">Next day: {{ \Illuminate\Support\Carbon::parse($nextDay)->format('l j F Y') }}</a></li>
                    @endif
                    <li><a href="{{ route('analysis.archive') }}">All days in the archive</a></li>
                    <li><a href="{{ route('results') }}">Full results ledger</a></li>
                </ul>
            </nav>
        </div>
    </section>
@endsection
