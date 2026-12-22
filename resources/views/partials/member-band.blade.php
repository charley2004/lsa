{{-- Sign-up prompt on Combos and Analysis. Both versions are printed; the is-member class shows one,
     because these pages are cached for everyone. $placement, optional $kicker / $title / $text. --}}
<aside class="band" data-track-section="member-band-{{ $placement }}">
    <div class="band__text" data-guest>
        <p class="band__kicker">{{ $kicker ?? 'Members' }}</p>
        <h2 class="band__title">{{ $title ?? 'Get our daily combos before kickoff' }}</h2>
        <p>{{ $text ?? 'Create a free account, then unlock Banker 2 Odds and 10 Odds with VIP: ' . config('lsa.vip_price') . ', or a day pass.' }}</p>
    </div>
    <div class="band__actions" data-guest>
        <a class="btn btn--light" href="{{ route('register') }}">Sign up free</a>
        <a class="btn btn--outline" href="{{ route('account') }}">See what you get</a>
    </div>
    <div class="band__text" data-member>
        <p class="band__kicker">Members</p>
        <h2 class="band__title">Your combos are on your page</h2>
        <p>Open it for today's slips and your VIP end date.</p>
    </div>
    <div class="band__actions" data-member><a class="btn btn--light" href="{{ route('account') }}">Open my combos</a></div>
</aside>
