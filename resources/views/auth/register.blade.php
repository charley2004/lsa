@extends('layouts.app')

@section('title', 'Create a free account | LSA')
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="section section--soft">
        <div class="container account-narrow">
            <div class="form-card">
                <h1 class="h2">Create a free account</h1>
                <p>Free to join. VIP members also see the Banker 2 Odds and 10 Odds slips here.</p>

                @include('partials.form-alerts')

                <form method="POST" action="{{ route('register.store') }}" class="form" novalidate data-validate>
                    @csrf

                    <div class="field @error('email') is-invalid @enderror">
                        <label for="email">Email address</label>
                        <input class="input" type="email" id="email" name="email" required autocomplete="email" inputmode="email" maxlength="255" value="{{ old('email', request()->query('email')) }}"
                               aria-describedby="email-error" @error('email') aria-invalid="true" @enderror data-msg="Enter a valid email address, like name@gmail.com.">
                        <span class="field__error" id="email-error">{{ $errors->first('email') }}</span>
                    </div>

                    <div class="field @error('password') is-invalid @enderror">
                        <label for="password">Password (at least 8 characters)</label>
                        <input class="input" type="password" id="password" name="password" required autocomplete="new-password" minlength="8" maxlength="72"
                               aria-describedby="password-error" @error('password') aria-invalid="true" @enderror data-msg="Use at least 8 characters.">
                        <span class="field__error" id="password-error">{{ $errors->first('password') }}</span>
                    </div>

                    <div class="field @error('password_confirmation') is-invalid @enderror">
                        <label for="password_confirmation">Type the password again</label>
                        <input class="input" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" minlength="8" maxlength="72"
                               aria-describedby="password_confirmation-error" @error('password_confirmation') aria-invalid="true" @enderror data-msg="Type the same password again.">
                        <span class="field__error" id="password_confirmation-error">{{ $errors->first('password_confirmation') }}</span>
                    </div>

                    <div class="field @error('adult') is-invalid @enderror">
                        <label class="check">
                            <input type="checkbox" name="adult" value="1" required aria-describedby="adult-error" data-msg="Please confirm you're 18 or older." @checked(old('adult'))>
                            <span>I'm 18 or older and I've read the <a href="{{ route('disclaimer') }}">disclaimer</a> and <a href="{{ route('privacy') }}">privacy policy</a>.</span>
                        </label>
                        <span class="field__error" id="adult-error">{{ $errors->first('adult') }}</span>
                    </div>

                    <div class="field @error('marketing') is-invalid @enderror">
                        <label class="check">
                            <input type="checkbox" name="marketing" value="1" @checked(old('marketing'))>
                            <span>Email me free picks and VIP offers. (Optional)</span>
                        </label>
                    </div>

                    <button type="submit" class="btn btn--primary" data-busy="One moment">Create account</button>
                </form>
                <p class="account-alt">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
            </div>
        </div>
    </section>
@endsection
