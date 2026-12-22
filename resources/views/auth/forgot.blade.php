@extends('auth.shell')

@section('title', 'Forgot your password | LSA')
@section('heading', 'Forgot your password?')
@section('lede', "Enter your email and we'll send you a link to choose a new one.")

@section('form')
    <form method="POST" action="{{ route('password.email') }}" class="form" novalidate data-validate>
        @csrf
        @include('partials.email-field')
        <button type="submit" class="btn btn--primary btn--block" data-busy="One moment">Send the link</button>
    </form>
    <p class="account-alt"><a href="{{ route('login') }}">Back to log in</a></p>
@endsection
