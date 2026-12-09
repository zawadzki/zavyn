<?php
declare(strict_types=1);

namespace Zavyn\Security\Wp;

use WP_Error;
use Zavyn\Core\Services\Features;
use Zavyn\Core\Support\Hooks;
use Zavyn\Security\Package as SecurityPackage;

final class AuthPolicy
{
    public static function register(Hooks $hooks): void
    {
        $hooks->action(SecurityPackage::ID, 'init', [self::class, 'maybeDisableEmailAuth'], 20, 0);
        $hooks->filter(SecurityPackage::ID, 'authenticate', [self::class, 'maybeBlockEmailLogin'], 20, 3);
        $hooks->action(SecurityPackage::ID, 'login_init', [self::class, 'usernameOnlyLabel'], 10, 0);
    }

    /** The login form asks for "Username", not "Username or Email Address", while email login is off. */
    public static function usernameOnlyLabel(): void
    {
        if (!Features::enabled('disable_email_login')) {
            return;
        }
        add_filter('gettext', static fn(string $translation, string $text, string $domain): string => $domain === 'default' && $text === 'Username or Email Address' ? __('Username') : $translation, 10, 3);
    }

    public static function maybeDisableEmailAuth(): void
    {
        if (!Features::enabled('disable_email_login')) {
            return;
        }

        remove_filter('authenticate', 'wp_authenticate_email_password', 20);
    }

    public static function maybeBlockEmailLogin(mixed $user, string $username, string $password)
    {
        if (!Features::enabled('disable_email_login')) {
            return $user;
        }

        if ($username !== '' && filter_var($username, FILTER_VALIDATE_EMAIL)) {
            return new WP_Error(
                'email_login_disabled',
                __('Logging in with email is disabled.', SecurityPackage::TD)
            );
        }

        return $user;
    }
}
