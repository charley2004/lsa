{{-- The latest finished Banker 2 Odds, won or lost: real proof beside a sign-up form. Not for /combos,
     where the Operator bot reads the slips on the page. --}}
@php $proof = \App\Models\AccumulatorBundle::bankerProof(); @endphp
@if ($proof['latest'])
    <div class="proof">
        <p class="proof__label">Latest finished banker</p>
        @include('partials.slip', ['b' => $proof['latest'], 'locked' => false, 'members' => true, 'stakeOffers' => collect()])
        <p class="proof__record">Banker 2 Odds record: <b class="num">{{ $proof['won'] }}</b> won of <b class="num">{{ $proof['graded'] }}</b> so far. Every one stays public.</p>
    </div>
@endif
