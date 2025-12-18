<?php
declare(strict_types=1);

namespace Zavyn\Core\Debug;

use WP_Admin_Bar;
use Zavyn\Core\Admin\Screen;

final class DebugPanel
{
    public static function registerAdminBar(WP_Admin_Bar $bar): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $bar->add_node([
            'id'    => 'zavyn-debug',
            'title' => '<span class="ab-icon dashicons dashicons-admin-tools"></span><span class="ab-label">Zavyn</span>',
            'href'  => admin_url('tools.php?page=zavyn-debug'),
        ]);
    }

    public static function registerPage(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        add_management_page(
            'Zavyn Debug',
            'Zavyn Debug',
            'manage_options',
            'zavyn-debug',
            [self::class, 'render']
        );

        add_action('in_admin_header', [self::class, 'renderHeader'], 5);
    }

    public static function renderHeader(): void
    {
        if (!Screen::isZavynDebugPage()) {
            return;
        }

        echo '<div class="z-header" role="region" aria-label="Zavyn bar">';
        echo '  <div class="z-header__inner">';
        echo '    <a href="https://zawdam.dev" target="_blank" rel="nofollow" class="z-header__brand"><i class="z-icon z-icon-zavyn-brand"></i> <h1>Debug panel</h1></a>';
        echo '  </div>';
        echo '</div>';
    }

    public static function render(): void
    {
        $snap = Snapshot::collect();

        // Small helper renderers
        $h = static fn($s) => esc_html((string) $s);

        $boolClass = static function ($v): string {
            if ($v === true)  return 'is-true';
            if ($v === false) return 'is-false';
            return '';
        };

        $cell = static fn(string $html): string =>
            '<span class="z-cell">' . $html . '</span>';

        $pre = static function ($data): void {
            echo '<pre style="max-height:420px; overflow:auto; background:#111; color:#eee; padding:12px; border-radius:8px; font-size:12px;">';
            echo esc_html(wp_json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            echo '</pre>';
        };

        echo '<div class="z-wrap z-wrap--full-width zavyn-debug">';

        /* =======================
         * ENVIRONMENT
         * ======================= */
        echo '<details open style="margin:12px 0;">';
        echo '<summary><strong>Environment</strong></summary>';
        echo '<table class="widefat striped" style="margin-top:8px;"><tbody>';

        foreach (($snap['environment'] ?? []) as $k => $v) {
            $cls = $boolClass($v);
            $val = is_bool($v) ? ($v ? 'true' : 'false') : ($v ?? 'null');

            echo '<tr>';
            echo '<th style="width:240px;">' . $h($k) . '</th>';
            echo '<td class="' . esc_attr($cls) . '">' . $cell($h($val)) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
        echo '</details>';

        /* =======================
         * MODULES
         * ======================= */
        echo '<details open style="margin:12px 0;">';
        echo '<summary><strong>Modules</strong></summary>';
        echo '<table class="widefat striped" style="margin-top:8px;">';
        echo '<thead><tr><th style="width:60px;">#</th><th>Class</th></tr></thead><tbody>';

        $order = $snap['modules']['boot_order'] ?? ($snap['modules']['registered'] ?? []);
        $i = 1;
        foreach ((array) $order as $m) {
            echo '<tr><td>' . $h($i++) . '</td><td><code>' . $h($m) . '</code></td></tr>';
        }

        echo '</tbody></table>';
        echo '<p style="margin-top:8px;">Booted: <strong>' . $h(!empty($snap['modules']['booted']) ? 'yes' : 'no') . '</strong></p>';
        echo '</details>';

        /* =======================
         * FLAGS
         * ======================= */
        echo '<details open style="margin:12px 0;">';
        echo '<summary><strong>Feature flags</strong></summary>';

        $flags    = (array) ($snap['flags'] ?? []);
        $defaults = (array) ($flags['defaults'] ?? []);
        $enabled  = (array) ($flags['enabled'] ?? []);
        $stored   = (array) ($flags['stored'] ?? []);
        $behavior   = (array) ($snap['behavior'] ?? []);
        $effectiveM = (array) ($behavior['effective'] ?? []);
        $mismatchM  = (array) ($behavior['mismatch'] ?? []);

        echo '<table class="widefat striped" style="margin-top:8px;">';
        echo '<thead><tr><th>Key</th><th style="width:120px;">Default</th><th style="width:120px;">Enabled</th><th style="width:120px;">Stored</th><th style="width:120px;">Effective</th></tr></thead><tbody>';

        $keys = array_unique(array_merge(array_keys($defaults), array_keys($enabled), array_keys($stored)));
        sort($keys);

        foreach ($keys as $k) {
            $d = $defaults[$k] ?? null;
            $e = $enabled[$k]  ?? null;
            $s = $stored[$k]   ?? null;
            $eff = array_key_exists($k, $effectiveM) ? $effectiveM[$k] : null;
            $isMismatch = array_key_exists($k, $mismatchM);
            $rowCls = $isMismatch ? 'is-mismatch' : '';

            $fmt = static function ($v) use ($h): string {
                if (is_bool($v)) return $v ? 'true' : 'false';
                if ($v === null) return '—';
                if (is_array($v)) return 'array(' . count($v) . ')';
                return $h($v);
            };

            echo '<tr class="' . esc_attr($rowCls) . '">';
            echo '<td><code>' . $h($k) . '</code></td>';
            echo '<td class="' . esc_attr($boolClass($d)) . '">' . $cell($fmt($d)) . '</td>';
            echo '<td class="' . esc_attr($boolClass($e)) . '"><strong>' . $cell($fmt($e)) . '</strong></td>';
            echo '<td class="' . esc_attr($boolClass($s)) . '">' . $cell($fmt($s)) . '</td>';
            $effLabel = ($eff === null) ? '—' : ($eff ? 'true' : 'false');

            echo '<td class="' . esc_attr($boolClass($eff)) . '">' . $cell($h($effLabel)) . '</td>';

            echo '</tr>';
        }

        echo '</tbody></table>';

        echo '<details style="margin-top:10px;"><summary>Raw flags</summary>';
        $pre($flags);
        echo '</details>';

        echo '</details>';

        /* =======================
         * OPTIONS
         * ======================= */
        echo '<details open style="margin:12px 0;">';
        echo '<summary><strong>Module options</strong></summary>';

        foreach ((array) ($snap['options'] ?? []) as $module => $data) {
            $module  = (string) $module;
            $optName = (string) ($data['option'] ?? '');

            echo '<details style="margin:10px 0; padding-left:8px;">';
            echo '<summary><strong>' . $h($module) . '</strong> <code>' . $h($optName) . '</code></summary>';

            $diff = (array) ($data['diff'] ?? []);
            if ($diff) {
                echo '<p style="margin:8px 0 6px;">Diff from defaults:</p>';
                $pre($diff);
            } else {
                echo '<p style="margin:8px 0;">No diff from defaults.</p>';
            }

            echo '<details style="margin-top:8px;"><summary>Raw option</summary>';
            $pre($data['raw'] ?? []);
            echo '</details>';

            echo '<details style="margin-top:8px;"><summary>Merged (defaults + raw)</summary>';
            $pre($data['merged'] ?? []);
            echo '</details>';

            echo '</details>';
        }

        echo '</details>';

        /* =======================
         * ASSETS
         * ======================= */
        echo '<details open style="margin:12px 0;">';
        echo '<summary><strong>Assets</strong></summary>';

        $assets = (array) ($snap['assets'] ?? []);

        $renderAssetTable = static function (array $queuedDetails, string $title) use ($cell, $h): void {
            echo '<h3 style="margin:12px 0 6px;">' . $h($title) . '</h3>';
            if (!$queuedDetails) {
                echo '<p><em>Nothing queued.</em></p>';
                return;
            }

            echo '<table class="widefat striped">';
            echo '<thead><tr><th>Handle</th><th>Resolved URL</th><th style="width:120px;">Version</th><th style="width:240px;">Deps</th></tr></thead><tbody>';

            foreach ($queuedDetails as $handle => $info) {
                $deps = isset($info['deps']) && is_array($info['deps']) ? implode(', ', array_map('strval', $info['deps'])) : '';
                $ver  = $info['ver'] ?? '';
                $url  = (string) ($info['resolved'] ?? '');

                echo '<tr>';
                echo '<td><code>' . $h($handle) . '</code></td>';
                echo '<td style="word-break:break-all;">' . $cell($h($url)) . '</td>';
                echo '<td>' . $cell($h($ver)) . '</td>';
                echo '<td style="word-break:break-word;">' . $cell($h($deps)) . '</td>';
                echo '</tr>';
            }

            echo '</tbody></table>';
        };

        $scripts = (array) ($assets['scripts'] ?? []);
        $styles  = (array) ($assets['styles'] ?? []);

        $renderAssetTable((array) ($scripts['queued_details'] ?? []), 'Queued scripts');
        echo '<details style="margin-top:8px;"><summary>Zavyn scripts (filtered)</summary>';
        $pre($scripts['zavyn'] ?? []);
        echo '</details>';

        $renderAssetTable((array) ($styles['queued_details'] ?? []), 'Queued styles');
        echo '<details style="margin-top:8px;"><summary>Zavyn styles (filtered)</summary>';
        $pre($styles['zavyn'] ?? []);
        echo '</details>';

        echo '</details>';

        echo '</div>';
    }
}
