@extends('layouts.app')

@section('title', 'Choose a new password | LSA')
@section('robots', 'noindex, nofollow')

{{-- The address holds the reset token: don't pass it on to other sites or our own page tracking. --}}
@push('head')<meta name="referrer" content="no-referrer">@endpush

@section('content')
    <section class="section section--soft">
        <div class="container account-narrow">
            <div class="form-card">
                <h1 class="h2">Choose a new password</h1>
                <p>Then log in with it.</p>

                @include('partials.form-alerts')

                <form method="POST" action="{{ route('password.update') }}" class="form" novalidate data-validate>
                    @csrf
                    <input type="hidden" name="token" value="{{ old('token', request()->query('token')) }}">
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

                    <button type="submit" class="btn btn--primary" data-busy="One moment">Save password</button>
                </form>
            </div>
        </div>
    </section>
@endsection
