{{-- One combo card. $b: the slip, $locked: hide its games, $stakeOffers: bookmaker links,
     $members: on the members' page (marks games that have started; no links, because an
     upcoming VIP game's own page is locked to the public). --}}
@php
    $chance = $b->modelChance();
    $legIcon = ['won' => '✓', 'lost' => '✕', 'void' => '–', 'pending' => ''];
@endphp
<article class="slip slip--{{ $b->statusClass() }}" data-track-section="combo-{{ $b->type }}" data-date="{{ $b->date->toDateString() }}">
    <header class="slip__head">
        <div>
            <h2 class="slip__title">{{ $b->label() }}</h2>
            <p class="slip__date num">{{ $b->date->format('D j M') }} · {{ $b->legs->count() }} {{ \Illuminate\Support\Str::plural('leg', $b->legs->count()) }}</p>
        </div>
        @if ($b->combined_odds)
            <div class="slip__odds"><span class="num">{{ number_format($b->combined_odds, 2) }}</span><small>combined odds</small></div>
        @endif
    </header>

    @if ($b->type !== \App\Models\AccumulatorBundle::TYPE_WEEKEND_PICKS)
        <div class="slip__meta">
            <span class="slip__status">{{ $b->statusLabel() }}</span>
            @if ($chance !== null)
                <span>Model's chance all legs land: <b class="num">{{ number_format($chance * 100, 0) }}%</b></span>
            @endif
        </div>
    @else
        <p class="slip__strap">{{ $b->strapline() }}</p>
    @endif

    @if ($locked)
        <div class="slip__locked">
            <p><b>{{ $b->legs->count() }} {{ \Illuminate\Support\Str::plural('leg', $b->legs->count()) }} hidden.</b> VIP members see the games before kickoff.</p>
            <a class="btn btn--primary btn--sm" href="{{ route('account') }}">Unlock with VIP</a>
            <a class="btn btn--ghost btn--sm" href="{{ config('lsa.vip_url') }}" rel="noopener" target="_blank">Join VIP on Telegram</a>
        </div>
    @else
    <ol class="slip__legs">
        @foreach ($b->legs as $p)
            @php $state = \App\Models\AccumulatorBundle::legState($p); @endphp
            <li class="leg leg--{{ $state }}">
                <span class="leg__time num">{{ $p->localKickoff()?->format('H:i') ?? 'TBC' }}</span>
                <span class="leg__body">
                    @if ($members ?? false)
                        <span class="leg__match">{{ $p->home }} <span class="vs-sm">vs</span> {{ $p->away }}</span>
                    @else
                        <a class="leg__match" href="{{ $p->fixtureUrl() ?? route('analysis') }}">{{ $p->home }} <span class="vs-sm">vs</span> {{ $p->away }}</a>
                    @endif
                    <span class="leg__pick"><b>{{ $p->market }}</b> · {{ $p->leagueLabel() }}</span>
                </span>
                <span class="leg__right">
                    @if (($members ?? false) && $state === 'pending' && $p->kickoff?->isPast())
                        <span class="leg__score">Started</span>
                    @endif
                    @if ($p->home_goals !== null)
                        <span class="leg__score num">{{ $p->home_goals }}–{{ $p->away_goals }}</span>
                    @endif
                    @if ($p->odds)<span class="leg__odds num">{{ number_format($p->odds, 2) }}</span>@endif
                    @if ($state !== 'pending')<span class="leg__icon" aria-label="{{ $state }}">{{ $legIcon[$state] }}</span>@endif
                </span>
            </li>
        @endforeach
    </ol>
    @endif

    @if (! $locked && $b->status === \App\Models\AccumulatorBundle::STATUS_PENDING && ! $b->isLive() && $stakeOffers->isNotEmpty())
        <div class="combo-panel__stake">
            <p class="combo-panel__stake-label">Build this combo on</p>
            <div class="combo-panel__stake-btns">
                @foreach ($stakeOffers as $offer)
                    <a class="btn btn--ghost btn--sm" href="{{ route('offer.go', $offer->slug) }}" rel="sponsored noopener" target="_blank">{{ $offer->name }}</a>
                @endforeach
            </div>
        </div>
    @endif
</article>
