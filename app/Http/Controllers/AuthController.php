<?php

namespace App\Http\Controllers;

use App\Models\ArtisanProfile;
use App\Models\User;
use App\Support\GhanaPhone;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $loginInput = trim($validated['login']);
        $remember = $request->boolean('remember');

        $credentials = null;

        if (filter_var($loginInput, FILTER_VALIDATE_EMAIL)) {
            $credentials = [
                'email' => strtolower($loginInput),
                'password' => $validated['password'],
            ];
        } elseif (GhanaPhone::isValid($loginInput)) {
            $credentials = [
                'phone' => GhanaPhone::normalize($loginInput),
                'password' => $validated['password'],
            ];
        }

        if (! $credentials || ! Auth::attempt($credentials, $remember)) {
            throw ValidationException::withMessages([
                'login' => 'These login details do not match our records. Check your email or Ghana phone number and password.',
            ]);
        }

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();

        if ($user->isAdmin()) {
            return redirect()->intended(route('admin.index'));
        }

        return redirect()->intended(route('jobs.index'));
    }

    public function showRegister(): View
    {
        return view('auth.register', [
            'corridors' => config('adwuma.corridors', []),
            'trades' => config('adwuma.trades', []),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $corridors = config('adwuma.corridors', []);
        $trades = config('adwuma.trades', []);
        $allAreas = collect($corridors)->flatten()->all();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:25'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in([User::ROLE_CUSTOMER, User::ROLE_ARTISAN])],
            'trade' => ['required_if:role,artisan', 'nullable', Rule::in(array_keys($trades))],
            'primary_area' => ['required_if:role,artisan', 'nullable', Rule::in($allAreas)],
            'ghana_card_number' => [
                'required_if:role,artisan',
                'nullable',
                'string',
                'regex:/^GHA-\d{9}-\d$/i',
                'unique:artisan_profiles,ghana_card_number',
            ],
            'bio' => ['nullable', 'string', 'max:500'],
        ], [
            'ghana_card_number.regex' => 'Enter a valid Ghana Card number in the format GHA-123456789-0.',
        ]);

        if (! GhanaPhone::isValid($validated['phone'])) {
            throw ValidationException::withMessages([
                'phone' => 'Please enter a valid Ghanaian phone number (e.g. 024 123 4567 or +233241234567).',
            ]);
        }

        $normalizedPhone = GhanaPhone::normalize($validated['phone']);

        if (User::query()->where('phone', $normalizedPhone)->exists()) {
            throw ValidationException::withMessages([
                'phone' => 'An account with this Ghanaian phone number already exists.',
            ]);
        }

        $user = DB::transaction(function () use ($validated, $normalizedPhone, $corridors, $trades): User {
            $user = User::query()->create([
                'name' => trim($validated['name']),
                'email' => strtolower(trim($validated['email'])),
                'phone' => $normalizedPhone,
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
                'reliability_score' => 100.00,
            ]);

            if ($validated['role'] === User::ROLE_ARTISAN) {
                $resolvedCorridor = $this->resolveCorridorForArea($validated['primary_area'], $corridors);
                $tradeMeta = $trades[$validated['trade']];

                ArtisanProfile::query()->create([
                    'user_id' => $user->id,
                    'trade' => $validated['trade'],
                    'corridor' => $resolvedCorridor,
                    'primary_area' => $validated['primary_area'],
                    'ghana_card_number' => strtoupper(trim($validated['ghana_card_number'])),
                    'vetting_status' => ArtisanProfile::STATUS_PENDING,
                    'bio' => isset($validated['bio']) && trim($validated['bio']) !== ''
                        ? trim($validated['bio'])
                        : 'Experienced local '.$validated['trade'].' specialist serving '.$validated['primary_area'].'.',
                    'starting_price_ghs' => $tradeMeta['starting_price_ghs'],
                    'max_estimate_ghs' => $tradeMeta['max_estimate_ghs'],
                    'whats_included' => $tradeMeta['whats_included'],
                    'is_available' => true,
                ]);
            }

            return $user;
        });

        // Normalized Ghana phone is already persisted on $user before dispatching Registered
        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        if ($user->isArtisan()) {
            return redirect()
                ->route('jobs.index')
                ->with('success', 'Your artisan account has been created! Your Ghana Card credentials are pending admin vetting before appearing in the public directory.');
        }

        return redirect()
            ->route('home')
            ->with('success', 'Welcome to AdwumaCheck Ghana! You can now book any verified artisan with milestone escrow protection.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'You have logged out safely.');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
            ? back()->with('success', 'We sent a password reset link to your email.')
            : back()->withErrors(['email' => __($status)]);
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));
                $user->save();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', 'Your password has been updated. You can sign in now.')
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }

    /**
     * Find the corridor name containing the given area.
     *
     * @param  array<string, list<string>>  $corridors
     */
    protected function resolveCorridorForArea(string $area, array $corridors): string
    {
        foreach ($corridors as $corridorName => $areas) {
            if (in_array($area, $areas, true)) {
                return $corridorName;
            }
        }

        return array_key_first($corridors) ?? 'Cape Coast & Central Region';
    }
}
