<div class="field @error('email') is-invalid @enderror">
    <label for="email">Email address</label>
    <input class="input" type="email" id="email" name="email" required maxlength="255" autocomplete="email" inputmode="email"
           value="{{ old('email', request()->query('email')) }}" placeholder="you@gmail.com"
           aria-describedby="email-error" @error('email') aria-invalid="true" @enderror data-msg="Enter a valid email address, like you@gmail.com.">
    <span class="field__error" id="email-error">{{ $errors->first('email') }}</span>
</div>
