<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SocialAccount;
use App\Models\User;
use App\Notifications\WelcomeNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Contracts\User as ProviderUser;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class SocialAuthController extends Controller
{
    public const array PROVIDERS = ['google' => 'Google', 'github' => 'GitHub', 'facebook' => 'Facebook'];

    public function redirect(string $provider): SymfonyRedirectResponse
    {
        return Socialite::driver($provider)->redirect();
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        if ($request->has('error')) {
            return $this->failed($provider);
        }

        try {
            $providerUser = Socialite::driver($provider)->user();
        } catch (Throwable $e) {
            report($e);

            return $this->failed($provider);
        }

        Auth::login($this->findOrCreateUser($provider, $providerUser));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function findOrCreateUser(string $provider, ProviderUser $providerUser): User
    {
        // GitHub returns an int; Socialite's @return string is not enforced.
        $identity = ['provider' => $provider, 'provider_user_id' => (string) $providerUser->getId()];
        $existing = fn (): ?User => SocialAccount::where($identity)->first()?->user;

        if ($user = $existing()) {
            return $user;
        }

        try {
            $user = DB::transaction(function () use ($identity, $providerUser): User {
                $user = User::create([
                    'name' => $providerUser->getName() ?: $providerUser->getNickname() ?: 'User',
                    'email' => $providerUser->getEmail(),
                ]);
                $user->socialAccounts()->create($identity);

                return $user;
            });
        } catch (UniqueConstraintViolationException $e) {
            // A concurrent callback created the same identity first.
            return $existing() ?? throw $e;
        }

        $this->sendWelcome($user);

        return $user;
    }

    private function sendWelcome(User $user): void
    {
        if (! $user->email) {
            Log::info('No welcome mail: provider returned no email.', ['user_id' => $user->id]);

            return;
        }

        try {
            $user->notify(new WelcomeNotification);
        } catch (Throwable $e) {
            // A broker outage must not block the login.
            report($e);
        }
    }

    private function failed(string $provider): RedirectResponse
    {
        return redirect()->route('home')
            ->with('error', 'Sign-in with '.self::PROVIDERS[$provider].' failed. Please try again.');
    }
}
