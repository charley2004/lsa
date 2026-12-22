@extends('layouts.app')

@section('title', 'Forgot your password | LSA')
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="section section--soft">
        <div class="container account-narrow">
            <div class="form-card">
                <h1 class="h2">Forgot your password?</h1>
                <p>Enter your email and we'll send you a link to choose a new one.</p>

                @include('partials.form-alerts')

                <form method="POST" action="{{ route('password.email') }}" class="form" novalidate data-validate>
                    @csrf

                    <div class="field @error('email') is-invalid @enderror">
                        <label for="email">Email address</label>
                        <input class="input" type="email" id="email" name="email" required autocomplete="email" inputmode="email" maxlength="255" value="{{ old('email', request()->query('email')) }}"
                               aria-describedby="email-error" @error('email') aria-invalid="true" @enderror data-msg="Enter a valid email address, like name@gmail.com.">
                        <span class="field__error" id="email-error">{{ $errors->first('email') }}</span>
                    </div>

                    <button type="submit" class="btn btn--primary" data-busy="One moment">Send the link</button>
                </form>
                <p class="account-alt"><a href="{{ route('login') }}">Back to log in</a></p>
            </div>
        </div>
    </section>
@endsection
