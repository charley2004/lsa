@extends('layouts.app')

@section('title', 'Football Analysis Archive: Every Fixture by Day | LSA')
@section('description', 'Every fixture LSA has analysed, by day: pre-match projected goals, form and the model\'s read, then the final score and how the read did. Educational analysis, 18+.')

@section('content')
    <section class="page-head">
        <div class="hero__bg" aria-hidden="true"><div class="hero__grid"></div><div class="hero__glow"></div></div>
        <div class="container">
            <div class="page-head__inner">
                <nav class="crumbs" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span>
                    <span aria-current="page">Archive</span>
                </nav>
                <h1 class="page-head__title">Analysis archive</h1>
                <p class="page-head__lede">Every fixture we have analysed, grouped by match day. Each page keeps its pre-match read and gains the final score, so nothing is quietly removed.</p>
            </div>
        </div>
    </section>

    <section class="section section--soft">
        <div class="container">
            @if ($leagues->isNotEmpty())
                <div class="fx-section" style="margin-top:0">
                    <h2>By league</h2>
                    <ul class="fx-list">
                        @foreach ($leagues as $l)
                            <li><a href="{{ $l->leagueUrl() }}">{{ $l->leagueLabel() }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @forelse ($byMonth as $month => $monthDays)
                <div class="fx-section">
                    <h2>{{ $month }}</h2>
                    <ul class="fx-list">
                        @foreach ($monthDays as $date => $count)
                            <li>
                                <a href="{{ route('analysis.day', $date) }}">{{ \Illuminate\Support\Carbon::parse($date)->format('l j F Y') }}</a>
                                <span class="num">{{ $count }} {{ \Illuminate\Support\Str::plural('fixture', $count) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <p>No fixtures yet. See <a href="{{ route('analysis') }}">today's analysis</a>.</p>
            @endforelse
        </div>
    </section>
@endsection
