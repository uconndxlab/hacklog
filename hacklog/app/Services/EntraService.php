<?php

namespace App\Services;

use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Microsoft Entra ID authentication via OpenID Connect (socialiteproviders/openidconnect).
 */
class EntraService
{
    /**
     * The Socialite driver name registered by socialiteproviders/openidconnect.
     */
    protected string $driver = 'openidconnect';

    /**
     * Initialize the OIDC flow by redirecting to Entra ID.
     */
    public function generateRedirect(): RedirectResponse
    {
        return Socialite::driver($this->driver)->redirect();
    }

    /**
     * Handle the Entra callback and extract NetID plus profile claims.
     */
    public function handleCallback(): array
    {
        /** @var SocialiteUser $socialiteUser */
        $socialiteUser = Socialite::driver($this->driver)->user();

        $rawUser = $socialiteUser->getRaw() ?? [];
        $netid = null;

        if (is_array($rawUser)) {
            $netid = $rawUser['NetID']
                ?? $rawUser['netid']
                ?? $rawUser['onPremisesSamAccountName']
                ?? null;
        }

        if (! $netid) {
            $principal = $rawUser['preferred_username']
                ?? $rawUser['userPrincipalName']
                ?? $rawUser['upn']
                ?? $socialiteUser->getEmail();

            if ($principal && str_contains($principal, '@')) {
                $netid = explode('@', $principal)[0];
            } else {
                $netid = $principal;
            }
        }

        $email = $socialiteUser->getEmail() ?? ($rawUser['mail'] ?? ($rawUser['userPrincipalName'] ?? null));
        $name = $socialiteUser->getName() ?? ($rawUser['displayName'] ?? null);

        return [
            'netid' => $netid,
            'email' => $email,
            'name' => $name,
            'socialite_user' => $socialiteUser,
            'raw' => $rawUser,
        ];
    }
}
