@extends('layouts.app')

@section('title', 'Your account | LSA')
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="section section--soft">
        <div class="container">
            <header class="account-head">
                <div>
                    <p class="kicker">{{ $vip ? 'VIP member' : 'Free account' }}</p>
                    <h1 class="h2">{{ $vip ? "Today's VIP combos" : 'Welcome to LSA' }}</h1>
                    <p class="muted">
                        {{ $user->email }}
                        @if ($user->vip_until)
                            · VIP {{ $vip ? 'until' : 'ended' }} {{ $user->vip_until->copy()->timezone(\App\Models\Prediction::displayTimezone())->format('D j M Y, H:i T') }}
                        @endif
                    </p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn--ghost btn--sm">Log out</button>
                </form>
            </header>

            @if ($vip)
                @if ($slips->isEmpty())
                    <div class="empty">
                        <h2 class="h2">No combo right now</h2>
                        <p>A combo only comes out when the day's picks are strong enough. Check back later today.</p>
                    </div>
                @else
                    <div class="combo-grid">
                        @foreach ($slips as $b)
                            @include('partials.slip', ['locked' => false, 'members' => true])
                        @endforeach
                    </div>
                @endif
            @else
                <div class="vip-note">
                    <h2 class="h2">{{ $user->vip_until ? 'Your VIP has ended' : 'Unlock the VIP combos' }}</h2>
                    <p>VIP members see the Banker 2 Odds and 10 Odds slips before kickoff. Combos lose too, and every finished one is on the record.</p>
                    <p class="vip-note__price">{{ config('lsa.vip_price') }}, or a day pass.</p>
                    <a class="btn btn--primary" href="{{ config('lsa.vip_url') }}" rel="noopener" target="_blank">{{ $user->vip_until ? 'Renew VIP on Telegram' : 'Join VIP on Telegram' }}</a>
                    <p>Already paid? <a class="text-link" href="{{ route('contact') }}">Tell us</a> with the email above and we'll open the combos here.</p>
                </div>
            @endif

            <div class="account-links">
                <a class="btn btn--ghost btn--sm" href="{{ route('analysis') }}">Today's free picks</a>
                <a class="btn btn--ghost btn--sm" href="{{ route('combos') }}#combo-record">Combo record</a>
                <a class="btn btn--ghost btn--sm" href="{{ route('results') }}">All results</a>
            </div>
            <p class="muted">Educational analysis, not betting advice. 18+ · Play responsibly.</p>
        </div>
    </section>
@endsection
