<?php
declare(strict_types=1);

namespace Zavyn\Tests\Settings;

use Zavyn\AdminTheme\Admin\Settings\AdminThemeProvider;
use Zavyn\ContentBuilder\Admin\Settings\ContentBuilderProvider;
use Zavyn\Core\Admin\Settings\Kernel\ProvidersRegistry;
use Zavyn\Core\Admin\Settings\Kernel\SettingsRegistrar;
use Zavyn\Security\Admin\Settings\SecurityProvider;
use Zavyn\Security\Audit\AuditLog;
use Zavyn\Tests\TestCase;

/** The three real settings providers, registered as the modules do, with their sanitizers attached. */
abstract class SettingsTestCase extends TestCase
{
    /** @var list<class-string> */
    protected array $providers = [SecurityProvider::class, AdminThemeProvider::class, ContentBuilderProvider::class];

    protected function setUp(): void
    {
        parent::setUp();
        $this->pro(false, AuditLog::PRO_FEATURE);
        $GLOBALS['wp_test']['post_types'] = ['post' => 'post', 'page' => 'page'];
        add_action('zavyn/settings/register_providers', function (ProvidersRegistry $r): void {
            foreach ($this->providers as $p) {
                $r->addProvider($p);
            }
        });
        SettingsRegistrar::registerOptions(); // once per process, like once per request
    }
}
