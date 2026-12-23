@extends('layouts.app')

@section('title', 'LSA Members: Free Account and VIP Combos | LSA')
@section('description', 'What an LSA account gives you: every single pick and result free, and the Banker 2 Odds and 5 Odds combos before kickoff with VIP.')

@section('content')
    <section class="page-head" data-track-section="members-head">
        <div class="hero__bg" aria-hidden="true"><div class="hero__grid"></div><div class="hero__glow"></div></div>
        <div class="container members__top">
            <div>
                <p class="kicker">Members</p>
                <h1 class="page-head__title">See the day's combos before kickoff</h1>
                <p class="page-head__lede">Each day we join our most likely picks into slips: a Banker 2 Odds, then up to two 5 Odds. No match is on two slips. VIP members see the games before they start. Everyone sees the result.</p>
                <div class="members__actions">
                    <a class="btn btn--primary" href="{{ route('register') }}">Create a free account</a>
                    <a class="btn btn--ghost" href="{{ route('login') }}">Log in</a>
                </div>
            </div>
            @include('partials.banker-proof')
        </div>
    </section>

    <section class="section section--soft" data-track-section="members-compare">
        <div class="container members__narrow">
            <h2 class="h2">Free account or VIP</h2>
            <div class="compare-wrap">
                <table class="compare">
                    <thead><tr><th scope="col">What you get</th><th scope="col">Free</th><th scope="col">VIP</th></tr></thead>
                    <tbody>
                        @foreach ([
                            ['Single picks with odds and match analysis', true],
                            ['Every past result, won or lost', true],
                            ['Banker 2 Odds before kickoff', false],
                            ['Up to two 5 Odds slips before kickoff', false],
                            ['Booking codes in the VIP Telegram channel', false],
                        ] as [$what, $free])
                            <tr>
                                <th scope="row">{{ $what }}</th>
                                <td>@if ($free)<span class="yes">Yes</span>@else<span class="no">No</span>@endif</td>
                                <td><span class="yes">Yes</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr><th scope="row">Price</th><td>&#8358;0</td><td>{{ config('lsa.vip_price') }},<br>or a day pass</td></tr></tfoot>
                </table>
            </div>

            <h2 class="h2">How to join</h2>
            <ol class="joinsteps">
                <li><b>Create your free account.</b> Your email and a password, nothing else.</li>
                <li><b>Pay for VIP on Telegram.</b> Our VIP bot takes the payment and lets you into the VIP channel.</li>
                <li><b>Tell us your account email.</b> <a href="{{ route('contact') }}">Send it here</a> after paying, and we'll open the combos on your page too.</li>
            </ol>
            <div class="members__actions">
                <a class="btn btn--primary" href="{{ route('register') }}">Create a free account</a>
                <a class="btn btn--ghost" href="{{ config('lsa.vip_url') }}" rel="noopener" target="_blank">Open the VIP bot</a>
            </div>
        </div>
    </section>

    <section class="section" data-track-section="members-faq">
        <div class="container members__narrow">
            <h2 class="h2">Before you pay</h2>
            <div class="faq">
                @foreach ([
                    ['Is there a combo every day?', "No. A combo needs at least 3 strong picks from that day's matches. On quiet days there may be none, and we don't fill the slip with weak games."],
                    ['Do the combos always win?', 'No. One lost game loses the whole slip. Every finished combo stays on the Combos page, won or lost, so you can judge the record yourself.'],
                    ["I'm already in the VIP Telegram channel. Do I pay again?", 'No. Create an account, then send us that email with the contact form and we will add your VIP days to it.'],
                ] as [$q, $a])
                    <details><summary>{{ $q }}<span class="faq__icon" aria-hidden="true"></span></summary><p class="faq__answer">{{ $a }}</p></details>
                @endforeach
            </div>
            <p class="muted members__note">Educational analysis, not betting advice. 18+ · Play responsibly.</p>
        </div>
    </section>
@endsection
