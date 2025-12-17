<?php
declare(strict_types=1);

namespace Zavyn\Core\Wp\Security;

use WP_Error;
use Zavyn\Core\Admin\Settings\SecuritySettings;

final class AuthPolicy
{
    public static function register(): void
    {
        add_action('init', [self::class, 'maybeDisableEmailAuth'], 20);
        add_filter('authenticate', [self::class, 'maybeBlockEmailLogin'], 20, 3);
    }

    public static function maybeDisableEmailAuth(): void
    {
        if (!SecuritySettings::enabled('disable_email_login')) {
            return;
        }
        remove_filter('authenticate', 'wp_authenticate_email_password', 20);
    }

    public static function maybeBlockEmailLogin($user, string $username, string $password)
    {
        if (!SecuritySettings::enabled('disable_email_login')) {
            return $user;
        }

        if ($username !== '' && filter_var($username, FILTER_VALIDATE_EMAIL)) {
            return new WP_Error('email_login_disabled', __('Logging in with email is disabled.', 'zavyn-core'));
        }

        return $user;
    }
}
