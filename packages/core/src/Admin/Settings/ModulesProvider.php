<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings;

use Zavyn\Core\Admin\Settings\Contracts\SettingsProvider;
use Zavyn\Core\Admin\Settings\Schema\DTO\Field;
use Zavyn\Core\Admin\Settings\Schema\DTO\Section;
use Zavyn\Core\Admin\Settings\Schema\DTO\SettingsMeta;
use Zavyn\Core\Admin\Settings\Schema\DTO\Tab;
use Zavyn\Core\Package;

final class ModulesProvider implements SettingsProvider
{
    private const SECTION_ID = 'zavyn_modules_section';

    public static function settings(): SettingsMeta
    {
        return new SettingsMeta(
            option: 'zavyn_modules',
            group: 'zavyn_modules',
            page: Package::PARENT_SLUG,
            defaults: [],
            sanitize: [self::class, 'sanitize'],
            panelId: 'zavyn-panel-modules'
        );
    }

    public static function tabs(): array
    {
        return [
            new Tab(
                id: 'modules',
                label: esc_html__('Modules', Package::TD),
                priority: 5,
                panelId: 'zavyn-panel-modules'
            ),
        ];
    }

    public static function sections(): array
    {
        return [
            new Section(
                id: self::SECTION_ID,
                tabId: 'modules',
                title: esc_html__('Modules', Package::TD),
                description: esc_html__(
                    'Enable or disable Zavyn modules. Dependency rules may keep required modules active.',
                    Package::TD
                ),
                priority: 10
            ),
        ];
    }

    public static function fields(): array
    {
        return [
            new Field(
                id: 'modules',
                sectionId: self::SECTION_ID,
                label: esc_html__('Module toggles', Package::TD),
                type: 'modules_toggles',
                default: [],
                args: [
                    'module_ids' => ['security', 'admin-theme', 'content-builder', 'debug'],
                    'store_root' => true,
                    'help'       => esc_html__(
                        'Changes apply on the next page load. Disabled modules remain installed but will not boot.',
                        Package::TD
                    ),
                ],
                priority: 10
            ),
        ];
    }

    public static function sanitize(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $out = [];
        foreach ($value as $key => $enabled) {
            $id = trim((string) $key);
            if ($id === '') {
                continue;
            }
            $out[$id] = self::toBool($enabled);
        }

        return $out;
    }

    private static function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value)) {
            return $value === 1;
        }
        if (is_string($value)) {
            $vv = strtolower(trim($value));
            return $vv === '1' || $vv === 'true' || $vv === 'yes' || $vv === 'on';
        }
        return !empty($value);
    }
}
