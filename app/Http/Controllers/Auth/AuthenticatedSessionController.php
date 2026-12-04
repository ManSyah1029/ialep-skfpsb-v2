<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CartItem;
use App\Models\Cattle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const DECAY_SECONDS = 60;

    public function create(Request $request): View
    {
        $intendedMap = [
            'checkout' => route('checkout.index'),
            'live-cattle' => route('live-cattle.request'),
            'cart' => route('cart.index'),
        ];

        $requested = (string) $request->query('intended', '');
        if (isset($intendedMap[$requested])) {
            session(['url.intended' => $intendedMap[$requested]]);
        }

        $intendedUrl = (string) session('url.intended', '');
        $authContext = null;

        if (str_contains($intendedUrl, '/checkout')) {
            $authContext = CartItem::totalCountForCurrentActor() > 0
                ? 'Log in to complete checkout. Your shopping cart items are saved.'
                : 'Log in to continue to checkout.';
        } elseif (str_contains($intendedUrl, '/live-cattle')) {
            $cattle = session('intended_cattle_id')
                ? Cattle::query()->where('status', 'active')->find((int) session('intended_cattle_id'))
                : null;
            $authContext = 'Log in to submit your Live Cattle Purchase Request'
                . ($cattle ? " for {$cattle->tag_number}" : '')
                . '.';
        }

        return view('auth.login', ['authContext' => $authContext]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = $this->throttleKey($request);

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
                ]);
        }

        $guestSessionId = $request->session()->getId();

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'That email and password do not match. Check both, or reset your password.',
                ]);
        }

        $user = Auth::user();

        if (! $user->is_active) {
            RateLimiter::clear($throttleKey);
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Your account has been deactivated. Please contact an administrator.',
                ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();
        CartItem::claimGuestCart($guestSessionId, $user);

        AuditLog::record('user.login', $user);

        $defaultTarget = $user->isCustomer() ? route('home') : route('dashboard');

        return redirect()->intended($defaultTarget);
    }

    private function throttleKey(Request $request): string
    {
        return Str::transliterate(Str::lower($request->string('email')) . '|' . $request->ip());
    }

    public function destroy(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            AuditLog::record('user.logout', Auth::user());
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
