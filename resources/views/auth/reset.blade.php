@extends('auth.shell')

@section('title', 'Choose a new password | LSA')
@section('heading', 'Choose a new password')
@section('lede', "You'll log in with it next.")

{{-- The address holds the reset token: don't pass it on to other sites or our own page tracking. --}}
@push('head')<meta name="referrer" content="no-referrer">@endpush

@section('form')
    <form method="POST" action="{{ route('password.update') }}" class="form" novalidate data-validate>
        @csrf
        <input type="hidden" name="token" value="{{ old('token', request()->query('token')) }}">
        @include('partials.email-field')
        @include('partials.password-field', ['label' => 'New password', 'autocomplete' => 'new-password', 'min' => 8, 'hint' => 'At least 8 characters.', 'msg' => 'Use at least 8 characters.'])
        <button type="submit" class="btn btn--primary btn--block" data-busy="One moment">Save password</button>
    </form>
    <p class="account-alt"><a href="{{ route('login') }}">Back to log in</a></p>
@endsection
