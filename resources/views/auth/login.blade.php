@extends('layouts.app')

@section('title', 'Log in | LSA')
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="section section--soft">
        <div class="container account-narrow">
            <div class="form-card">
                <h1 class="h2">Log in</h1>
                <p>See today's combos and your VIP access.</p>

                @include('partials.form-alerts')

                <form method="POST" action="{{ route('login.store') }}" class="form" novalidate data-validate>
                    @csrf

                    <div class="field @error('email') is-invalid @enderror">
                        <label for="email">Email address</label>
                        <input class="input" type="email" id="email" name="email" required autocomplete="email" inputmode="email" maxlength="255" value="{{ old('email', request()->query('email')) }}"
                               aria-describedby="email-error" @error('email') aria-invalid="true" @enderror data-msg="Enter a valid email address, like name@gmail.com.">
                        <span class="field__error" id="email-error">{{ $errors->first('email') }}</span>
                    </div>

                    <div class="field @error('password') is-invalid @enderror">
                        <label for="password">Password</label>
                        <input class="input" type="password" id="password" name="password" required autocomplete="current-password"
                               aria-describedby="password-error" @error('password') aria-invalid="true" @enderror data-msg="Enter your password.">
                        <span class="field__error" id="password-error">{{ $errors->first('password') }}</span>
                    </div>

                    <div class="field @error('remember') is-invalid @enderror">
                        <label class="check">
                            <input type="checkbox" name="remember" value="1" checked>
                            <span>Keep me logged in</span>
                        </label>
                    </div>

                    <button type="submit" class="btn btn--primary" data-busy="One moment">Log in</button>
                </form>
                <p class="account-alt"><a href="{{ route('password.request') }}">Forgot your password?</a></p>
                <p class="account-alt">New here? <a href="{{ route('register') }}">Create a free account</a></p>
            </div>
        </div>
    </section>
@endsection
