<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    public function create(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset(
            [...$validated, 'is_active' => true],
            function (User $user, string $password): void {
                DB::transaction(function () use ($user, $password): void {
                    $user->forceFill([
                        'password' => $password,
                        'remember_token' => Str::random(60),
                    ])->save();

                    // Anyone still signed in with the old password has to log in again.
                    if (config('session.driver') === 'database') {
                        DB::table(config('session.table'))->where('user_id', $user->id)->delete();
                    }

                    AuditLog::record('user.password_reset', $user, null, null, $user->id);
                });

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            // One message for a wrong email and an old link, so this form cannot be used to look up accounts.
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'This reset link has expired or does not match this email. Request a new link.']);
        }

        return redirect()
            ->route('login')
            ->with('status', 'Password changed. Log in with your new password.');
    }
}
