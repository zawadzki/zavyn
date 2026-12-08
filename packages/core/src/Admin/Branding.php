<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin;

use Zavyn\Core\Package;
use Zavyn\Core\Services\Features;
use Zavyn\Core\Services\License;

/**
 * Agency white-label (Pro): hides Zavyn branding in wp-admin. On when the licence allows white_label and the
 * zavyn/white_label filter says so (Admin Theme's setting, or the white_label feature flag).
 */
final class Branding
{
    public const FEATURE = 'white_label';

    public static function register(): void
    {
        add_filter('zavyn/features/defaults', static fn(array $d): array => $d + [
            self::FEATURE => ['default' => false, 'requires_pro' => true],
        ]);
    }

    public static function whiteLabel(): bool
    {
        return License::allows(self::FEATURE) && (bool) apply_filters('zavyn/white_label', Features::enabled(self::FEATURE));
    }

    /** Menu and header name: "Zavyn", or the agency's label (zavyn/white_label/name) while white-labelled. */
    public static function name(): string
    {
        if (!self::whiteLabel()) {
            return __('Zavyn', Package::TD);
        }
        $name = trim((string) apply_filters('zavyn/white_label/name', ''));
        return $name !== '' ? $name : __('Site settings', Package::TD);
    }
}
