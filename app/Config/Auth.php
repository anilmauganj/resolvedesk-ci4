<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Shield\Authentication\Authenticators\AccessTokens;
use CodeIgniter\Shield\Authentication\Authenticators\Session;
use CodeIgniter\Shield\Config\Auth as ShieldAuth;

/**
 * ResolveDesk authentication configuration.
 */
class Auth extends ShieldAuth
{
    /**
     * Authentication views.
     */
    public array $views = [
        'login' => 'auth/login',
        'register' => 'auth/register',
        'layout' => 'layouts/auth',

        'action_email_2fa' => '\CodeIgniter\Shield\Views\email_2fa_show',
        'action_email_2fa_verify' => '\CodeIgniter\Shield\Views\email_2fa_verify',
        'action_email_2fa_email' => '\CodeIgniter\Shield\Views\Email\email_2fa_email',

        'action_email_activate_show' => '\CodeIgniter\Shield\Views\email_activate_show',
        'action_email_activate_email' => '\CodeIgniter\Shield\Views\Email\email_activate_email',

        'magic-link-login' => '\CodeIgniter\Shield\Views\magic_link_form',
        'magic-link-message' => '\CodeIgniter\Shield\Views\magic_link_message',
        'magic-link-email' => '\CodeIgniter\Shield\Views\Email\magic_link_email',
    ];

    /**
     * Authentication redirect destinations.
     */
    public array $redirects = [
        'register' => 'dashboard',
        'login' => 'dashboard',
        'logout' => 'login',
        'force_reset' => '/',
        'permission_denied' => '/',
        'group_denied' => '/',
    ];

    /**
     * Enable only the required authentication mechanisms.
     */
    public array $authenticators = [
        'tokens' => AccessTokens::class,
        'session' => Session::class,
    ];

    /**
     * Default authentication mechanism.
     */
    public string $defaultAuthenticator = 'session';

    /**
     * Authentication chain.
     */
    public array $authenticationChain = [
        'session',
        'tokens',
    ];

    /**
     * Global account registration.
     */
    public bool $allowRegistration = true;

    /**
     * Disable passwordless login until account recovery is implemented.
     */
    public bool $allowMagicLinkLogins = false;

    /**
     * Session authentication settings.
     */
    public array $sessionConfig = [
        'field' => 'user',
        'allowRemembering' => false,
        'rememberCookieName' => 'remember',
        'rememberLength' => 30 * DAY,
    ];

    /**
     * Minimum password length for password-based authentication.
     */
    public int $minimumPasswordLength = 15;

    /**
     * Email-based login.
     */
    public array $validFields = [
        'email',
    ];

    /**
     * Use the environment-specific database configuration.
     */
    public ?string $DBGroup = null;
}
