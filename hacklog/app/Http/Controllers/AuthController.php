<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\EntraService;
use App\Services\LdapService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Entra Authentication Controller
 *
 * Handles NetID-based login via Microsoft Entra ID with local user authorization.
 * Authentication flow:
 * 1. User visits /login -> chooses NetID login
 * 2. Entra authenticates and returns claims (including NetID)
 * 3. Check if local user exists and is active
 * 4. If authorized, log user in via Laravel Auth
 * 5. Redirect to intended URL (or dashboard)
 */
class AuthController extends Controller
{
    public function __construct(
        protected EntraService $entraService,
        protected LdapService $ldapService,
    ) {}

    /**
     * Show login page with NetID instructions.
     */
    public function showLoginForm()
    {
        return view('auth.login');
    }

    /**
     * Initiate Entra login - redirect user to Microsoft Entra ID.
     * When ENTRA_MASQUERADE is set, skip Entra and use the masquerade NetID.
     */
    public function redirect()
    {
        $masqueradeNetid = config('hacklog_auth.masquerade_netid');

        Log::info('Login attempt', [
            'masquerade_enabled' => ! empty($masqueradeNetid),
            'masquerade_netid' => $masqueradeNetid,
        ]);

        if ($masqueradeNetid) {
            Log::info('Using Entra masquerade mode', ['netid' => $masqueradeNetid]);

            return $this->handleMasqueradeLogin($masqueradeNetid);
        }

        Log::info('Proceeding with Entra authentication');

        return $this->entraService->generateRedirect();
    }

    /**
     * Handle masquerade login (development only).
     */
    protected function handleMasqueradeLogin($netid)
    {
        return $this->authorizeAndLogin($netid, masquerade: true);
    }

    /**
     * Handle Entra OIDC callback after successful authentication.
     */
    public function callback(Request $request)
    {
        try {
            $entraData = $this->entraService->handleCallback();
        } catch (\Throwable $e) {
            Log::error('Entra callback error.', ['exception' => $e]);

            return redirect()->route('login')->with('error', 'Authentication failed. Please try again.');
        }

        $netid = $entraData['netid'] ?? null;

        if (! is_string($netid) || $netid === '') {
            return redirect()->route('login')->with('error', 'Unable to retrieve your NetID from the login service.');
        }

        return $this->authorizeAndLogin($netid, entraData: $entraData);
    }

    /**
     * Apply Hacklog access rules, then create a Laravel session.
     */
    protected function authorizeAndLogin(string $netid, bool $masquerade = false, ?array $entraData = null)
    {
        $user = User::where('netid', $netid)->first();

        if (! $user) {
            if (config('hacklog_auth.auto_create_users', false)) {
                $user = $this->autoCreateUser($netid, $entraData);

                if (! $user) {
                    return redirect()->route('login')->with('error',
                        'Failed to create your account. Please contact an administrator.');
                }
            } else {
                Log::warning(($masquerade ? 'Masquerade' : 'Entra').' login denied - no local user found', ['netid' => $netid]);

                return redirect()->route('login')->with('error',
                    $masquerade
                        ? 'Access denied. NetID "'.$netid.'" is not authorized for this application. Please create this user first.'
                        : 'Access denied. Your NetID is not authorized for this application. Please contact an administrator.');
            }
        }

        if (! $user->isActive()) {
            Log::warning(($masquerade ? 'Masquerade' : 'Entra').' login denied - inactive user', [
                'netid' => $netid,
                'user_id' => $user->id,
            ]);

            return redirect()->route('login')->with('error',
                'Your account is inactive. Please contact an administrator.');
        }

        $this->refreshUserFromLdap($user);

        Auth::login($user, false);
        request()->session()->regenerate();

        Log::info('Successful '.($masquerade ? 'masquerade' : 'Entra').' login', [
            'netid' => $netid,
            'user_id' => $user->id,
        ]);

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Auto-create a user from Entra authentication.
     */
    protected function autoCreateUser(string $netid, ?array $entraData = null): ?User
    {
        try {
            $ldapData = $this->ldapService->lookupUser($netid);

            $name = $ldapData['name']
                ?? ((is_string($entraData['name'] ?? null) && $entraData['name'] !== '') ? $entraData['name'] : null)
                ?? $netid;
            $email = $ldapData['email']
                ?? ((is_string($entraData['email'] ?? null) && $entraData['email'] !== '') ? $entraData['email'] : null)
                ?? "{$netid}@uconn.edu";

            $user = User::create([
                'netid' => $netid,
                'name' => $name,
                'email' => $email,
                'role' => config('hacklog_auth.default_role', 'team'),
                'active' => true,
                'password' => '',
            ]);

            Log::info('Auto-created Entra user', ['netid' => $netid, 'user_id' => $user->id]);

            return $user;
        } catch (\Exception $e) {
            Log::error('Failed to auto-create Entra user', [
                'netid' => $netid,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Logout user from the application.
     */
    public function logout(Request $request)
    {
        $user = Auth::user();

        if ($user) {
            Log::info('User logout', ['netid' => $user->netid, 'user_id' => $user->id]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('message', 'You have been logged out.');
    }

    /**
     * Refresh user's name and email from LDAP (optional enhancement).
     */
    protected function refreshUserFromLdap(User $user): void
    {
        try {
            $ldapData = $this->ldapService->lookupUser($user->netid);

            if ($ldapData) {
                $needsUpdate = false;

                if ($user->name !== $ldapData['name']) {
                    $user->name = $ldapData['name'];
                    $needsUpdate = true;
                }

                if ($user->email !== $ldapData['email']) {
                    $user->email = $ldapData['email'];
                    $needsUpdate = true;
                }

                if ($needsUpdate) {
                    $user->save();
                    Log::info('Updated user details from LDAP', ['netid' => $user->netid]);
                }
            }
        } catch (\Exception $e) {
            Log::warning('Failed to refresh user from LDAP', [
                'netid' => $user->netid,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
