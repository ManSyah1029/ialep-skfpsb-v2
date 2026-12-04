<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

use function Illuminate\Support\defer;

class PasswordResetLinkController extends Controller
{
    private const MAX_REQUESTS = 5;
    private const DECAY_SECONDS = 600;

    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $throttleKey = 'password-reset-link|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_REQUESTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);

            return back()
                ->withInput()
                ->withErrors(['email' => "Too many reset requests. Try again in {$minutes} min."]);
        }

        RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

        // Sent after the response, so the reply looks and takes the same whether or not the account exists.
        defer(fn () => Password::sendResetLink(['email' => $validated['email'], 'is_active' => true]));

        return back()->with(
            'status',
            "If {$validated['email']} has an account, a reset link is on its way. It works for "
                . config('auth.passwords.users.expire') . ' minutes. Check your spam folder too.'
        );
    }
}
