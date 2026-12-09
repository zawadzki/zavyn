<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings\Render\Fields;

use Zavyn\Core\Admin\Settings\Schema\DTO\Field;
use Zavyn\Core\Admin\Settings\Schema\DTO\SettingsMeta;
use Zavyn\Core\Kernel;

final class ModulesTogglesField
{
    public static function render(SettingsMeta $meta, Field $f, mixed $value): void
    {
        // Stored option shape: ['content-builder' => true, 'security' => false]
        $current = is_array($value) ? $value : [];

        // Safety: normalize to bool map
        $normalized = [];
        foreach ($current as $k => $v) {
            $id = trim((string) $k);
            if ($id === '') continue;
            $normalized[$id] = (bool) $v;
        }

        $kernel = Kernel::instance();
        $manifests = $kernel->manifests();

        // Render checkboxes at the option root when requested.
        $useRoot = !empty($f->args['store_root']);
        $baseName = $useRoot ? $meta->option : ($meta->option . '[' . $f->id . ']');

        if (!$manifests) {
            echo '<p class="description">No modules found.</p>';
            return;
        }

        $allowedIds = $f->args['module_ids'] ?? null;
        if (is_array($allowedIds)) {
            $list = array_values(array_filter(array_map('strval', $allowedIds)));
            $ordered = [];
            foreach ($list as $id) {
                if (isset($manifests[$id])) {
                    $ordered[$id] = $manifests[$id];
                }
            }
            $manifests = $ordered;
            if (!$manifests) {
                echo '<p class="description">No modules found.</p>';
                return;
            }
        } else {
            // Sort by priority then id (stable)
            uasort($manifests, static function ($a, $b): int {
                $pa = (int) ($a->priority ?? 50);
                $pb = (int) ($b->priority ?? 50);
                return $pa === $pb ? strcmp((string) $a->id, (string) $b->id) : ($pa <=> $pb);
            });
        }

        echo '<div class="z-modules-toggles">';

        foreach ($manifests as $id => $m) {
            $id = (string) $id;

            // Default: enabled unless explicitly false
            $enabled = !array_key_exists($id, $normalized) ? true : $normalized[$id];

            $label = (string) ($m->name ?: $id);
            if (\Zavyn\Core\Admin\Branding::whiteLabel()) {
                $label = (string) preg_replace('/^Zavyn\s+/', '', $label); // white-label: no plugin brand on screen
            }
            $desc  = $m->description ? (string) $m->description : '';

            $inputId = 'zavyn-mod-' . esc_attr($id);

            echo '<div class="z-checkbox__item__wrapper">';
            echo '<div class="z-checkbox__item">';

            // Hidden input ensures a "false" is posted when unchecked.
            echo '<input type="hidden" name="' . esc_attr($baseName . '[' . $id . ']') . '" value="0" />';

            echo '<span>' . esc_html($label) . ' <code>' . esc_html($id) . '</code></span>';

            echo '<input'
                . ' id="' . esc_attr($inputId) . '"'
                . ' type="checkbox"'
                . ' name="' . esc_attr($baseName . '[' . $id . ']') . '"'
                . ' value="1"'
                . checked($enabled, true, false)
                . ' />';

            echo '<label for="' . esc_attr($inputId) . '"></label>';
            echo '</div>';

            if ($desc !== '') {
                echo '<p class="description">' . esc_html($desc) . '</p>';
            }
            echo '</div>';
        }

        echo '</div>';

        if (!empty($f->args['help'])) {
            echo '<p class="description">' . wp_kses_post((string) $f->args['help']) . '</p>';
        }
    }
}
