<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings\Contracts;

use Zavyn\Core\Admin\Settings\Schema\DTO\Field;
use Zavyn\Core\Admin\Settings\Schema\DTO\Section;
use Zavyn\Core\Admin\Settings\Schema\DTO\SettingsMeta;
use Zavyn\Core\Admin\Settings\Schema\DTO\Tab;

interface SettingsProvider
{
    public static function settings(): SettingsMeta;

    /** @return list<Tab> */
    public static function tabs(): array;

    /** @return list<Section> */
    public static function sections(): array;

    /** @return list<Field> */
    public static function fields(): array;
}
