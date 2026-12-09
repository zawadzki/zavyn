<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings\Render;

use Zavyn\Core\Admin\Branding;
use Zavyn\Core\Admin\Screen;
use Zavyn\Core\Admin\Settings\Kernel\SettingsManager;
use Zavyn\Core\Admin\Settings\Store\HandoverProfile;
use Zavyn\Core\Admin\Settings\Store\SettingsTransfer;
use Zavyn\Core\Debug\Diagnostics;
use Zavyn\Core\Package;
use Zavyn\Core\Services\Capabilities;
use Zavyn\Core\Services\ReportEmail;
use Zavyn\Core\Support\Asset;

final class SettingsPage
{
    /** Tab key of the tools panel (also its URL hash: admin.php?page=zavyn#tools). */
    public const TOOLS_TAB = 'tools';

    public static function register(): void
    {
        add_action('admin_enqueue_scripts', [self::class, 'enqueue'], 20);
    }

    public static function enqueue(): void
    {
        if (!Screen::isZavynSettingsPage()) {
            return;
        }

        Asset::enqueueCoreScript(
            'zavyn-settings-hub',
            'assets/dist/js/settings-hub.js',
            [],
            true
        );

        foreach (SettingsManager::providers() as $p) {
            if (method_exists($p, 'enqueueAssets')) {
                $p::enqueueAssets('toplevel_page_' . Package::PARENT_SLUG);
            }
        }
    }


    public static function render(): void
    {
        if (!Capabilities::canManageZavyn()) {
            echo '<div class="wrap"><p>' . esc_html(sprintf(/* translators: %s: menu name, "Zavyn" or the agency's white-label name */ __('You do not have permission to manage %s settings.', Package::TD), Branding::name())) . '</p></div>';
            return;
        }

        $tabs = SettingsManager::tabs();

        echo '<div class="z-wrap" data-zavyn-tabs="1">';
        echo '<div class="z-wrap-header">';
        echo '<h2 class="z-title">' . esc_html__('Settings', Package::TD) . '</h2>';
        echo '</div>';
        settings_errors(); // "Settings saved.": WordPress only prints it by itself on Settings menu pages

        // Tabs
        echo '<nav class="z-tabs" role="tablist" aria-label="' . esc_attr(sprintf(/* translators: %s: menu name, "Zavyn" or the agency's white-label name */ __('%s settings', Package::TD), Branding::name())) . '">';
        $first = true;
        foreach ($tabs as $t) {
            $panelId = $t->panelId ?: ('zavyn-panel-' . $t->id);
            echo '<button type="button" class="z-tab" role="tab"'
                . ' data-tab="' . esc_attr($t->id) . '"'
                . ' aria-controls="' . esc_attr($panelId) . '"'
                . ' aria-selected="' . ($first ? 'true' : 'false') . '"'
                . '>';
            echo esc_html($t->label);
            echo '</button>';
            $first = false;
        }
        // The site-wide tools get one tab of their own instead of sitting under every module tab.
        echo '<button type="button" class="z-tab" role="tab" data-tab="' . self::TOOLS_TAB . '" aria-controls="zavyn-panel-' . self::TOOLS_TAB . '"'
            . ' aria-selected="' . ($first ? 'true' : 'false') . '">' . esc_html__('Tools', Package::TD) . '</button>';
        echo '</nav>';

        foreach ($tabs as $t) {
            $tabId   = $t->id;
            $panelId = $t->panelId ?: ('zavyn-panel-' . $tabId);

            echo '<section id="' . esc_attr($panelId) . '" class="z-panel z-settings-panel" role="tabpanel" tabindex="0">'
                . '<div class="z-settings-sections">';

            // Find first provider that owns this tab to drive form meta
            $tabProvider = SettingsManager::providerForTab($tabId);

            if ($tabProvider === null) {
                echo '<p class="description">' . esc_html__('No provider registered for this tab.', Package::TD) . '</p>';
                echo '</div></section>';
                continue;
            }

            $meta     = $tabProvider::settings();
            $sections = array_values(array_filter(
                $tabProvider::sections(),
                static fn($s) => $s->tabId === $tabId
            ));
            usort($sections, static fn($a, $b) => ($a->priority <=> $b->priority) ?: strcmp($a->id, $b->id));

            $raw = get_option($meta->option, []);
            $raw = is_array($raw) ? $raw : [];
            $opt = self::mergeDefaults($meta->defaults, $raw);

            echo '<form method="post" action="options.php">';
            settings_fields($meta->group);

            foreach ($sections as $s) {
                echo '<h2>' . esc_html($s->title) . '</h2>';

                if (method_exists($tabProvider, 'sectionDescription')) {
                    $tabProvider::sectionDescription($s->id);
                } elseif ($s->description !== '') {
                    echo '<p class="description">' . wp_kses_post($s->description) . '</p>';
                }

                $fields = array_values(array_filter(
                    $tabProvider::fields(),
                    static fn($f) => $f->sectionId === $s->id
                ));
                usort($fields, static fn($a, $b) => ($a->priority <=> $b->priority) ?: strcmp($a->id, $b->id));

                echo '<table class="form-table" role="presentation">';
                foreach ($fields as $f) {
                    $useRootValue = !empty($f->args['store_root']);
                    $value = $useRootValue
                        ? $opt
                        : (array_key_exists($f->id, $opt) ? $opt[$f->id] : $f->default);

                    echo '<tr>';
                    echo '<th scope="row">';
                    if ($f->label !== '') {
                        // Tie the row label to the control where the control's id is the field id (screen readers, click target).
                        $for = in_array($f->type, ['text', 'number', 'toggle'], true) ? (string) ($f->args['id'] ?? $f->id) : '';
                        echo '<label' . ($for !== '' ? ' for="' . esc_attr($for) . '"' : '') . '>' . esc_html($f->label) . '</label>';
                    }
                    echo '</th>';
                    echo '<td>';
                    FieldRenderer::render($meta, $f, $value);
                    echo '</td>';
                    echo '</tr>';
                }
                echo '</table>';
            }

            submit_button();

            echo '</form>';
            echo '</div></section>';

            $firstPanel = false;
        }

        echo '<section id="zavyn-panel-' . self::TOOLS_TAB . '" class="z-panel z-settings-panel z-tools-panel" role="tabpanel" tabindex="0">'
            . '<div class="z-settings-sections">';
        SettingsTransfer::render();
        HandoverProfile::render();
        ReportEmail::render();
        Diagnostics::render();
        echo '</div></section>';

        echo '</div>';
    }

    /** @param array<string,mixed> $defaults @param array<string,mixed> $raw */
    private static function mergeDefaults(array $defaults, array $raw): array
    {
        foreach ($defaults as $k => $v) {
            if (!array_key_exists($k, $raw)) {
                $raw[$k] = $v;
                continue;
            }
            if (is_array($v) && is_array($raw[$k])) {
                $raw[$k] = self::mergeDefaults($v, $raw[$k]);
            }
        }
        return $raw;
    }
}
