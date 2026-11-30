<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;

class SocialController extends Controller
{
    public function redirectToGoogle(): RedirectResponse
    {
        request()->session()->forget('pending_google_registration');

        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback(): RedirectResponse
    {
        return $this->callback('google');
    }

    public function showGoogleConfirmation(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('pending_google_registration')) {
            return redirect()->route('login');
        }

        return view('auth.google-confirm');
    }

    public function confirmGoogleRegistration(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('pending_google_registration');
        if (! is_array($pending)) {
            return redirect()->route('login');
        }

        $request->validate([
            'privacy_accepted' => ['accepted'],
            'terms_accepted' => ['accepted'],
        ], [
            'privacy_accepted.accepted' => 'Debes aceptar el aviso de privacidad para crear tu cuenta.',
            'terms_accepted.accepted' => 'Debes aceptar los términos y condiciones para crear tu cuenta.',
        ]);

        if (User::where('email', $pending['email'])->orWhere('google_id', $pending['id'])->exists()) {
            $request->session()->forget('pending_google_registration');

            return redirect()->route('login')->with('error', 'Esta cuenta ya existe. Inicia sesión nuevamente.');
        }

        $user = User::create([
            'name' => $pending['name'],
            'email' => $pending['email'],
            'google_id' => $pending['id'],
            'avatar' => $pending['avatar'],
            'password' => Str::random(64),
        ]);
        $request->session()->forget('pending_google_registration');
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    private function callback(string $provider): RedirectResponse
    {
        try {
            $socialUser = Socialite::driver($provider)->user();
            $email = $socialUser->getEmail();
            if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return redirect()->route('login')->with('error', 'El proveedor no devolvió un correo válido.');
            }
            $column = $provider.'_id';
            $user = User::where($column, $socialUser->getId())->first()
                ?? User::firstOrNew(['email' => $email]);
            if ($user->exists && $user->{$column} && $user->{$column} !== $socialUser->getId()) {
                return redirect()->route('login')->with('error', 'La cuenta social no coincide con la cuenta registrada.');
            }
            if (! $user->exists) {
                request()->session()->regenerate();
                request()->session()->put('pending_google_registration', [
                    'id' => $socialUser->getId(),
                    'email' => $email,
                    'name' => $socialUser->getName() ?: $email,
                    'avatar' => $socialUser->getAvatar(),
                ]);

                return redirect()->route('auth.google.confirm');
            }
            $user->{$column} = $socialUser->getId();
            $user->avatar = $socialUser->getAvatar();
            $user->save();
            Auth::login($user);
            request()->session()->regenerate();

            return redirect()->route('dashboard');
        } catch (\Exception $exception) {
            report($exception);

            return redirect()->route('login')->with('error', 'No fue posible iniciar sesión con el proveedor.');
        }
    }
}
