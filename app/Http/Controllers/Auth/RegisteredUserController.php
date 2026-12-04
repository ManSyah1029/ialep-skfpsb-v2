<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CartItem;
use App\Models\Cattle;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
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
                ? 'Create an account to complete checkout. Your shopping cart items are saved.'
                : 'Create an account to continue to checkout.';
        } elseif (str_contains($intendedUrl, '/live-cattle')) {
            $cattle = session('intended_cattle_id')
                ? Cattle::query()->where('status', 'active')->find((int) session('intended_cattle_id'))
                : null;
            $authContext = 'Create an account to submit your Live Cattle Purchase Request'
                . ($cattle ? " for {$cattle->tag_number}" : '')
                . '.';
        }

        return view('auth.register', ['authContext' => $authContext]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);

        $guestSessionId = $request->session()->getId();

        Auth::login($user);
        $request->session()->regenerate();
        CartItem::claimGuestCart($guestSessionId, $user);

        AuditLog::record('user.registered', $user, null, ['role' => User::ROLE_CUSTOMER], $user->id);

        return redirect()->intended(route('home'));
    }
}
