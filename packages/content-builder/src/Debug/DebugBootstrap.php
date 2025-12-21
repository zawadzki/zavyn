<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Debug;

final class DebugBootstrap
{
    public static function register(): void
    {
        add_filter('zavyn/debug/modules', static function (array $modules): array {
            if (!is_admin()) {
                return $modules;
            }

            $modules['content_builder'] = [
                'title'      => 'Content Builder',
                'normalized' => ContentBuilderDebug::collect(),
            ];

            return $modules;
        }, 20);
    }
}
