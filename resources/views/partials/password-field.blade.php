{{-- Password box with a show / hide button. $label, $autocomplete, $msg; optional $forgot, $hint, $min. --}}
<div class="field @error('password') is-invalid @enderror">
    <div class="field__top">
        <label for="password">{{ $label }}</label>
        @if ($forgot ?? false)<a href="{{ route('password.request') }}">Forgot password?</a>@endif
    </div>
    <div class="reveal">
        <input class="input" type="password" id="password" name="password" required maxlength="72" @if ($min ?? false) minlength="{{ $min }}" @endif
               autocomplete="{{ $autocomplete }}" aria-describedby="password-error" @error('password') aria-invalid="true" @enderror data-msg="{{ $msg }}">
        <button type="button" class="reveal__btn" data-reveal-password aria-label="Show password" aria-pressed="false" aria-controls="password">
            <svg class="reveal__on" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg class="reveal__off" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.6 5.1A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3 3.8M6.6 6.6A16.6 16.6 0 0 0 2 12s3.6 7 10 7a10 10 0 0 0 5.4-1.6M9.9 9.9a3 3 0 0 0 4.2 4.2M3 3l18 18"/></svg>
        </button>
    </div>
    @if ($hint ?? false)<p class="field__hint">{{ $hint }}</p>@endif
    <span class="field__error" id="password-error">{{ $errors->first('password') }}</span>
</div>
