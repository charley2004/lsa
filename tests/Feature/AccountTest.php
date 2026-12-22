<?php

namespace Tests\Feature;

use App\Filament\Resources\UserResource\Pages\ManageUsers;
use App\Models\AccumulatorBundle;
use App\Models\Prediction;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private function signUp(array $with = [])
    {
        return $this->post(route('register.store'), $with + [
            'email' => ' New.Person@Gmail.com ', 'password' => 'long-enough', 'adult' => '1',
        ]);
    }

    /** A pending banker whose first game has started. */
    private function banker(): AccumulatorBundle
    {
        $this->travelTo(now('Africa/Lagos')->setTime(13, 0));
        $b = AccumulatorBundle::create(['type' => AccumulatorBundle::TYPE_BANKER_2, 'date' => now('Africa/Lagos')->toDateString(), 'combined_odds' => 2.1, 'status' => 'pending']);
        foreach ([-30, 60, 120] as $i => $minutes) {
            $p = Prediction::factory()->create(['home' => "Hidden Home {$i}", 'kickoff' => now()->addMinutes($minutes), 'settled_at' => null, 'home_goals' => null]);
            $b->legs()->attach($p, ['position' => $i]);
        }

        return $b;
    }

    public function test_pages_load_for_guests_and_the_members_page_explains_itself(): void
    {
        foreach (['login', 'register', 'password.request', 'password.reset'] as $name) {
            $this->get(route($name))->assertOk()->assertSee('noindex', false);
        }
        $this->banker();
        $this->get(route('account'))->assertOk()->assertSee('Create a free account')->assertSee('₦25,000')->assertDontSee('Hidden Home');
        $this->get('/account')->assertRedirect('/members');
    }

    public function test_sign_up_makes_a_free_account_that_can_never_be_an_admin(): void
    {
        $this->signUp(['marketing' => '1', 'is_admin' => '1', 'vip_until' => '2099-01-01'])->assertRedirect(route('account'));

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('new.person@gmail.com', $user->email);
        $this->assertFalse($user->is_admin);
        $this->assertFalse($user->isVip());
        $this->assertNotNull($user->marketing_consent_at);
        $this->app['env'] = 'production';
        $this->get('/admin')->assertForbidden();
    }

    public function test_sign_up_rules(): void
    {
        $this->signUp(['adult' => null])->assertSessionHasErrors('adult');
        $this->signUp(['password' => 'short'])->assertSessionHasErrors('password');
        $this->assertSame(0, User::count());

        User::factory()->create(['email' => 'new.person@gmail.com']);
        $this->signUp()->assertSessionHasErrors('email');
    }

    public function test_login_logout_and_throttle(): void
    {
        $user = User::factory()->create(['email' => 'a@b.com', 'password' => 'right-password']);

        $this->post(route('login.store'), ['email' => 'A@b.com', 'password' => 'right-password'])->assertRedirect(route('account'));
        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        for ($i = 0; $i < 9; $i++) {
            $this->post(route('login.store'), ['email' => 'a@b.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->post(route('login.store'), ['email' => 'a@b.com', 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_only_an_active_vip_sees_the_banker(): void
    {
        $this->banker();

        foreach ([null, now()->subMinute()] as $until) {
            $this->actingAs(User::factory()->create(['vip_until' => $until]))->get(route('account'))
                ->assertOk()->assertDontSee('Hidden Home')->assertSee('VIP on Telegram');
        }
        $response = $this->actingAs(User::factory()->create(['vip_until' => now()->addDay()]))->get(route('account'));
        $response->assertOk()->assertSee('Banker 2 Odds')->assertSee('Hidden Home 2');
        $this->assertSame(1, substr_count($response->getContent(), '>Started<'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_a_vips_visit_never_unlocks_the_public_cached_page(): void
    {
        config(['lsa.page_cache' => true, 'lsa.page_cache_store' => 'array']);
        $this->banker();

        $this->actingAs(User::factory()->create(['vip_until' => now()->addDay()]))->get(route('combos'))->assertDontSee('Hidden Home');
        $this->get(route('combos'))->assertSee('Sign up free')->assertHeader('X-Page-Cache', 'HIT')->assertDontSee('Hidden Home');
    }

    public function test_combos_and_analysis_invite_visitors_even_without_a_combo(): void
    {
        foreach (['combos', 'analysis'] as $name) {
            $this->get(route($name))->assertOk()->assertSee(route('register'))->assertSee('Sign up free');
        }
    }

    public function test_the_member_hint_cookie_follows_the_login(): void
    {
        $this->actingAs(User::factory()->create())->get(route('account'))->assertCookie('lsa_member', '1');
        $this->post(route('logout'))->assertCookieExpired('lsa_member');
    }

    public function test_password_reset(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'a@b.com']);

        $this->post(route('password.email'), ['email' => 'nobody@b.com'])->assertSessionHasNoErrors()->assertSessionHas('status');
        Notification::assertNothingSent();
        $this->post(route('password.email'), ['email' => 'a@b.com'])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $n) use ($user) {
            $url = $n->toMail($user)->actionUrl;
            $this->assertSame('/reset-password', parse_url($url, PHP_URL_PATH), 'the token must stay out of the tracked path');
            $this->get($url)->assertOk()->assertSee($n->token)->assertSee('a@b.com');

            $new = ['token' => $n->token, 'email' => 'a@b.com', 'password' => 'brand-new-one'];
            $this->post(route('password.update'), $new)->assertRedirect(route('login'));
            $this->assertTrue(Hash::check('brand-new-one', $user->fresh()->password));
            $this->post(route('password.update'), $new)->assertSessionHasErrors('email'); // one use only

            return true;
        });
    }

    public function test_admin_sees_members_and_can_set_vip(): void
    {
        $member = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        Livewire::test(ManageUsers::class)
            ->assertCanSeeTableRecords([$member])
            ->assertCanNotSeeTableRecords([$admin])
            ->callTableAction('edit', $member, ['vip_until' => '2030-01-05 12:00'])
            ->assertHasNoTableActionErrors();

        $this->assertSame('2030-01-05 11:00', $member->fresh()->vip_until->format('Y-m-d H:i')); // Lagos -> UTC
    }
}
