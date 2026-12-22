@extends('auth.shell')

@section('title', 'Create a free account | LSA')
@section('heading', 'Create your free account')
@section('lede', "It takes a few seconds. You only pay if you want VIP.")
@section('tab', '1')

@section('form')
    <form method="POST" action="{{ route('register.store') }}" class="form" novalidate data-validate>
        @csrf
        @include('partials.email-field')
        @include('partials.password-field', ['label' => 'Choose a password', 'autocomplete' => 'new-password', 'min' => 8, 'hint' => 'At least 8 characters.', 'msg' => 'Use at least 8 characters.'])
        <div class="field @error('adult') is-invalid @enderror">
            <label class="check">
                <input type="checkbox" name="adult" value="1" required aria-describedby="adult-error" data-msg="Please confirm you're 18 or older." @checked(old('adult'))>
                <span>I'm 18 or older and I've read the <a href="{{ route('disclaimer') }}">disclaimer</a> and <a href="{{ route('privacy') }}">privacy policy</a>.</span>
            </label>
            <span class="field__error" id="adult-error">{{ $errors->first('adult') }}</span>
        </div>
        <label class="check"><input type="checkbox" name="marketing" value="1" @checked(old('marketing'))><span>Email me free picks and VIP offers (optional).</span></label>
        <button type="submit" class="btn btn--primary btn--block" data-busy="One moment">Create free account</button>
    </form>
@endsection
