{{-- Frame for log in, sign up and password pages: the form, with the real banker record beside it. --}}
@extends('layouts.app')

@section('robots', 'noindex, nofollow')

@section('content')
    <section class="auth">
        <div class="container">
            <div class="auth__card">
                <div class="auth__main">
                    @hasSection('tab')
                        <nav class="auth__tabs" aria-label="Account">
                            <a href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif>Log in</a>
                            <a href="{{ route('register') }}" @if (request()->routeIs('register')) aria-current="page" @endif>Sign up</a>
                        </nav>
                    @endif
                    <h1 class="auth__title">@yield('heading')</h1>
                    <p class="auth__lede">@yield('lede')</p>
                    @if (session('status'))
                        <div class="alert alert--success" role="status"><p>{{ session('status') }}</p></div>
                    @endif
                    @yield('form')
                </div>
                <div class="auth__side">
                    <p class="auth__side-title">What members get</p>
                    <ul class="checks">
                        <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg><span><b>Free account:</b> our single picks with odds, and every past result.</span></li>
                        <li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg><span><b>VIP:</b> Banker 2 Odds and 10 Odds before kickoff, {{ config('lsa.vip_price') }}.</span></li>
                    </ul>
                    @include('partials.banker-proof')
                </div>
            </div>
        </div>
    </section>
@endsection
