<?php

namespace App\Http\Controllers;

use App\Models\AccumulatorBundle;
use App\Models\BookmakerOffer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/** Member accounts: free sign-up, login, password reset, and the members' page. */
class AccountController extends Controller
{
    private const PASSWORD_RULES = ['required', 'string', 'min:8', 'max:72'];

    /** Tells our cached public pages to hide sign-up prompts. Not a login: it only ever changes what is shown. */
    private const MEMBER_HINT = 'lsa_member';

    public function show(Request $request)
    {
        if (! $request->user()) {
            Cookie::queue(Cookie::forget(self::MEMBER_HINT));

            return view('pages.members');
        }
        Cookie::queue(Cookie::make(self::MEMBER_HINT, '1', 60 * 24 * 365, httpOnly: false));
        $vip = $request->user()->isVip();

        return view('auth.account', [
            'user' => $request->user(),
            'vip' => $vip,
            // Never handed to the page for a non-VIP, so the template can't leak them.
            'slips' => $vip
                ? AccumulatorBundle::comboSlips(AccumulatorBundle::with('legs')->upcoming()->get())
                : collect(),
            'stakeOffers' => BookmakerOffer::active()->get(),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $this->normaliseEmail($request);
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => self::PASSWORD_RULES,
            'adult' => ['accepted'],
        ], [
            'email.unique' => 'That email already has an account. Log in instead.',
            'adult.accepted' => "Please confirm you're 18 or older.",
        ]);

        $user = User::create([
            'name' => Str::before($data['email'], '@'),
            'email' => $data['email'],
            'password' => $data['password'],
            'marketing_consent_at' => $request->boolean('marketing') ? now() : null,
        ]);

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->route('account');
    }

    public function login(Request $request): RedirectResponse
    {
        $this->normaliseEmail($request);
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'That email and password don\'t match.']);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('account'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        Cookie::queue(Cookie::forget(self::MEMBER_HINT));
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $this->normaliseEmail($request);
        $request->validate(['email' => ['required', 'email']]);

        try {
            Password::sendResetLink($request->only('email'));
        } catch (\Throwable $e) {
            Log::error('Password reset email failed to send', ['error' => $e->getMessage()]);

            return back()->withInput()->withErrors(['email' => "We couldn't send the email just now. Please try again later."]);
        }

        // Same answer whether or not the account exists.
        return back()->with('status', 'If that email has an account, a reset link is on its way. Check your spam folder too.');
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $this->normaliseEmail($request);
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => self::PASSWORD_RULES,
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            // A new remember token logs out every "keep me logged in" device.
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Password changed. Log in with your new one.')
            : back()->withInput($request->only('email'))->withErrors(['email' => 'This reset link has expired or was already used. Ask for a new one.']);
    }

    private function normaliseEmail(Request $request): void
    {
        $request->merge(['email' => Str::lower(trim((string) $request->string('email')))]);
    }
}
