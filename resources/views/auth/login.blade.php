@extends('auth.shell')

@section('title', 'Log in | LSA')
@section('heading', 'Welcome back')
@section('lede', "Log in to see today's combos.")
@section('tab', '1')

@section('form')
    <form method="POST" action="{{ route('login.store') }}" class="form" novalidate data-validate>
        @csrf
        @include('partials.email-field')
        @include('partials.password-field', ['label' => 'Password', 'autocomplete' => 'current-password', 'forgot' => true, 'msg' => 'Enter your password.'])
        <label class="check"><input type="checkbox" name="remember" value="1" checked><span>Keep me logged in</span></label>
        <button type="submit" class="btn btn--primary btn--block" data-busy="One moment">Log in</button>
    </form>
@endsection
