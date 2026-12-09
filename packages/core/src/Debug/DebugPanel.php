<?php
declare(strict_types=1);

namespace Zavyn\Core\Debug;

use WP_Admin_Bar;
use Zavyn\ContentBuilder\Admin\Views;
use Zavyn\Core\Admin\Branding;
use Zavyn\Core\Admin\Header;
use Zavyn\Core\Admin\Menu;
use Zavyn\Core\Admin\Screen;
use Zavyn\Core\Environment;
use Zavyn\Core\Kernel\ModuleState;

final class DebugPanel
{
    public static function registerAdminBar(WP_Admin_Bar $bar): void
    {
        if (!current_user_can('manage_options') || Menu::simplified()) {
            return;
        }

        $bar->add_node([
            'id'    => 'zavyn-debug',
            'title' => '<span class="ab-icon dashicons dashicons-admin-tools"></span><span class="ab-label">' . esc_html(Branding::name()) . '</span>',
            'href'  => admin_url('tools.php?page=zavyn-debug'),
        ]);
    }

    public static function registerPage(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        add_management_page(
            Branding::name() . ' Debug',
            Branding::name() . ' Debug',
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

        Header::bar('Debug panel');
    }

    public static function render(): void
    {
        $isDev = Environment::isDevelopment();
        $snap = Snapshot::collect();

        // Small helper renderers
        $h = static fn($s) => esc_html((string) $s);

        $redact = static function (string $s): string {
            return preg_replace('~([?&](?:token|key|api_key|secret|signature|sig|auth|password)=)[^&]+~i', '$1***', $s) ?? $s;
        };

        $boolClassEnv = static function ($v): string {
            if ($v === true)  return 'is-false';
            if ($v === false) return 'is-true';
            return '';
        };

        $boolClass = static function ($v): string {
            if ($v === true)  return 'is-true';
            if ($v === false) return 'is-false';
            return '';
        };

        $cell = static fn(string $html): string =>
            '<span class="z-cell">' . $html . '</span>';

        $pre = static function ($data): void {
            echo '<pre style="max-height:420px;">';
            echo esc_html(wp_json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            echo '</pre>';
        };

        echo '<div class="z-wrap z-wrap--full-width zavyn-debug">';

        // Support bundle: the data below as one redacted JSON file.
        echo '<div class="z-diagnostics">';
        Diagnostics::button();
        echo '</div>';

        /* =======================
         * ENVIRONMENT
         * ======================= */
        echo '<details open>';
        echo '<summary><strong>Environment</strong></summary>';
        echo '<table class="widefat striped"><tbody>';

        foreach (($snap['environment'] ?? []) as $k => $v) {
            $cls = $boolClassEnv($v);
            $val = is_bool($v) ? ($v ? 'true' : 'false') : ($v ?? 'null');

            echo '<tr>';
            echo '<th style="width:240px;">' . $h($k) . '</th>';
            echo '<td class="' . esc_attr($h($k)) . ' ' . esc_attr($cls) . '">' . $cell($h($redact($val))) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
        echo '</details>';

        /* =======================
         * KERNEL
         * ======================= */
        $k = (array) ($snap['kernel'] ?? []);
        $kState    = (string) ($k['state'] ?? '—');
        $kMeta     = (array)  ($k['meta'] ?? []);
        $kDisabled = (array)  ($k['disabled'] ?? []);
        $kModules  = (array)  ($k['modules'] ?? []);
        $kManif    = (array)  ($k['manifests'] ?? []);
        $kStatuses = (array)  ($k['statuses'] ?? []);
        $kEvents   = (array)  ($k['events'] ?? []);

        $registerOrder = (array) ($kMeta['register_order'] ?? []);
        $bootOrder     = (array) ($kMeta['boot_order'] ?? []);

        $bootMs = null;
        if (isset($kMeta['boot_started_at'], $kMeta['boot_finished_at'])) {
            $bootMs = (float) ($kMeta['boot_finished_at'] - $kMeta['boot_started_at']) * 1000.0;
        }

        echo '<details open>';
        echo '<summary><strong>Kernel</strong></summary>';

        echo '<p class="z-debug-sub">State: <strong>' . $h($kState) . '</strong>';
        if ($bootMs !== null) {
            echo ' <span>(' . $h(number_format($bootMs, 1)) . ' ms)</span>';
        }
        echo '</p>';

        echo '<details open><summary><strong>Modules</strong></summary>';

        echo '<table class="widefat striped">';
        echo '<thead><tr>';
        echo '<th style="width:100px;">ID</th>';
        echo '<th style="width:20px;">Prio</th>';
        echo '<th>Requires</th>';
        echo '<th>Optional</th>';
        echo '<th>RequiresAny</th>';
        echo '<th>Missing</th>';
        echo '<th>Warnings</th>';
        echo '<th style="width:80px;">Status</th>';
        echo '<th>Reason</th>';
        echo '<th>Class</th>';
        echo '<th>Source</th>';
        echo '</tr></thead><tbody>';

        $allIds = [];

        $push = static function (string $id) use (&$allIds): void {
            if ($id !== '' && !in_array($id, $allIds, true)) {
                $allIds[] = $id;
            }
        };

        foreach ((array) $registerOrder as $id) $push((string) $id);

        $rest = array_unique(array_merge(
            array_keys($kManif),
            array_keys($kModules),
            array_keys($kDisabled),
            (array) $bootOrder
        ));

        sort($rest);
        foreach ($rest as $id) $push((string) $id);

        $rank = 1;
        foreach ($allIds as $id) {
            $m = (array) ($kManif[$id] ?? []);
            $prio = isset($m['priority']) ? (string) $m['priority'] : '—';

            $reqs = (array) ($m['requires'] ?? []);
            $reqsStr = $reqs ? implode(', ', array_map('strval', $reqs)) : '—';

            $opt = (array) ($m['optional'] ?? []);
            $optStr = $opt ? implode(', ', array_map('strval', $opt)) : '—';

            $any = (array) ($m['requiresAny'] ?? []);
            $anyStr = $any ? implode(', ', array_map('strval', $any)) : '—';

            $src = (string) ($m['source'] ?? '—');

            $class = (string) ($m['module'] ?? ($kModules[$id] ?? '—'));

            // Statuses
            $st = (array) ($kStatuses[$id] ?? []);
            $stState    = (string) ($st['state'] ?? '');
            $stReason   = (string) ($st['reason'] ?? '');
            $stMissing  = (array)  ($st['missing'] ?? []);
            $stWarnings = (array)  ($st['warnings'] ?? []);

            $missingStr  = $stMissing ? implode(', ', array_map('strval', $stMissing)) : '—';
            $warningsStr = $stWarnings ? implode(' | ', array_map('strval', $stWarnings)) : '—';

            // Disabled overrides everything
            $isDisabled = array_key_exists($id, $kDisabled);

            $status = 'active';
            $reason = '—';
            $statusCls = 'is-true';

            if ($isDisabled) {
                $status = 'disabled';
                $reason = (string) $kDisabled[$id];
                $statusCls = 'is-false';
            } elseif ($stState !== '') {
                $status = $stState;
                $reason = $stReason !== '' ? $stReason : '—';

                if ($stState === ModuleState::DEGRADED) {
                    $statusCls = 'is-mismatch';
                } elseif ($stState === ModuleState::INACTIVE) {
                    $statusCls = 'is-false';
                } else {
                    $statusCls = 'is-true';
                }
            }

            echo '<tr>';
            echo '<td><code>' . $h($id) . '</code></td>';
            echo '<td>' . $cell($h($prio)) . '</td>';
            echo '<td>' . $cell($h($reqsStr)) . '</td>';
            echo '<td>' . $cell($h($optStr)) . '</td>';
            echo '<td>' . $cell($h($anyStr)) . '</td>';
            echo '<td>' . $cell($h($missingStr)) . '</td>';
            echo '<td style="max-width:420px;">' . $cell($h($warningsStr)) . '</td>';
            echo '<td class="' . esc_attr($statusCls) . '"><strong>' . $cell($h($status)) . '</strong></td>';
            echo '<td>' . $cell($h($reason)) . '</td>';
            echo '<td><code>' . $h($class) . '</code></td>';
            echo '<td style="max-width:360px;">' . $cell($h($src)) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';

        // Orders (so you can see what Kernel actually did)
        if ($registerOrder) {
            echo '<details><summary>Register order</summary>';
            echo '<ol>';
            foreach ($registerOrder as $id) {
                echo '<li><code>' . $h($id) . '</code></li>';
            }
            echo '</ol></details>';
        }

        if ($bootOrder) {
            echo '<details><summary>Runtime boot order</summary>';
            echo '<ol>';
            foreach ($bootOrder as $id) {
                echo '<li><code>' . $h($id) . '</code></li>';
            }
            echo '</ol></details>';
        }

        echo '</details>'; // Modules details

        // Hooks
        echo '<details><summary><strong>Registered hooks</strong></summary>';

        $hooksByModule = (array) ($kMeta['hooks'] ?? []);
        if (!$hooksByModule) {
            echo '<p><em>No hooks recorded.</em></p>';
        } else {
            // Sort modules by id
            ksort($hooksByModule);

            // Quick counts
            $total = 0;
            foreach ($hooksByModule as $items) {
                $total += is_array($items) ? count($items) : 0;
            }
            echo '<p class="z-debug-sub">Total: <strong>' . $h($total) . '</strong></p>';

            foreach ($hooksByModule as $moduleId => $items) {
                $moduleId = (string) $moduleId;
                $items = is_array($items) ? $items : [];
                if (!$items) continue;

                // Sort: type, tag, priority, cb
                usort($items, static function (array $a, array $b): int {
                    $ta = (string) ($a['type'] ?? '');
                    $tb = (string) ($b['type'] ?? '');
                    if ($ta !== $tb) return strcmp($ta, $tb);

                    $ga = (string) ($a['tag'] ?? '');
                    $gb = (string) ($b['tag'] ?? '');
                    if ($ga !== $gb) return strcmp($ga, $gb);

                    $pa = (int) ($a['priority'] ?? 10);
                    $pb = (int) ($b['priority'] ?? 10);
                    if ($pa !== $pb) return $pa <=> $pb;

                    return strcmp((string)($a['cb'] ?? ''), (string)($b['cb'] ?? ''));
                });

                $cntActions = 0;
                $cntFilters = 0;
                foreach ($items as $it) {
                    $t = (string) ($it['type'] ?? '');
                    if ($t === 'action') $cntActions++;
                    if ($t === 'filter') $cntFilters++;
                }

                echo '<details>';
                echo '<summary><strong><code>' . $h($moduleId) . '</code></strong> '
                    . '<span class="z-cell">(' . $h((string)count($items)) . ' total, '
                    . $h((string)$cntActions) . ' actions, ' . $h((string)$cntFilters) . ' filters)</span>'
                    . '</summary>';

                echo '<table class="widefat striped">';
                echo '<thead><tr>';
                echo '<th style="width:80px;">Type</th>';
                echo '<th style="width:260px;">Tag</th>';
                echo '<th style="width:80px;">Prio</th>';
                echo '<th style="width:80px;">Args</th>';
                echo '<th>Callback</th>';
                echo '</tr></thead><tbody>';

                foreach ($items as $it) {
                    $type = (string) ($it['type'] ?? '');
                    $tag  = (string) ($it['tag'] ?? '');
                    $prio = (int)    ($it['priority'] ?? 10);
                    $args = (int)    ($it['args'] ?? 1);
                    $cb   = (string) ($it['cb'] ?? 'callable');

                    echo '<tr>';
                    echo '<td><code class="z-type-'.$h($type).'">' . $h($type) . '</code></td>';
                    echo '<td>' . $cell('<code>' . $h($tag) . '</code>') . '</td>';
                    echo '<td>' . $cell($h((string)$prio)) . '</td>';
                    echo '<td>' . $cell($h((string)$args)) . '</td>';
                    echo '<td>' . $cell('<code>' . $h($cb) . '</code>') . '</td>';
                    echo '</tr>';
                }

                echo '</tbody></table>';
                echo '</details>';
            }

            echo '<details><summary>Raw hooks meta</summary>';
            $pre($hooksByModule);
            echo '</details>';
        }

        echo '</details>';

        // Events
        echo '<details><summary><strong>Kernel events</strong></summary>';
        if (!$kEvents) {
            echo '<p><em>No events.</em></p>';
        } else {
            echo '<table class="widefat striped">';
            echo '<thead><tr><th style="width:90px;">Level</th><th>Message</th><th>Context</th></tr></thead><tbody>';

            // show last ~120 to keep it snappy
            $tail = array_slice($kEvents, -120);
            foreach ($tail as $ev) {
                $lvl = (string) ($ev['level'] ?? 'info');
                $msg = (string) ($ev['msg'] ?? '');
                $ctx = (array)  ($ev['ctx'] ?? []);
                $lvlCls = $lvl === 'error' ? 'is-false' : ($lvl === 'warn' ? 'is-mismatch' : '');

                echo '<tr>';
                echo '<td class="' . esc_attr($lvlCls) . '"><code class="z-level-'.$h($lvl).'">' . $h($lvl) . '</code></td>';
                echo '<td>' . $cell($h($msg)) . '</td>';
                echo '<td>';
                if ($ctx) {
                    echo '<code>' . $h(wp_json_encode($ctx, JSON_UNESCAPED_SLASHES)) . '</code>';
                } else {
                    echo '—';
                }
                echo '</td>';
                echo '</tr>';
            }

            echo '</tbody></table>';
        }
        echo '</details>';

        echo '</details>'; // Kernel details

        /* =======================
         * FLAGS
         * ======================= */
        echo '<details>';
        echo '<summary><strong>Feature flags</strong></summary>';

        $flags      = (array) ($snap['flags'] ?? []);
        $defaults   = (array) ($flags['defaults'] ?? []);
        $enabled    = (array) ($flags['enabled'] ?? []);
        $stored     = (array) ($flags['stored'] ?? []);
        $behavior   = (array) ($snap['behavior'] ?? []);
        $effectiveM = (array) ($behavior['effective'] ?? []);
        $mismatchM  = (array) ($behavior['mismatch'] ?? []);

        echo '<table class="widefat striped">';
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

        echo '<details><summary>Raw flags</summary>';
        $pre($flags);
        echo '</details>';

        echo '</details>';

        /* =======================
         * OPTIONS
         * ======================= */
        echo '<details>';
        echo '<summary><strong>Module options</strong></summary>';

        foreach ((array) ($snap['options'] ?? []) as $module => $data) {
            $module  = (string) $module;
            $optName = (string) ($data['option'] ?? '');

            echo '<details>';
            echo '<summary><strong>' . $h($module) . '</strong> <code>' . $h($optName) . '</code></summary>';

            $diff = (array) ($data['diff'] ?? []);
            if ($diff) {
                echo '<p>Diff from defaults:</p>';
                $pre($diff);
            } else {
                echo '<p>No diff from defaults.</p>';
            }

            echo '<details><summary>Raw option</summary>';
            $pre($data['raw'] ?? []);
            echo '</details>';

            echo '<details><summary>Merged (defaults + raw)</summary>';
            $pre($data['merged'] ?? []);
            echo '</details>';

            echo '</details>';
        }

        echo '</details>';

        /* =======================
         * ASSETS
         * ======================= */
        echo '<details>';
        echo '<summary><strong>Assets</strong></summary>';

        $assets = (array) ($snap['assets'] ?? []);

        $renderAssetTable = static function (array $queuedDetails, string $title) use ($cell, $h): void {
            echo '<p class="z-debug-sub">' . $h($title) . '</p>';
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
                echo '<td>' . $cell($h($url)) . '</td>';
                echo '<td>' . $cell($h($ver)) . '</td>';
                echo '<td>' . $cell($h($deps)) . '</td>';
                echo '</tr>';
            }

            echo '</tbody></table>';
        };

        $scripts = (array) ($assets['scripts'] ?? []);
        $styles  = (array) ($assets['styles'] ?? []);

        $renderAssetTable((array) ($scripts['queued_details'] ?? []), 'Queued scripts');
        echo '<details><summary>' . esc_html(Branding::name()) . ' scripts (filtered)</summary>';
        $pre($scripts['zavyn'] ?? []);
        echo '</details>';

        $renderAssetTable((array) ($styles['queued_details'] ?? []), 'Queued styles');
        echo '<details><summary>' . esc_html(Branding::name()) . ' styles (filtered)</summary>';
        $pre($styles['zavyn'] ?? []);
        echo '</details>';

        echo '</details>';

        /* =======================
         * MODULE DEBUG
         * ======================= */
        $modules = (array) ($snap['modules'] ?? []);

        if ($modules) {
            $postOverride = isset($_GET['post']) ? (int) $_GET['post'] : 0;
            $cbView = isset($_GET['cb_view']) ? (string) $_GET['cb_view'] : 'normalized';
            $detailsOpen = $postOverride > 0 ? ' open' : '';

            echo '<details' . $detailsOpen . '>';
            echo '<summary><strong>Content Builder</strong></summary>';

            echo '<form method="get" action="" class="z-debug-input">';
            echo '<input type="hidden" name="page" value="zavyn-debug" />';

            echo '<label for="zavyn-debug-post">Inspect post ID:</label>';
            echo '<input id="zavyn-debug-post" type="number" name="post" min="1" value="' . esc_attr((string)$postOverride) . '" style="width:110px;" /> ';
            if (!in_array($cbView, ['normalized', 'raw', 'both'], true)) {
                $cbView = 'normalized';
            }

            echo '<label for="zavyn-debug-cb-view">CB view:</label> ';
            echo '<select id="zavyn-debug-cb-view" name="cb_view">';
            foreach (['normalized' => 'Normalized', 'raw' => 'Raw', 'both' => 'Both'] as $val => $label) {
                $sel = $cbView === $val ? ' selected' : '';
                echo '<option value="' . esc_attr($val) . '"' . $sel . '>' . esc_html($label) . '</option>';
            }
            echo '</select> ';
            echo '<button type="submit" class="button button-secondary">Load</button> ';

            if ($postOverride > 0) {
                echo '<a class="button button-secondary" href="' . esc_url(admin_url('tools.php?page=zavyn-debug')) . '">Clear</a>';
            }

            echo '</form>';

            ksort($modules);

            foreach ($modules as $key => $payload) {
                $key = (string) $key;
                $payload = is_array($payload) ? $payload : ['value' => $payload];
                if ($key === 'content-builder' && isset($payload['data']) && is_array($payload['data'])) {
                    self::renderContentBuilderDebug($payload, $pre, $h, $cell);
                } else {
                    echo '<details><summary>Raw</summary>';
                    $pre($payload);
                    echo '</details>';
                }
            }

            echo '</details>';
        }

        /* =======================
         * SECURITY
         * ======================= */
        if (class_exists(\Zavyn\Security\Debug\Collectors\AuditCollector::class)) {
            $audit = (array) \Zavyn\Security\Debug\Collectors\AuditCollector::collect();

            echo '<details>';
            echo '<summary><strong>Security</strong></summary>';

            echo '<details>';
            echo '<summary><strong>Audit log</strong></summary>';

            $enabled = !empty($audit['enabled']);
            $max     = (int) ($audit['max'] ?? 50);
            $events  = (array) ($audit['events'] ?? []);
            if (!empty($_GET['zavyn_audit_cleared'])) {
                echo '<p class="z-debug-sub is-true">Audit log cleared.</p>';
            }

            echo '<p class="z-debug-sub">';
            echo 'Enabled: <strong>' . $h($enabled ? 'true' : 'false') . '</strong>';
            echo ' <span>•</span> Max: <strong>' . $h((string) $max) . '</strong>';
            echo ' <span>•</span> Stored: <strong>' . $h((string) count($events)) . '</strong>';
            echo '</p>';

            // Clear button (POST, nonce)
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin:10px 0 14px;">';
            echo '<input type="hidden" name="action" value="zavyn_security_audit_clear" />';
            wp_nonce_field('zavyn_security_audit_clear');
            echo '<button type="submit" class="button button-secondary" onclick="return confirm(\'Clear audit log?\')">Clear audit log</button>';
            echo '</form>';

            if (!$enabled) {
                echo '<p><em>Audit log is disabled.</em></p>';
            } elseif (!$events) {
                echo '<p><em>No audit events recorded.</em></p>';
            } else {
                echo '<table class="widefat striped">';
                echo '<thead><tr>';
                echo '<th style="width:170px;">Time</th>';
                echo '<th style="width:120px;">Type</th>';
                echo '<th style="width:160px;">User</th>';
                echo '<th style="width:140px;">IP</th>';
                echo '<th>URI</th>';
                echo '<th style="width:260px;">Meta</th>';
                echo '</tr></thead><tbody>';

                foreach ($events as $e) {
                    $e = is_array($e) ? $e : [];

                    $ts   = (int) ($e['ts'] ?? 0);
                    $time = $ts > 0 ? wp_date('Y-m-d H:i:s', $ts) : '—';

                    $type = (string) ($e['type'] ?? '—');
                    $user = (string) ($e['user'] ?? '');
                    $ip   = (string) ($e['ip'] ?? '');
                    $uri  = (string) ($e['uri'] ?? '');
                    $meta = (array)  ($e['meta'] ?? []);

                    // compact meta: k=v, k=v
                    $pairs = [];
                    foreach ($meta as $k => $v) {
                        $k = (string) $k;
                        $v = (string) $v;
                        if ($k === '' || $v === '') continue;
                        $pairs[] = $k . '=' . $v;
                    }
                    $metaText = $pairs ? implode(', ', $pairs) : '—';

                    echo '<tr>';
                    echo '<td>' . $cell('<code>' . $h($time) . '</code>') . '</td>';
                    echo '<td>' . $cell('<code class="' . $h($type) . '">' . $h($type) . '</code>') . '</td>';
                    echo '<td>' . $cell($h($user !== '' ? $user : '—')) . '</td>';
                    echo '<td>' . $cell('<code>' . $h($ip !== '' ? $ip : '—') . '</code>') . '</td>';
                    echo '<td>' . $cell('<code>' . $h($uri !== '' ? $uri : '—') . '</code>') . '</td>';
                    echo '<td>' . $cell('<small>' . $h($metaText) . '</small>') . '</td>';
                    echo '</tr>';
                }

                echo '</tbody></table>';
            }

            echo '<details><summary>Raw audit data</summary>';
            $pre($audit);
            echo '</details>';

            echo '</details>'; // Audit log details
            echo '</details>'; // Security details
        }

        echo '</div>';
    }

    private static function renderContentBuilderDebug(array $payload, callable $pre, callable $h, callable $cell): void
    {
        $data = (array) ($payload['data'] ?? []);
        $meta = (array) ($payload['meta'] ?? []);

        $postId = (int) ($data['post_id'] ?? 0);
        $count  = (int) ($data['count'] ?? 0);
        $reason = (string) ($data['reason'] ?? '');
        $blocks = (array) ($data['blocks'] ?? []);

        $cbView = (string) ($meta['cb_view'] ?? 'normalized');

        if ($postId <= 0) {
            echo '<p class="z-debug-sub is-mismatch">No post context. Use “Inspect post ID”.</p>';
            echo '<details><summary>Raw payload</summary>';
            $pre($payload);
            echo '</details>';
            return;
        }

        echo '<p class="z-debug-sub">';
        echo 'Post ID: <strong>' . $h((string) $postId) . '</strong>';
        echo ' <span>•</span> Blocks: <strong>' . $h((string) $count) . '</strong>';
        echo ' <span>•</span> View: <strong>' . $h($cbView) . '</strong>';
        echo '</p>';

        if ($reason !== '') {
            echo '<p class="z-debug-sub is-mismatch">Reason: <code>' . $h($reason) . '</code></p>';
        }

        if (!$blocks) {
            echo '<p><em>No blocks.</em></p>';
            return;
        }

        // Layout counts
        $layoutCounts = [];
        foreach ($blocks as $b) {
            if (!is_array($b)) continue;
            $layout = (string) ($b['layout'] ?? '');
            if ($layout === '') continue;
            $layoutCounts[$layout] = ($layoutCounts[$layout] ?? 0) + 1;
        }
        if ($layoutCounts) {
            ksort($layoutCounts);
            $chips = [];
            foreach ($layoutCounts as $layout => $n) {
                $chips[] = $layout . '(' . $n . ')';
            }
            echo '<p class="z-debug-sub">Layouts: <code>' . $h(implode(', ', $chips)) . '</code></p>';
        }

        // Expanders per block
        foreach ($blocks as $b) {
            if (!is_array($b)) {
                // notices like truncation
                echo '<p class="z-debug-sub is-mismatch">' . $h(wp_json_encode($b, JSON_UNESCAPED_SLASHES) ?: '') . '</p>';
                continue;
            }

            $i      = (int) ($b['index'] ?? -1);
            $layout = (string) ($b['layout'] ?? '');
            $id     = (string) ($b['id'] ?? '');

            $viewRel = 'blocks/content-builder/' . $layout . '.php';
            $viewAbs = class_exists(Views::class) ? Views::locate($viewRel) : '';

            $where = 'missing';
            if ($viewAbs !== '') {
                $themeBase = (string) apply_filters('zavyn/content-builder/views/theme_base', 'zavyn/content-builder');
                $themeBase = trailingslashit(trim($themeBase, '/'));

                $stylesheetDir = trailingslashit((string) get_stylesheet_directory());
                $templateDir   = trailingslashit((string) get_template_directory());

                if (str_starts_with($viewAbs, $stylesheetDir . $themeBase)) {
                    $where = 'child-theme';
                } elseif (str_starts_with($viewAbs, $templateDir . $themeBase)) {
                    $where = 'parent-theme';
                } else {
                    $where = 'plugin';
                }
            }

            echo '<details style="margin:10px 0;">';
            echo '<summary><strong>#' . $h((string) $i) . '</strong> '
                . '<code>' . $h($layout) . '</code> '
                . '<span class="z-cell">id: <code>' . $h($id) . '</code></span>'
                . '</summary>';

            echo '<p class="z-debug-sub">';
            echo 'View: <code>' . $h($viewRel) . '</code>';
            echo ' <span>•</span> Source: <strong>' . $h($where) . '</strong>';
            if ($viewAbs !== '') {
                echo ' <span>•</span> Path: <code>' . $h($viewAbs) . '</code>';
            }
            echo '</p>';

            if ($cbView === 'normalized' || $cbView === 'both') {
                echo '<details open><summary>Normalized</summary>';
                $pre($b['normalized'] ?? []);
                echo '</details>';
            }

            if (($cbView === 'raw' || $cbView === 'both') && array_key_exists('raw', $b)) {
                echo '<details><summary>Raw</summary>';
                $pre($b['raw'] ?? []);
                echo '</details>';
            }

            echo '</details>';
        }

        if (isset($payload['data']['cache']) && is_array($payload['data']['cache'])) {
            $cache = $payload['data']['cache'];

            $stats = (isset($cache['stats']) && is_array($cache['stats'])) ? $cache['stats'] : [];
            $post  = (isset($cache['post']) && is_array($cache['post'])) ? $cache['post'] : [];

            $postRows = (isset($post['rows']) && is_array($post['rows'])) ? $post['rows'] : [];
            $postNorm = (isset($post['normalized']) && is_array($post['normalized'])) ? $post['normalized'] : [];

            $open = (!empty($postRows['hit']) || !empty($postNorm['hit'])) ? ' open' : '';

            echo '<details' . $open . '>';
            echo '<summary><strong>Cache</strong></summary>';
            echo '<table class="widefat striped"><tbody>';

            foreach ([
                         // Global stats
                         'enabled' => $stats['enabled'] ?? null,
                         'hits'    => $stats['hits'] ?? null,
                         'misses'  => $stats['misses'] ?? null,
                         'sets'    => $stats['sets'] ?? null,
                         'deletes' => $stats['deletes'] ?? null,

                         // Raw rows cache
                         'post.rows.enabled'    => $postRows['enabled'] ?? null,
                         'post.rows.hit'        => $postRows['hit'] ?? null,
                         'post.rows.rows_count' => $postRows['rows_count'] ?? null,
                         'post.rows.key'        => $postRows['key'] ?? null,

                         // Normalized cache
                         'post.normalized.enabled'      => $postNorm['enabled'] ?? null,
                         'post.normalized.hit'          => $postNorm['hit'] ?? null,
                         'post.normalized.blocks_count' => $postNorm['blocks_count'] ?? null,
                         'post.normalized.key'          => $postNorm['key'] ?? null,
                     ] as $k => $v) {
                $val = is_bool($v) ? ($v ? 'true' : 'false') : ($v ?? 'null');

                echo '<tr>';
                echo '<th style="width:240px;">' . $h($k) . '</th>';
                echo '<td>' . $cell($h($val)) . '</td>';
                echo '</tr>';
            }

            echo '</tbody></table>';
            echo '</details>';
        }
    }
}
